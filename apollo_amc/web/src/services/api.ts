import axios, { AxiosError, type AxiosInstance, type InternalAxiosRequestConfig } from 'axios';
import { env } from '@/config/env';
import type { ApiFailure, ApiSuccess } from '@/types/api';
import type { Realm, TokenPayload } from '@/types/auth';
import { readCookie } from '@/utils/cookies';

/**
 * Centralised API layer.
 *  - Access tokens live in memory only (never localStorage).
 *  - Refresh tokens live in HttpOnly cookies set by the API; we only echo the
 *    readable CSRF cookie in X-CSRF-Token (double-submit).
 *  - Refreshes are single-flight per tab and serialised across tabs with the
 *    Web Locks API, so two tabs never present the same (rotated) refresh token.
 */

const REALM_PATHS: Record<Realm, { refresh: string; csrfCookie: string }> = {
  company: { refresh: '/auth/refresh', csrfCookie: 'amc_csrf' },
  admin: { refresh: '/admin/auth/refresh', csrfCookie: 'amc_admin_csrf' },
};

type Listener = () => void;

class TokenStore {
  private tokens: Partial<Record<Realm, string>> = {};
  private expiredListeners = new Set<(realm: Realm) => void>();

  get(realm: Realm) {
    return this.tokens[realm] ?? null;
  }

  set(realm: Realm, token: string | null) {
    if (token) this.tokens[realm] = token;
    else delete this.tokens[realm];
  }

  onSessionExpired(fn: (realm: Realm) => void): Listener {
    this.expiredListeners.add(fn);
    return () => this.expiredListeners.delete(fn);
  }

  emitExpired(realm: Realm) {
    this.set(realm, null);
    this.expiredListeners.forEach((fn) => fn(realm));
  }
}

export const tokenStore = new TokenStore();

export const API_UNREACHABLE =
  'Cannot reach the Apollo AMC API. Make sure "php artisan serve" is running (http://127.0.0.1:8000) and try again.';

/** Error with the server's message and field errors, ready for forms and toasts. */
export class ApiError extends Error {
  constructor(
    message: string,
    public status: number,
    public errors: Record<string, string[]> = {},
  ) {
    super(message);
  }
}

export function toApiError(err: unknown): ApiError {
  if (err instanceof ApiError) return err;
  if (axios.isAxiosError(err)) {
    if (!err.response) return new ApiError(API_UNREACHABLE, 0);
    const body = err.response.data as Partial<ApiFailure> | string | undefined;
    const isEnvelope = typeof body === 'object' && body !== null && 'success' in body;
    if (!isEnvelope) {
      // Not our JSON: the dev proxy could not reach Laravel, or PHP crashed before Laravel answered.
      return new ApiError(err.response.status >= 500 ? API_UNREACHABLE : 'Unexpected response from the server.', err.response.status);
    }
    const envelope = body as Partial<ApiFailure>;
    return new ApiError(envelope.message ?? 'Something went wrong.', err.response.status, envelope.errors ?? {});
  }
  return new ApiError('Something went wrong.', 0);
}

const inflight: Partial<Record<Realm, Promise<TokenPayload<unknown>>>> = {};

async function doRefresh<M>(realm: Realm): Promise<TokenPayload<M>> {
  const run = async () => {
    const csrf = readCookie(REALM_PATHS[realm].csrfCookie);
    const res = await axios.post<ApiSuccess<TokenPayload<M>>>(`${env.apiBaseUrl}${REALM_PATHS[realm].refresh}`, null, {
      withCredentials: true,
      headers: { Accept: 'application/json', ...(csrf ? { 'X-CSRF-Token': csrf } : {}) },
    });
    tokenStore.set(realm, res.data.data.access_token);
    return res.data.data;
  };

  const locks = (navigator as Navigator & { locks?: LockManager }).locks;
  return locks ? locks.request(`apollo-amc-refresh-${realm}`, run) : run();
}

/** Exchange the refresh cookie for a new access token (single-flight). */
export function refreshSession<M>(realm: Realm): Promise<TokenPayload<M>> {
  inflight[realm] ??= doRefresh<unknown>(realm).finally(() => {
    delete inflight[realm];
  });
  return inflight[realm] as Promise<TokenPayload<M>>;
}

function createClient(realm: Realm): AxiosInstance {
  const client = axios.create({
    baseURL: env.apiBaseUrl,
    withCredentials: true,
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    timeout: 30_000,
  });

  client.interceptors.request.use((config) => {
    const token = tokenStore.get(realm);
    if (token) config.headers.set('Authorization', `Bearer ${token}`);
    const csrf = readCookie(REALM_PATHS[realm].csrfCookie);
    if (csrf) config.headers.set('X-CSRF-Token', csrf);
    return config;
  });

  client.interceptors.response.use(
    (r) => r,
    async (error: AxiosError) => {
      const original = error.config as (InternalAxiosRequestConfig & { _retried?: boolean }) | undefined;
      const url = original?.url ?? '';
      const isAuthCall = /\/auth\/(login|refresh|forgot-password|reset-password|verify-email)$/.test(url);

      if (error.response?.status === 401 && original && !original._retried && !isAuthCall && tokenStore.get(realm)) {
        original._retried = true;
        try {
          await refreshSession(realm);
          original.headers.set('Authorization', `Bearer ${tokenStore.get(realm)}`);
          return client(original);
        } catch {
          tokenStore.emitExpired(realm);
        }
      }
      throw toApiError(error);
    },
  );

  return client;
}

export const companyApi = createClient('company');
export const adminApi = createClient('admin');

export const apiFor = (realm: Realm) => (realm === 'admin' ? adminApi : companyApi);

/** Unwrap `{success, data}` envelopes. */
export async function unwrap<T>(p: Promise<{ data: ApiSuccess<T> }>): Promise<T> {
  return (await p).data.data;
}

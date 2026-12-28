import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { refreshSession, tokenStore } from '@/services/api';
import { adminAuth, companyAuth, type LoginInput } from '@/services/auth';
import type { AdminMe, CompanyMe, CompanySelectionRequired, Realm } from '@/types/auth';

type Status = 'loading' | 'authenticated' | 'guest';

interface AuthState<M> {
  realm: Realm;
  status: Status;
  me: M | null;
  permissions: Set<string>;
  can: (...keys: string[]) => boolean;
  login: (input: LoginInput) => Promise<M | CompanySelectionRequired>;
  logout: () => Promise<void>;
  reload: () => Promise<void>;
}

const CompanyCtx = createContext<AuthState<CompanyMe> | null>(null);
const AdminCtx = createContext<AuthState<AdminMe> | null>(null);

function useAuthState<M extends { permissions: string[] }>(
  realm: Realm,
  api: {
    login: (i: LoginInput) => Promise<{ me: M; access_token: string } | CompanySelectionRequired>;
    logout: () => Promise<void>;
    me: () => Promise<M>;
  },
): AuthState<M> {
  const [status, setStatus] = useState<Status>('loading');
  const [me, setMe] = useState<M | null>(null);
  const queryClient = useQueryClient();

  const reset = useCallback(() => {
    setMe(null);
    setStatus('guest');
    queryClient.clear();
  }, [queryClient]);

  // Restore session on page load from the HttpOnly refresh cookie.
  useEffect(() => {
    let cancelled = false;
    refreshSession<M>(realm)
      .then((data) => {
        if (!cancelled) {
          setMe(data.me);
          setStatus('authenticated');
        }
      })
      .catch(() => !cancelled && setStatus('guest'));
    return () => {
      cancelled = true;
    };
  }, [realm]);

  useEffect(() => tokenStore.onSessionExpired((r) => r === realm && reset()), [realm, reset]);

  const permissions = useMemo(() => new Set(me?.permissions ?? []), [me]);

  return {
    realm,
    status,
    me,
    permissions,
    can: (...keys) => keys.every((k) => permissions.has(k)),
    login: async (input) => {
      const res = await api.login(input);
      if ('requires_company_selection' in res) return res;
      setMe(res.me);
      setStatus('authenticated');
      return res.me;
    },
    logout: async () => {
      try {
        await api.logout();
      } finally {
        reset();
      }
    },
    reload: async () => setMe(await api.me()),
  };
}

export function CompanyAuthProvider({ children }: { children: ReactNode }) {
  const state = useAuthState<CompanyMe>('company', companyAuth);
  return <CompanyCtx.Provider value={state}>{children}</CompanyCtx.Provider>;
}

export function AdminAuthProvider({ children }: { children: ReactNode }) {
  const state = useAuthState<AdminMe>('admin', adminAuth);
  return <AdminCtx.Provider value={state}>{children}</AdminCtx.Provider>;
}

export function useCompanyAuth() {
  const ctx = useContext(CompanyCtx);
  if (!ctx) throw new Error('useCompanyAuth must be used inside CompanyAuthProvider');
  return ctx;
}

export function useAdminAuth() {
  const ctx = useContext(AdminCtx);
  if (!ctx) throw new Error('useAdminAuth must be used inside AdminAuthProvider');
  return ctx;
}

/** UI-only convenience; the API enforces every permission server-side. */
export function useCan(...keys: string[]) {
  return useCompanyAuth().can(...keys);
}

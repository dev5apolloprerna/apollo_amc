import { adminApi, companyApi, tokenStore, unwrap } from '@/services/api';
import type {
  AdminMe,
  CompanyMe,
  CompanySelectionRequired,
  SessionInfo,
  TokenPayload,
} from '@/types/auth';

export interface LoginInput {
  email: string;
  password: string;
  company_public_id?: string;
}

export const companyAuth = {
  async login(input: LoginInput): Promise<TokenPayload<CompanyMe> | CompanySelectionRequired> {
    const data = await unwrap<TokenPayload<CompanyMe> | CompanySelectionRequired>(companyApi.post('/auth/login', input));
    if ('access_token' in data) tokenStore.set('company', data.access_token);
    return data;
  },
  me: () => unwrap<CompanyMe>(companyApi.get('/auth/me')),
  async logout() {
    try {
      await companyApi.post('/auth/logout');
    } finally {
      tokenStore.set('company', null);
    }
  },
  forgotPassword: (email: string) => companyApi.post('/auth/forgot-password', { email }),
  resetPassword: (body: { email: string; token: string; password: string; password_confirmation: string }) =>
    companyApi.post('/auth/reset-password', body),
  verifyEmail: (token: string) => companyApi.post('/auth/verify-email', { token }),
  resendVerification: () => companyApi.post('/auth/resend-verification'),
  sessions: () => unwrap<SessionInfo[]>(companyApi.get('/auth/sessions')),
  revokeSession: (id: string) => companyApi.delete(`/auth/sessions/${id}`),
};

export const adminAuth = {
  async login(input: LoginInput): Promise<TokenPayload<AdminMe>> {
    const data = await unwrap<TokenPayload<AdminMe>>(adminApi.post('/admin/auth/login', input));
    tokenStore.set('admin', data.access_token);
    return data;
  },
  me: () => unwrap<AdminMe>(adminApi.get('/admin/auth/me')),
  async logout() {
    try {
      await adminApi.post('/admin/auth/logout');
    } finally {
      tokenStore.set('admin', null);
    }
  },
};

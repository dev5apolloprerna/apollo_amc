import type { SubscriptionSummary } from './billing';

export type Realm = 'company' | 'admin';

export interface CompanyMe {
  user: { id: number; name: string; email: string; mobile: string | null; email_verified: boolean };
  company: {
    public_id: string;
    name: string;
    status: 'pending_verification' | 'active' | 'suspended';
    timezone: string;
    currency: string;
    date_format: string;
    logo_url: string | null;
  };
  membership: { id: number; is_owner: boolean; branch_ids: number[] | null };
  roles: string[];
  permissions: string[];
  home_route: '/dashboard' | '/technician/dashboard';
  subscription: SubscriptionSummary | null;
}

export interface AdminMe {
  admin: { id: number; name: string; email: string };
  permissions: string[];
  home_route: '/admin/dashboard';
}

export interface TokenPayload<M> {
  access_token: string;
  token_type: 'Bearer';
  expires_in: number;
  me: M;
}

export interface CompanyChoice {
  public_id: string;
  name: string;
  status: string;
}

export interface CompanySelectionRequired {
  requires_company_selection: true;
  companies: CompanyChoice[];
}

export interface SessionInfo {
  session_id: string;
  current: boolean;
  client_type?: 'web' | 'mobile';
  device_name?: string | null;
  ip: string;
  user_agent: string;
  signed_in_at: string;
  last_used_at: string;
}

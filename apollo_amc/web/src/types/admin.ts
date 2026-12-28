import type { SubscriptionSummary } from './billing';

export interface DashboardData {
  range: { key: string; label: string; from: string; to: string };
  cards: {
    total_companies: number;
    active_subscriptions: number;
    trial_companies: number;
    expired_subscriptions: number;
    suspended_companies: number;
    new_registrations_today: number;
    mrr: number;
    arr: number;
    collections: number;
    renewals_due: number;
    failed_payments: number;
    trial_to_paid_rate: number;
  };
  charts: {
    monthly: { month: string; key: string; registrations: number; revenue: number; payments_success: number; payments_failed: number; renewals: number }[];
    plan_wise: { name: string; value: number }[];
    industry_wise: { name: string; value: number }[];
    status: { status: string; name: string; value: number }[];
    funnel: { name: string; value: number }[];
  };
  filters: { industries: { code: string; name: string }[]; plans: { code: string; name: string }[] };
}

export interface CompanyRow {
  public_id: string;
  name: string;
  industry_code: string | null;
  gstin: string | null;
  email: string | null;
  phone: string | null;
  state_code: string | null;
  status: string;
  state: string;
  is_sample: boolean;
  owner: { name: string; email: string; mobile: string | null } | null;
  plan: { code: string; name: string } | null;
  is_trial: boolean;
  paid_through: string | null;
  created_at: string;
}

export interface CompanyDetail extends CompanyRow {
  address: Record<string, string | null> | null;
  website: string | null;
  timezone: string;
  suspension_reason: string | null;
  suspended_at: string | null;
  business: {
    employee_count_range: string | null;
    technician_count_range: string | null;
    approx_amc_count: number | null;
    service_categories: string[] | null;
    notification_channels: string[] | null;
  };
  subscription: SubscriptionSummary | null;
  users: { name: string; email: string; status: string; is_owner: boolean }[];
  payments: { id: number; date: string; amount: string; status: string; method: string | null; reference: string; plan: string | null; cycle: string | null; invoice: { id: number; invoice_no: string } | null }[];
}

export interface AdminPlan {
  id: number;
  code: string;
  name: string;
  description: string | null;
  is_custom: boolean;
  is_public: boolean;
  trial_eligible: boolean;
  status: 'active' | 'inactive';
  sort_order: number;
  prices: { id: number; cycle: string; duration_days: number; inclusive_price: string; tax_rate: string; status: string }[];
  limits: Record<string, number>;
  features: string[];
}

export interface AdminPayment {
  id: number;
  date: string;
  company: { public_id: string; name: string } | null;
  plan: string | null;
  cycle: string | null;
  amount: string;
  gst: string | null;
  status: string;
  method: string | null;
  reference: string;
  failure_reason: string | null;
  invoice: { id: number; invoice_no: string } | null;
}

export const STATE_LABEL: Record<string, string> = {
  active: 'Active', expiring_soon: 'Expiring soon', trial: 'Trial', grace_period: 'Grace period', expired: 'Expired',
  suspended: 'Suspended', pending_verification: 'Unverified', no_subscription: 'No subscription', cancelled: 'Cancelled',
};

export const STATE_TONE: Record<string, 'success' | 'warning' | 'danger' | 'teal' | 'neutral' | 'primary'> = {
  active: 'success', expiring_soon: 'warning', trial: 'teal', grace_period: 'warning', expired: 'danger',
  suspended: 'danger', pending_verification: 'neutral', no_subscription: 'neutral', cancelled: 'danger',
};

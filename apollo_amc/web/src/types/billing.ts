export type SubscriptionStatus =
  | 'trial'
  | 'active'
  | 'expiring_soon'
  | 'grace_period'
  | 'expired'
  | 'cancelled'
  | 'suspended';

export interface SubscriptionSummary {
  status: SubscriptionStatus;
  is_trial: boolean;
  read_only: boolean;
  plan: { id: number; code: string; name: string } | null;
  cycle: string | null;
  starts_on: string | null;
  paid_through: string | null;
  grace_until: string | null;
  days_left: number;
  auto_renew: boolean;
  limits: Record<string, number>;
  usage: Record<string, number>;
  features: string[];
  data_retention_days: number;
}

export interface PlanPriceOption {
  id: number;
  cycle: string;
  cycle_label: string;
  duration_days: number;
  price: string;
  taxable: string;
  gst: string;
  tax_rate: string;
  per_month: string;
}

export interface CatalogPlan {
  id: number;
  code: string;
  name: string;
  description: string | null;
  is_custom: boolean;
  prices: PlanPriceOption[];
  limits: Record<string, number>;
  features: string[];
}

export interface CheckoutOrder {
  order_id: string;
  gateway: 'razorpay' | 'simulator';
  key_id: string | null;
  gateway_order_id: string | null;
  amount_paise: number;
  amount: string;
  taxable_amount: string;
  tax_amount: string;
  currency: 'INR';
  description: string;
  prefill: { name: string; email: string; contact: string | null };
  company_name: string;
}

export interface SaasInvoice {
  id: number;
  invoice_no: string;
  invoice_date: string;
  description: string | null;
  taxable_value: string;
  total_tax: string;
  total_amount: string;
  payment_status: string;
}

export const LIMIT_LABELS: Record<string, string> = {
  customers: 'Customers',
  active_amcs: 'Active AMC contracts',
  equipment: 'Equipment',
  staff: 'Staff accounts',
  technicians: 'Technicians',
  branches: 'Branches',
  storage_mb: 'Storage (MB)',
};

export const FEATURE_LABELS: Record<string, string> = {
  customers: 'Customer management',
  equipment: 'Equipment management',
  amc_contracts: 'AMC management',
  service_reminders: 'Service reminders',
  basic_scheduling: 'Basic service scheduling',
  basic_reports: 'Basic reports',
  technician_portal: 'Technician portal',
  digital_service_report: 'Digital service reports',
  complaints: 'Complaint management',
  technician_assignment: 'Technician assignment',
  preventive_maintenance: 'Preventive maintenance',
  service_checklists: 'Service checklists',
  renewal_pipeline: 'Renewal pipeline',
  quotations: 'Quotations',
  customer_payments: 'Customer payments',
  excel_reports: 'Excel reports',
  excel_import: 'Excel import',
  multi_branch: 'Multi-branch management',
  advanced_analytics: 'Advanced analytics',
  qr_equipment: 'QR-based equipment',
  custom_checklists: 'Custom checklists',
  renewal_automation: 'Renewal automation',
  whatsapp: 'WhatsApp integration',
  advanced_reports: 'Advanced reports',
  api_integrations: 'API integrations',
  custom_limits: 'Custom limits',
  priority_support: 'Priority support',
};

export interface Branch {
  id: number;
  name: string;
  code: string;
  address: Record<string, string | null> | null;
  contact_person: string | null;
  phone: string | null;
  email: string | null;
  status: 'active' | 'inactive';
  customers_count?: number;
  equipment_count?: number;
}

export interface Employee {
  id: number;
  user_id: number;
  name: string;
  email: string;
  mobile: string | null;
  designation: string | null;
  employee_code: string | null;
  is_owner: boolean;
  is_me: boolean;
  status: 'active' | 'disabled' | 'invited';
  branch_ids: number[] | null;
  roles: { id: number; name: string; slug: string }[];
  last_login_at: string | null;
}

export interface CustomerRow {
  id: number;
  customer_code: string;
  type: 'individual' | 'business';
  name: string;
  company_name: string | null;
  contact_person: string | null;
  mobile: string;
  alternate_mobile: string | null;
  email: string | null;
  gstin: string | null;
  city: string | null;
  state: string | null;
  state_code: string | null;
  pincode: string | null;
  status: string;
  branch: { id: number; name: string } | null;
  branch_id: number | null;
  assigned_user: { id: number; name: string } | null;
  equipment_count: number | null;
  active_contracts_count: number | null;
}

export interface CustomerLocation {
  id: number;
  customer_id: number;
  name: string;
  address_line1: string;
  address_line2: string | null;
  city: string;
  state: string | null;
  state_code: string | null;
  pincode: string | null;
  contact_person: string | null;
  contact_phone: string | null;
  is_primary: boolean;
  equipment_count: number | null;
}

export interface CustomerContact {
  id?: number;
  name: string;
  designation: string | null;
  mobile: string | null;
  email: string | null;
  is_primary: boolean;
  whatsapp_opt_in: boolean;
  email_opt_in: boolean;
}

export interface CustomerDetail extends CustomerRow {
  billing_address: { line1?: string | null; line2?: string | null };
  notes: string | null;
  locations: CustomerLocation[];
  contacts: CustomerContact[];
  stats: { equipment: number; active_contracts: number; contract_value: number };
}

export interface CustomField {
  id?: number;
  label: string;
  field_key: string;
  field_type: 'text' | 'number' | 'date' | 'select' | 'boolean' | 'textarea';
  options: string[] | null;
  unit: string | null;
  is_required: boolean;
}

export interface EquipmentCategory {
  id: number;
  name: string;
  code: string | null;
  description: string | null;
  status: 'active' | 'inactive';
  equipment_count: number;
  fields: CustomField[];
}

export interface AmcType {
  id: number;
  name: string;
  code: string;
  category: string;
  parts_included: boolean;
  description: string | null;
  is_active: boolean;
}

export interface EquipmentRow {
  id: number;
  asset_code: string;
  name: string;
  brand: string | null;
  model_no: string | null;
  serial_no: string | null;
  status: string;
  category: { id: number; name: string } | null;
  category_id: number | null;
  customer: { id: number; name: string; customer_code: string } | null;
  customer_id: number;
  location_id: number | null;
  location_name: string | null;
  installation_date: string | null;
  warranty_expiry: string | null;
  warranty_status: string | null;
}

export interface EquipmentDetail extends EquipmentRow {
  location: Record<string, string | null> | null;
  branch: { id: number; name: string } | null;
  purchase_date: string | null;
  warranty_start: string | null;
  notes: string | null;
  quantity: number;
  qr_public_id: string | null;
  custom_fields: (CustomField & { value: string | null })[];
  warranties: { id: number; provider: string | null; terms: string | null; start_date: string; expiry_date: string; status: string | null }[];
  contracts: { id: number; contract_no: string; status: string; start_date: string; end_date: string; coverage_notes: string | null }[];
}

export interface ContractRow {
  id: number;
  contract_no: string;
  status: string;
  payment_status: string;
  customer: { id: number; name: string; customer_code: string } | null;
  customer_id: number;
  amc_type: { id: number; name: string } | null;
  amc_type_id: number;
  service_manager: { id: number; name: string } | null;
  service_manager_id: number | null;
  start_date: string;
  end_date: string;
  duration_months: number;
  contract_value: string;
  total_amount: string;
  equipment_count: number | null;
  branch_id: number | null;
}

export interface ContractDetail extends ContractRow {
  branch: { id: number; name: string } | null;
  customer: { id: number; name: string; customer_code: string; mobile?: string; email?: string | null; gstin?: string | null; city?: string | null; state_code?: string | null };
  amc_type: { id: number; name: string; code?: string; category?: string; parts_included?: boolean } | null;
  discount: string;
  gst_treatment: 'exclusive' | 'inclusive' | 'exempt';
  tax_rate: string;
  taxable_amount: string;
  tax_amount: string;
  service_frequency: string;
  preventive_visits: number;
  breakdown_visits: number | null;
  response_time_hours: number | null;
  parts_coverage: 'included' | 'excluded' | 'partial';
  coverage_terms: string | null;
  exclusions: string | null;
  payment_terms: string | null;
  notes: string | null;
  amount_paid: string;
  activated_at: string | null;
  cancelled_at: string | null;
  cancellation_reason: string | null;
  created_by: string | null;
  equipment: { equipment_id: number; asset_code: string; name: string; brand: string | null; model_no: string | null; serial_no: string | null; category: string | null; location: string | null; coverage_notes: string | null; overlap_approved: boolean }[];
}

export interface Overlap {
  equipment_id: number;
  equipment: string;
  contract_id: number;
  contract_no: string;
  start_date: string;
  end_date: string;
}

export const FREQUENCIES = [
  { value: 'weekly', label: 'Weekly' }, { value: 'monthly', label: 'Monthly' }, { value: 'bi_monthly', label: 'Every two months' },
  { value: 'quarterly', label: 'Quarterly' }, { value: 'half_yearly', label: 'Half-yearly' }, { value: 'yearly', label: 'Yearly' },
  { value: 'custom', label: 'Custom' },
];

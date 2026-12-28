export interface LineItem {
  id?: number;
  equipment_id: number | null;
  equipment?: string | null;
  description: string;
  hsn_sac: string | null;
  quantity: string;
  unit: string | null;
  rate: string;
  discount: string;
  tax_rate: string;
  taxable_amount?: string;
  tax_amount?: string;
  total?: string;
}

export interface Totals { subtotal: string; discount: string; taxable: string; cgst: string; sgst: string; igst: string; tax: string; total: string }

export interface QuotationRow {
  id: number; quotation_no: string; type: string; status: string; quotation_date: string; valid_until: string;
  customer_id: number; customer_name: string | null; customer_code: string | null; amc_contract_id: number | null;
  grand_total: string; taxable_amount: string; converted_contract_id: number | null;
}

export interface QuotationDetail extends QuotationRow {
  customer: { id: number; name: string; customer_code: string; mobile: string; email: string | null; gstin: string | null; state_code: string | null } | null;
  amc_contract: { id: number; contract_no: string } | null;
  complaint: { id: number; complaint_no: string } | null;
  converted_contract: { id: number; contract_no: string } | null;
  invoice: { id: number; invoice_no: string } | null;
  pricing_mode: 'exclusive' | 'inclusive'; place_of_supply: string | null;
  subtotal: string; discount: string; cgst: string; sgst: string; igst: string; tax_amount: string;
  terms: string | null; notes: string | null; sent_at: string | null; viewed_at: string | null; accepted_at: string | null; accepted_by_name: string | null;
  rejected_at: string | null; rejection_reason: string | null; public_url: string; created_by: string | null; items: LineItem[];
}

export interface InvoiceRow {
  id: number; invoice_no: string; status: string; invoice_date: string; due_date: string | null; overdue: boolean;
  customer_id: number; customer_name: string | null; customer_code: string | null; amc_contract_id: number | null; contract_no: string | null;
  total_amount: string; amount_paid: string; balance: string;
}

export interface PaymentRow {
  id: number; receipt_no: string; payment_date: string; amount: string; mode: string; transaction_reference: string | null; cheque_no: string | null;
  bank_name: string | null; status: string; notes: string | null; customer_id: number; customer_name: string | null;
  customer_invoice_id: number | null; invoice_no: string | null; amc_contract_id: number | null; contract_no: string | null;
}

export interface InvoiceDetail extends InvoiceRow {
  customer: { id: number; name: string; customer_code: string; mobile: string; email: string | null; gstin: string | null; state_code: string | null } | null;
  quotation: { id: number; quotation_no: string } | null;
  place_of_supply: string | null; subtotal: string; discount: string; taxable_amount: string; cgst: string; sgst: string; igst: string; tax_amount: string;
  notes: string | null; created_by: string | null; items: LineItem[]; payments: PaymentRow[];
}

export interface RenewalRow {
  id: number; status: string; amc_contract_id: number; contract_no: string | null; contract_status: string | null; end_date: string | null; days_left: number | null;
  customer_name: string | null; customer_code: string | null; customer_mobile: string | null; assigned_user_id: number | null; assigned_user: string | null;
  current_value: string; proposed_value: string | null; next_follow_up_date: string | null; follow_up_due: boolean;
  quotation: { id: number; quotation_no: string; status: string; grand_total: string } | null; renewed_contract_id: number | null; lost_reason: string | null;
}

export interface RenewalDetail extends RenewalRow {
  contract: { id: number; contract_no: string; status: string; start_date: string; end_date: string; amc_type: string | null; total_amount: string; contract_value: string; equipment_count: number; payment_status: string } | null;
  customer: { id: number; name: string; customer_code: string; mobile: string; email: string | null } | null;
  renewed_contract: { id: number; contract_no: string; status: string } | null;
  followups: { id: number; date: string; channel: string; outcome: string | null; next: string | null; by: string | null }[];
}

export const QUOTATION_TYPES = [
  { value: 'new_amc', label: 'New AMC' }, { value: 'amc_renewal', label: 'AMC renewal' }, { value: 'chargeable_service', label: 'Chargeable service' },
  { value: 'equipment_maintenance', label: 'Equipment maintenance' }, { value: 'spare_parts', label: 'Spare parts' },
];

export const PAYMENT_MODES = [
  { value: 'upi', label: 'UPI' }, { value: 'bank_transfer', label: 'Bank transfer (NEFT/RTGS/IMPS)' }, { value: 'cash', label: 'Cash' },
  { value: 'cheque', label: 'Cheque' }, { value: 'card', label: 'Card' }, { value: 'other', label: 'Other' },
];

export const RENEWAL_STATUSES = [
  { value: 'not_contacted', label: 'Not contacted' }, { value: 'follow_up_pending', label: 'Follow-up pending' }, { value: 'customer_contacted', label: 'Customer contacted' },
  { value: 'quotation_draft', label: 'Quotation draft' }, { value: 'quotation_sent', label: 'Quotation sent' }, { value: 'negotiation', label: 'Negotiation' },
  { value: 'accepted', label: 'Accepted' }, { value: 'renewed', label: 'Renewed' }, { value: 'declined', label: 'Declined' }, { value: 'lost', label: 'Lost' },
];

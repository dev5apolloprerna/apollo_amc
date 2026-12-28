export interface VisitRow {
  id: number;
  visit_no: string;
  kind: 'preventive' | 'breakdown' | 'installation' | 'inspection';
  status: string;
  scheduled_date: string;
  scheduled_time: string | null;
  sequence_no: number | null;
  customer_id: number;
  customer: { id: number; name: string; customer_code: string } | null;
  location_name: string | null;
  technician_id: number | null;
  technician_name: string | null;
  amc_contract_id: number | null;
  contract_no: string | null;
  complaint_id: number | null;
  complaint_no: string | null;
  priority: string | null;
  equipment_count: number | null;
  completed_at: string | null;
}

export interface VisitDetail extends VisitRow {
  customer: { id: number; name: string; customer_code: string; mobile?: string; email?: string | null } | null;
  location: { id: number; name: string; address_line1: string; address_line2: string | null; city: string; pincode: string | null; contact_person: string | null; contact_phone: string | null; latitude: string | null; longitude: string | null } | null;
  technician: { id: number; name: string; mobile: string | null } | null;
  contract: { id: number; contract_no: string; status: string; end_date: string; parts_coverage: string } | null;
  complaint: { id: number; complaint_no: string; description: string; priority: string; status: string; expected_resolution_at: string | null } | null;
  service_type: { id: number; name: string; kind: string } | null;
  equipment: { id: number; asset_code: string; name: string; brand: string | null; model_no: string | null; serial_no: string | null; category: string | null }[];
  report: { id: number; report_no: string; status: string; signed: boolean } | null;
  arrived_at: string | null;
  started_at: string | null;
  duration_minutes: number | null;
  cancellation_reason: string | null;
  follow_up_required: boolean;
  created_by: string | null;
  history: { from: string | null; to: string; old_date: string | null; new_date: string | null; reason: string | null; by: string | null; at: string }[];
}

export interface CalendarVisit {
  id: number; visit_no: string; kind: string; status: string; date: string; time: string | null;
  customer: string | null; location: string | null; technician: string | null; technician_id: number | null;
}

export interface Technician { user_id: number; name: string; mobile: string | null; is_technician: boolean; visits_on_date: number; open_complaints: number }

export interface ChecklistQuestionDef {
  id: number;
  question: string;
  type: 'yes_no' | 'pass_fail' | 'good_average_poor' | 'multiple_choice' | 'numeric' | 'text' | 'not_applicable';
  options: string[] | null;
  is_required: boolean;
  allow_na: boolean;
  unit: string | null;
  min_value: number | null;
  max_value: number | null;
}

export interface JobPayload {
  visit: VisitDetail;
  contacts: { name: string; designation: string | null; mobile: string | null }[];
  can_work: boolean;
  checklists: { version_id: number; name: string; version: number; questions: ChecklistQuestionDef[] }[];
}

export interface ComplaintRow {
  id: number;
  complaint_no: string;
  status: string;
  priority: 'low' | 'medium' | 'high' | 'critical';
  source: string;
  category: string | null;
  description: string;
  customer_id: number;
  customer_name: string | null;
  customer_code: string | null;
  equipment_id: number | null;
  equipment_name: string | null;
  location_name: string | null;
  amc_contract_id: number | null;
  amc_coverage: string;
  warranty_coverage: string;
  is_chargeable: boolean;
  technician_id: number | null;
  technician_name: string | null;
  reported_at: string;
  expected_resolution_at: string | null;
  sla: 'none' | 'met' | 'missed' | 'breached' | 'due_soon' | 'on_track';
  reporter_name: string | null;
  reporter_phone: string | null;
}

export interface ComplaintDetail extends ComplaintRow {
  customer: { id: number; name: string; customer_code: string; mobile: string; email: string | null } | null;
  location: { id: number; name: string; address_line1: string; city: string; pincode: string | null; contact_person: string | null; contact_phone: string | null } | null;
  equipment: { id: number; asset_code: string; name: string; brand: string | null; model_no: string | null; serial_no: string | null; category: string | null; warranty_expiry: string | null } | null;
  contract: { id: number; contract_no: string; status: string; end_date: string; parts_coverage: string; response_time_hours: number | null } | null;
  technician: { id: number; name: string; mobile: string | null } | null;
  notes: string | null;
  created_by: string | null;
  resolved_at: string | null;
  closed_at: string | null;
  visits: { id: number; visit_no: string; status: string; scheduled_date: string; scheduled_time: string | null; technician: string | null; report_id: number | null; report_no: string | null }[];
  attachments: { id: number; mime: string; size_bytes: number; created_at: string }[];
  history: { from: string | null; to: string; note: string | null; by: string | null; at: string }[];
  allowed_statuses: string[];
}

export interface ReportRow {
  id: number; report_no: string; status: string; created_at: string; visit_id: number; visit_no: string; kind: string;
  customer: { id: number; name: string; customer_code: string } | null; technician: string | null; signed: boolean; follow_up_required: boolean;
}

export interface ReportDetail {
  id: number; report_no: string; status: string; revision: number; created_at: string; approved_at: string | null; approved_by: string | null;
  findings: string | null; work_performed: string; recommendations: string | null; next_service_date: string | null;
  technician: { id: number; name: string; mobile: string | null } | null;
  acknowledgment_method: string; acknowledged_by_name: string | null; acknowledged_at: string | null;
  signature: { name: string; designation: string | null; signed_at: string } | null;
  visit: {
    id: number; visit_no: string; kind: string; scheduled_date: string; started_at: string | null; completed_at: string | null; duration_minutes: number | null;
    follow_up_required: boolean; customer: { id: number; name: string; customer_code: string; mobile: string; email: string | null } | null; location: string | null;
    contract_no: string | null; complaint: { id: number; complaint_no: string; description: string } | null;
    equipment: { id: number; asset_code: string; name: string; brand: string | null; model_no: string | null; serial_no: string | null; category: string | null }[];
  };
  answers: { checklist: string; question: string; type: string; answer: string | null; unit: string | null; remarks: string | null; flag: boolean }[];
  parts: { part_name: string; part_code: string | null; quantity: number; unit: string | null; is_chargeable: boolean; unit_price: number | null; notes: string | null }[];
  photos: { id: number; type: string; caption: string | null }[];
}

export interface ChecklistRow {
  id: number; name: string; is_active: boolean; is_default: boolean; equipment_category: { id: number; name: string } | null;
  service_type: { id: number; name: string } | null; version: number | null; published_at: string | null; questions_count: number;
}

export interface ServiceType { id: number; name: string; code: string; kind: string; default_duration_minutes: number | null; is_active: boolean }

export const VISIT_KINDS = [
  { value: 'preventive', label: 'Preventive' }, { value: 'breakdown', label: 'Breakdown' },
  { value: 'installation', label: 'Installation' }, { value: 'inspection', label: 'Inspection' },
];

export const PRIORITIES = [
  { value: 'critical', label: 'Critical' }, { value: 'high', label: 'High' }, { value: 'medium', label: 'Medium' }, { value: 'low', label: 'Low' },
];

export const SOURCES = [
  { value: 'phone', label: 'Phone call' }, { value: 'whatsapp', label: 'WhatsApp' }, { value: 'email', label: 'Email' },
  { value: 'manual', label: 'Walk-in / other' }, { value: 'qr_code', label: 'QR code' }, { value: 'customer_portal', label: 'Customer portal' },
];

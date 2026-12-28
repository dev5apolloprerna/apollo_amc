import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { ArrowLeft, ShieldCheck, ShieldOff } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader, SelectField, TextAreaField, TextField } from '@/components/ui';
import { CustomerPicker, type CustomerOption } from '@/components/data/CustomerPicker';
import { TechnicianSelect } from '@/components/service/TechnicianSelect';
import { today } from '@/components/service/VisitActionModals';
import { useCompanyAuth } from '@/context/AuthContext';
import { toApiError } from '@/services/api';
import { fetchList, fetchOne, send } from '@/services/resources';
import type { CustomerDetail, CustomerLocation, EquipmentRow } from '@/types/core';
import { PRIORITIES, SOURCES } from '@/types/service';
import { date } from '@/utils/format';

interface Coverage { amc_coverage: string; warranty_coverage: string; is_chargeable: boolean; note: string; contract: { id: number; contract_no: string; response_time_hours: number | null; end_date: string } | null; location_id: number | null }

export default function ComplaintFormPage() {
  const nav = useNavigate();
  const [sp] = useSearchParams();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const [customer, setCustomer] = useState<CustomerOption | null>(null);
  const [f, setF] = useState({ equipment_id: sp.get('equipment_id') ?? '', location_id: '', description: '', category: '', priority: 'medium', source: 'phone',
    reporter_name: '', reporter_phone: '', notes: '', technician_id: '', scheduled_date: today(), scheduled_time: '' });
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const preset = sp.get('customer_id');
  const presetQ = useQuery({ queryKey: ['customer', preset], queryFn: () => fetchOne<CustomerDetail>(`/customers/${preset}`), enabled: Boolean(preset) });
  useEffect(() => {
    const p = presetQ.data;
    if (p) setCustomer({ id: p.id, name: p.name, customer_code: p.customer_code, company_name: p.company_name, mobile: p.mobile, state_code: p.state_code });
  }, [presetQ.data]);

  const equipment = useQuery({ queryKey: ['equipment', { customer_id: customer?.id, per_page: 100 }], queryFn: () => fetchList<EquipmentRow>('/equipment', { customer_id: customer!.id, per_page: 100 }), enabled: Boolean(customer) });
  const locations = useQuery({ queryKey: ['customer-locations', customer?.id], queryFn: () => fetchOne<CustomerLocation[]>(`/customers/${customer!.id}/locations`), enabled: Boolean(customer) && can('customer_locations.view') });
  const coverage = useQuery({ queryKey: ['coverage', f.equipment_id], queryFn: () => fetchOne<Coverage>('/complaints/coverage', { equipment_id: f.equipment_id }), enabled: Boolean(f.equipment_id) });
  const set = (k: keyof typeof f, v: string) => setF((p) => ({ ...p, [k]: v }));
  const err = (k: string) => errors[k]?.[0];

  const save = useMutation({
    mutationFn: () => send<{ id: number }>('post', '/complaints', {
      customer_id: customer?.id, equipment_id: f.equipment_id ? Number(f.equipment_id) : null, location_id: f.location_id ? Number(f.location_id) : null,
      description: f.description, category: f.category || null, priority: f.priority, source: f.source, reporter_name: f.reporter_name || null,
      reporter_phone: f.reporter_phone || null, notes: f.notes || null, technician_id: f.technician_id ? Number(f.technician_id) : null,
      scheduled_date: f.technician_id ? f.scheduled_date : null, scheduled_time: f.technician_id && f.scheduled_time ? f.scheduled_time : null,
    }),
    onSuccess: (r) => { toast.success(r.message); void qc.invalidateQueries({ queryKey: ['complaints'] }); nav(`/complaints/${r.data.id}`); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  const cov = coverage.data;

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <div>
        <Link to="/complaints" className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Complaints</Link>
        <h1 className="mt-2 text-2xl font-bold tracking-tight">New complaint</h1>
      </div>

      <Card>
        <CardHeader title="Who and what" />
        <div className="grid gap-4 p-5 sm:grid-cols-2">
          <div className="sm:col-span-2"><CustomerPicker required value={customer} onChange={(c) => { setCustomer(c); setF((p) => ({ ...p, equipment_id: '', location_id: '' })); }} error={err('customer_id')} /></div>
          <SelectField label="Equipment" placeholder={customer ? 'Not sure / whole site' : 'Pick a customer first'} disabled={!customer} value={f.equipment_id} onChange={(e) => set('equipment_id', e.target.value)}
            options={(equipment.data?.items ?? []).map((e) => ({ value: String(e.id), label: `${e.name} · ${e.asset_code}${e.serial_no ? ` · ${e.serial_no}` : ''}` }))} error={err('equipment_id')} />
          {!f.equipment_id && (locations.data ?? []).length > 0 && (
            <SelectField label="Location" placeholder="Select" value={f.location_id} onChange={(e) => set('location_id', e.target.value)} options={(locations.data ?? []).map((l) => ({ value: String(l.id), label: `${l.name} — ${l.city}` }))} />
          )}
          {cov && (
            <div className="sm:col-span-2">
              <Alert tone={cov.amc_coverage === 'covered' ? 'success' : cov.warranty_coverage === 'covered' ? 'info' : 'warning'}
                title={cov.amc_coverage === 'covered' ? 'Covered by AMC' : cov.amc_coverage === 'partially_covered' ? 'Partly covered by AMC' : cov.warranty_coverage === 'covered' ? 'In warranty' : 'Not covered — chargeable'}>
                <span className="inline-flex items-center gap-1">{cov.is_chargeable ? <ShieldOff className="h-4 w-4" /> : <ShieldCheck className="h-4 w-4" />}{cov.note}</span>
                {cov.contract?.response_time_hours && <p className="mt-1">Contract response time: {cov.contract.response_time_hours} hours (contract till {date(cov.contract.end_date)}).</p>}
              </Alert>
            </div>
          )}
          <TextAreaField className="sm:col-span-2" label="Problem reported" required rows={4} placeholder="What the customer said, error codes, since when…" value={f.description} onChange={(e) => set('description', e.target.value)} error={err('description')} />
          <SelectField label="Priority" value={f.priority} onChange={(e) => set('priority', e.target.value)} options={PRIORITIES} />
          <SelectField label="Received via" value={f.source} onChange={(e) => set('source', e.target.value)} options={SOURCES.filter((s) => s.value !== 'qr_code' && s.value !== 'customer_portal')} />
          <TextField label="Category" placeholder="e.g. Not cooling, Noise, Leak" value={f.category} onChange={(e) => set('category', e.target.value)} />
          <div />
          <TextField label="Reported by" value={f.reporter_name} onChange={(e) => set('reporter_name', e.target.value)} />
          <TextField label="Caller phone" value={f.reporter_phone} onChange={(e) => set('reporter_phone', e.target.value)} />
          <TextAreaField className="sm:col-span-2" label="Internal notes" value={f.notes} onChange={(e) => set('notes', e.target.value)} />
        </div>
      </Card>

      {can('complaints.assign') && (
        <Card>
          <CardHeader title="Assign now (optional)" description="Creates the breakdown visit for the technician." />
          <div className="grid gap-4 p-5 sm:grid-cols-3">
            <TechnicianSelect value={f.technician_id} onChange={(v) => set('technician_id', v)} date={f.scheduled_date} placeholder="Assign later" />
            <TextField label="Visit date" type="date" min={today()} value={f.scheduled_date} disabled={!f.technician_id} onChange={(e) => set('scheduled_date', e.target.value)} error={err('scheduled_date')} />
            <TextField label="Time" type="time" value={f.scheduled_time} disabled={!f.technician_id} onChange={(e) => set('scheduled_time', e.target.value)} />
          </div>
        </Card>
      )}

      <div className="flex justify-end gap-2">
        <Button variant="outline" onClick={() => nav(-1)}>Cancel</Button>
        <Button loading={save.isPending} onClick={() => save.mutate()}>Register complaint</Button>
      </div>
    </div>
  );
}

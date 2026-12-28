import { useEffect, useRef, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Building, ImageUp, Pencil, Plus, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader, Modal, SelectField, Skeleton, TextAreaField, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCompanyAuth } from '@/context/AuthContext';
import { INDIAN_STATES } from '@/data/indianStates';
import { useCanWrite } from '@/hooks/useWritable';
import { companyApi, toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { Branch } from '@/types/core';

interface CompanyProfile {
  name: string; email: string | null; phone: string | null; website: string | null; gstin: string | null; industry_code: string | null;
  address: { line1?: string; line2?: string; city?: string; state?: string; pincode?: string }; state_code: string | null;
  timezone: string; currency: string; fy_start_month: number; date_format: string; notification_channels: string[];
  logo_url: string | null; settings: Record<string, string | number | null>; date_formats: string[];
}

const TIMEZONES = ['Asia/Kolkata', 'Asia/Dubai', 'Asia/Singapore', 'Asia/Kathmandu', 'Asia/Dhaka', 'Europe/London', 'America/New_York'];
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

export default function CompanySettingsPage() {
  const q = useQuery({ queryKey: ['company'], queryFn: () => fetchOne<CompanyProfile>('/company') });
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Company & branches</h1>
        <p className="mt-1 text-sm text-ink-muted">Your company details appear on AMC contracts, quotations and service reports.</p>
      </div>
      {q.isLoading || !q.data ? <Skeleton className="h-96" /> : <ProfileForm data={q.data} />}
      <Branches />
    </div>
  );
}

function ProfileForm({ data }: { data: CompanyProfile }) {
  const qc = useQueryClient();
  const { reload } = useCompanyAuth();
  const canEdit = useCanWrite('company.edit');
  const [f, setF] = useState(data);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const fileRef = useRef<HTMLInputElement>(null);
  useEffect(() => setF(data), [data]);
  const set = <K extends keyof CompanyProfile>(k: K, v: CompanyProfile[K]) => setF((p) => ({ ...p, [k]: v }));
  const setAddr = (k: string, v: string) => setF((p) => ({ ...p, address: { ...p.address, [k]: v } }));
  const setSetting = (k: string, v: string) => setF((p) => ({ ...p, settings: { ...p.settings, [k]: v } }));
  const err = (k: string) => errors[k]?.[0];

  const save = useMutation({
    mutationFn: () => send('put', '/company', {
      name: f.name, email: f.email || null, phone: f.phone || null, website: f.website || null, gstin: f.gstin ? f.gstin.toUpperCase() : null,
      address: f.address, state_code: f.state_code || null, timezone: f.timezone, currency: 'INR', fy_start_month: Number(f.fy_start_month),
      date_format: f.date_format, notification_channels: f.notification_channels,
      settings: { invoice_prefix: f.settings.invoice_prefix ?? '', invoice_terms: f.settings.invoice_terms ?? '', bank_details: f.settings.bank_details ?? '',
        pdf_footer: f.settings.pdf_footer ?? '', default_tax_rate: f.settings.default_tax_rate ?? 18 },
    }),
    onSuccess: async (r) => { setErrors({}); toast.success(r.message); await qc.invalidateQueries({ queryKey: ['company'] }); await reload(); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });

  const logo = useMutation({
    mutationFn: async (file: File) => {
      const fd = new FormData();
      fd.append('logo', file);
      return (await companyApi.post('/company/logo', fd, { headers: { 'Content-Type': 'multipart/form-data' } })).data;
    },
    onSuccess: async () => { toast.success('Logo updated.'); await qc.invalidateQueries({ queryKey: ['company'] }); await reload(); },
    onError: (e) => toast.error(toApiError(e).message),
  });

  return (
    <Card>
      <CardHeader title="Company profile" actions={canEdit && <Button loading={save.isPending} onClick={() => save.mutate()}>Save changes</Button>} />
      <fieldset disabled={!canEdit} className="grid gap-6 p-5 lg:grid-cols-[12rem_1fr]">
        <div className="flex flex-col items-center gap-3">
          <div className="flex h-36 w-36 items-center justify-center overflow-hidden rounded-card border border-dashed border-border bg-background">
            {f.logo_url ? <img src={f.logo_url} alt="Company logo" className="max-h-full max-w-full object-contain" /> : <Building className="h-10 w-10 text-ink-subtle" />}
          </div>
          <input ref={fileRef} type="file" accept="image/png,image/jpeg,image/webp" className="hidden" onChange={(e) => e.target.files?.[0] && logo.mutate(e.target.files[0])} />
          {canEdit && <Button size="sm" variant="outline" loading={logo.isPending} onClick={() => fileRef.current?.click()}><ImageUp className="h-4 w-4" /> Upload logo</Button>}
          <p className="text-center text-xs text-ink-subtle">PNG/JPG/WebP, up to 2 MB</p>
        </div>
        <div className="space-y-5">
          <div className="grid gap-4 sm:grid-cols-2">
            <TextField label="Company name" required value={f.name} onChange={(e) => set('name', e.target.value)} error={err('name')} />
            <TextField label="GSTIN" value={f.gstin ?? ''} maxLength={15} onChange={(e) => set('gstin', e.target.value.toUpperCase())} error={err('gstin')} />
            <TextField label="Email" type="email" value={f.email ?? ''} onChange={(e) => set('email', e.target.value)} error={err('email')} />
            <TextField label="Phone" value={f.phone ?? ''} onChange={(e) => set('phone', e.target.value)} error={err('phone')} />
            <TextField label="Website" value={f.website ?? ''} placeholder="https://" onChange={(e) => set('website', e.target.value)} error={err('website')} />
          </div>
          <div className="grid gap-4 sm:grid-cols-2">
            <TextField label="Address" value={f.address.line1 ?? ''} onChange={(e) => setAddr('line1', e.target.value)} />
            <TextField label="Address line 2" value={f.address.line2 ?? ''} onChange={(e) => setAddr('line2', e.target.value)} />
            <TextField label="City" value={f.address.city ?? ''} onChange={(e) => setAddr('city', e.target.value)} />
            <SelectField label="State" placeholder="Select" value={f.state_code ?? ''} options={INDIAN_STATES.map((s) => ({ value: s.code, label: s.name }))}
              onChange={(e) => { set('state_code', e.target.value); setAddr('state', INDIAN_STATES.find((s) => s.code === e.target.value)?.name ?? ''); }} />
            <TextField label="PIN code" value={f.address.pincode ?? ''} maxLength={6} onChange={(e) => setAddr('pincode', e.target.value)} error={err('address.pincode')} />
          </div>
          <div className="grid gap-4 sm:grid-cols-3">
            <SelectField label="Time zone" value={f.timezone} options={TIMEZONES.map((t) => ({ value: t, label: t }))} onChange={(e) => set('timezone', e.target.value)} />
            <SelectField label="Financial year starts" value={String(f.fy_start_month)} options={MONTHS.map((m, i) => ({ value: String(i + 1), label: m }))} onChange={(e) => set('fy_start_month', Number(e.target.value))} />
            <SelectField label="Date format" value={f.date_format} options={f.date_formats.map((d) => ({ value: d, label: d }))} onChange={(e) => set('date_format', e.target.value)} />
          </div>
          <div className="grid gap-4 sm:grid-cols-2">
            <TextField label="Document prefix (quotations / invoices)" value={String(f.settings.invoice_prefix ?? '')} onChange={(e) => setSetting('invoice_prefix', e.target.value)} error={err('settings.invoice_prefix')} />
            <TextField label="Default GST rate for AMC (%)" type="number" min={0} max={28} value={String(f.settings.default_tax_rate ?? 18)} onChange={(e) => setSetting('default_tax_rate', e.target.value)} />
            <TextAreaField label="Bank details (printed on contracts)" value={String(f.settings.bank_details ?? '')} onChange={(e) => setSetting('bank_details', e.target.value)} />
            <TextAreaField label="Standard terms" value={String(f.settings.invoice_terms ?? '')} onChange={(e) => setSetting('invoice_terms', e.target.value)} />
            <TextField className="sm:col-span-2" label="PDF footer" value={String(f.settings.pdf_footer ?? '')} onChange={(e) => setSetting('pdf_footer', e.target.value)} />
          </div>
        </div>
      </fieldset>
    </Card>
  );
}

const emptyBranch = { id: 0, name: '', code: '', contact_person: '', phone: '', email: '', status: 'active' as const, city: '', line1: '', pincode: '' };

function Branches() {
  const qc = useQueryClient();
  const canCreate = useCanWrite('branches.create');
  const canEdit = useCanWrite('branches.edit');
  const canDelete = useCanWrite('branches.delete');
  const q = useQuery({ queryKey: ['branches'], queryFn: () => fetchOne<Branch[]>('/branches') });
  const [form, setForm] = useState<typeof emptyBranch | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});

  const save = useMutation({
    mutationFn: (b: typeof emptyBranch) => {
      const body = { name: b.name, code: b.code, contact_person: b.contact_person || null, phone: b.phone || null, email: b.email || null, status: b.status,
        address: { line1: b.line1 || null, city: b.city || null, pincode: b.pincode || null } };
      return b.id ? send('put', `/branches/${b.id}`, body) : send('post', '/branches', body);
    },
    onSuccess: (r) => { toast.success(r.message); setForm(null); setErrors({}); void qc.invalidateQueries({ queryKey: ['branches'] }); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  const del = useMutation({
    mutationFn: (id: number) => send('delete', `/branches/${id}`),
    onSuccess: (r) => { toast.success(r.message); void qc.invalidateQueries({ queryKey: ['branches'] }); },
    onError: (e) => toast.error(toApiError(e).message),
  });

  return (
    <Card>
      <CardHeader title="Branches" description="Customers, equipment and contracts can belong to a branch; employees can be limited to branches."
        actions={canCreate && <Button size="sm" onClick={() => { setErrors({}); setForm({ ...emptyBranch }); }}><Plus className="h-4 w-4" /> Add branch</Button>} />
      <DataTable rows={q.data} loading={q.isLoading} rowKey={(b) => b.id} emptyTitle="No branches yet" emptyText="Single-location businesses can skip branches."
        columns={[
          { key: 'name', header: 'Branch', render: (b) => <><p className="font-semibold">{b.name}</p><p className="text-xs text-ink-muted">{b.code}</p></> },
          { key: 'city', header: 'City', render: (b) => b.address?.city ?? '—' },
          { key: 'contact', header: 'Contact', render: (b) => <>{b.contact_person ?? '—'}<p className="text-xs text-ink-muted">{b.phone}</p></> },
          { key: 'counts', header: 'Customers / equipment', render: (b) => `${b.customers_count ?? 0} / ${b.equipment_count ?? 0}` },
          { key: 'status', header: 'Status', render: (b) => <StatusBadge status={b.status} /> },
          { key: 'actions', header: '', align: 'right', render: (b) => (
            <div className="flex justify-end gap-1">
              {canEdit && <Button size="sm" variant="ghost" aria-label="Edit" onClick={() => { setErrors({}); setForm({ ...emptyBranch, ...b, contact_person: b.contact_person ?? '', phone: b.phone ?? '', email: b.email ?? '', city: b.address?.city ?? '', line1: b.address?.line1 ?? '', pincode: b.address?.pincode ?? '' }); }}><Pencil className="h-4 w-4" /></Button>}
              {canDelete && <Button size="sm" variant="ghost" aria-label="Delete" onClick={() => window.confirm(`Delete branch ${b.name}?`) && del.mutate(b.id)}><Trash2 className="h-4 w-4 text-danger" /></Button>}
            </div>
          ) },
        ]} />
      <Modal open={form !== null} onClose={() => setForm(null)} title={form?.id ? 'Edit branch' : 'Add branch'}
        footer={<><Button variant="outline" onClick={() => setForm(null)}>Cancel</Button><Button loading={save.isPending} onClick={() => form && save.mutate(form)}>Save</Button></>}>
        {form && (
          <div className="grid gap-4 sm:grid-cols-2">
            {errors.branches && <div className="sm:col-span-2"><Alert tone="danger">{errors.branches[0]}</Alert></div>}
            <TextField label="Branch name" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name?.[0]} />
            <TextField label="Code" required value={form.code} maxLength={20} placeholder="e.g. AHD" onChange={(e) => setForm({ ...form, code: e.target.value.toUpperCase() })} error={errors.code?.[0]} />
            <TextField label="Address" value={form.line1} onChange={(e) => setForm({ ...form, line1: e.target.value })} />
            <TextField label="City" value={form.city} onChange={(e) => setForm({ ...form, city: e.target.value })} />
            <TextField label="PIN code" value={form.pincode} maxLength={6} onChange={(e) => setForm({ ...form, pincode: e.target.value })} error={errors['address.pincode']?.[0]} />
            <TextField label="Contact person" value={form.contact_person} onChange={(e) => setForm({ ...form, contact_person: e.target.value })} />
            <TextField label="Phone" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
            <TextField label="Email" type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} error={errors.email?.[0]} />
            <SelectField label="Status" value={form.status} options={[{ value: 'active', label: 'Active' }, { value: 'inactive', label: 'Inactive' }]}
              onChange={(e) => setForm({ ...form, status: e.target.value as 'active' })} />
          </div>
        )}
      </Modal>
    </Card>
  );
}

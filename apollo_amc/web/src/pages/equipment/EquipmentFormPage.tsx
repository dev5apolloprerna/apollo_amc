import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { ArrowLeft } from 'lucide-react';
import { toast } from 'sonner';
import { Button, Card, CardHeader, SelectField, Skeleton, TextAreaField, TextField } from '@/components/ui';
import { CustomerPicker, type CustomerOption } from '@/components/data/CustomerPicker';
import { useCompanyAuth } from '@/context/AuthContext';
import { toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { Branch, CustomField, CustomerDetail, CustomerLocation, EquipmentCategory, EquipmentDetail } from '@/types/core';

const blank = {
  location_id: '', category_id: '', branch_id: '', name: '', brand: '', model_no: '', serial_no: '', quantity: '1', installation_date: '', purchase_date: '',
  warranty_start: '', warranty_expiry: '', warranty_provider: '', status: 'active', notes: '',
};

export default function EquipmentFormPage() {
  const { id } = useParams();
  const [sp] = useSearchParams();
  const editing = Boolean(id);
  const nav = useNavigate();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const [customer, setCustomer] = useState<CustomerOption | null>(null);
  const [f, setF] = useState(blank);
  const [custom, setCustom] = useState<Record<string, string>>({});
  const [errors, setErrors] = useState<Record<string, string[]>>({});

  const existing = useQuery({ queryKey: ['equipment-item', id], queryFn: () => fetchOne<EquipmentDetail>(`/equipment/${id}`), enabled: editing });
  const presetCustomer = sp.get('customer_id');
  const preset = useQuery({ queryKey: ['customer', presetCustomer], queryFn: () => fetchOne<CustomerDetail>(`/customers/${presetCustomer}`), enabled: !editing && Boolean(presetCustomer) });
  const cats = useQuery({ queryKey: ['equipment-categories'], queryFn: () => fetchOne<EquipmentCategory[]>('/equipment-categories') });
  const branches = useQuery({ queryKey: ['branches'], queryFn: () => fetchOne<Branch[]>('/branches'), enabled: can('branches.view') });
  const locations = useQuery({ queryKey: ['customer-locations', customer?.id], queryFn: () => fetchOne<CustomerLocation[]>(`/customers/${customer!.id}/locations`), enabled: Boolean(customer) });

  useEffect(() => {
    const p = preset.data;
    if (p) setCustomer({ id: p.id, name: p.name, customer_code: p.customer_code, company_name: p.company_name, mobile: p.mobile, state_code: p.state_code });
  }, [preset.data]);
  useEffect(() => {
    const e = existing.data;
    if (!e) return;
    if (e.customer) setCustomer({ id: e.customer.id, name: e.customer.name, customer_code: e.customer.customer_code, company_name: null, mobile: '', state_code: null });
    setF({ location_id: e.location_id ? String(e.location_id) : '', category_id: e.category_id ? String(e.category_id) : '', branch_id: e.branch ? String(e.branch.id) : '',
      name: e.name, brand: e.brand ?? '', model_no: e.model_no ?? '', serial_no: e.serial_no ?? '', quantity: String(e.quantity ?? 1),
      installation_date: e.installation_date ?? '', purchase_date: e.purchase_date ?? '', warranty_start: e.warranty_start ?? '', warranty_expiry: e.warranty_expiry ?? '',
      warranty_provider: '', status: e.status, notes: e.notes ?? '' });
    setCustom(Object.fromEntries(e.custom_fields.map((c) => [c.field_key, c.value ?? ''])));
  }, [existing.data]);
  // Default to the customer's primary location.
  useEffect(() => {
    if (!f.location_id && locations.data?.length) setF((p) => ({ ...p, location_id: String((locations.data.find((l) => l.is_primary) ?? locations.data[0]).id) }));
  }, [locations.data, f.location_id]);

  const fields: CustomField[] = cats.data?.find((c) => String(c.id) === f.category_id)?.fields ?? [];
  const set = (k: keyof typeof blank, v: string) => setF((p) => ({ ...p, [k]: v }));
  const err = (k: string) => errors[k]?.[0];

  const save = useMutation({
    mutationFn: () => {
      const body = {
        customer_id: customer?.id, location_id: f.location_id ? Number(f.location_id) : null, category_id: f.category_id ? Number(f.category_id) : null,
        branch_id: f.branch_id ? Number(f.branch_id) : null, name: f.name, brand: f.brand || null, model_no: f.model_no || null, serial_no: f.serial_no || null,
        quantity: Number(f.quantity) || 1, installation_date: f.installation_date || null, purchase_date: f.purchase_date || null,
        warranty_start: f.warranty_start || null, warranty_expiry: f.warranty_expiry || null, warranty_provider: f.warranty_provider || null,
        status: f.status, notes: f.notes || null,
        custom_fields: Object.fromEntries(fields.map((c) => [c.field_key, custom[c.field_key] ?? ''])),
      };
      return editing ? send('put', `/equipment/${id}`, body) : send<{ id: number }>('post', '/equipment', body);
    },
    onSuccess: (r) => {
      toast.success(r.message);
      void qc.invalidateQueries({ queryKey: ['equipment'] });
      void qc.invalidateQueries({ queryKey: ['equipment-item', id] });
      nav(`/equipment/${editing ? id : (r.data as { id: number }).id}`);
    },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });

  if (editing && !existing.data) return <Skeleton className="h-96" />;

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <div>
        <Link to={editing ? `/equipment/${id}` : '/equipment'} className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Back</Link>
        <h1 className="mt-2 text-2xl font-bold tracking-tight">{editing ? `Edit ${existing.data?.asset_code}` : 'Register equipment'}</h1>
      </div>

      <Card>
        <CardHeader title="Owner & location" />
        <div className="grid gap-4 p-5 sm:grid-cols-2">
          <CustomerPicker required value={customer} onChange={(c) => { setCustomer(c); set('location_id', ''); }} error={err('customer_id') ?? err('customers')} />
          <SelectField label="Location" placeholder={customer ? 'Select location' : 'Pick a customer first'} disabled={!customer} value={f.location_id}
            onChange={(e) => set('location_id', e.target.value)} options={(locations.data ?? []).map((l) => ({ value: String(l.id), label: `${l.name} — ${l.city}` }))} error={err('location_id')} />
          {(branches.data ?? []).length > 0 && <SelectField label="Branch" placeholder="Same as customer" value={f.branch_id} onChange={(e) => set('branch_id', e.target.value)} options={(branches.data ?? []).map((b) => ({ value: String(b.id), label: b.name }))} />}
        </div>
      </Card>

      <Card>
        <CardHeader title="Equipment details" />
        <div className="grid gap-4 p-5 sm:grid-cols-2">
          <SelectField label="Equipment type" placeholder="Select type" value={f.category_id} onChange={(e) => set('category_id', e.target.value)}
            options={(cats.data ?? []).filter((c) => c.status === 'active' || String(c.id) === f.category_id).map((c) => ({ value: String(c.id), label: c.name }))} error={err('category_id')} />
          <TextField label="Name" required placeholder="e.g. Split AC – Server room" value={f.name} onChange={(e) => set('name', e.target.value)} error={err('name')} />
          <TextField label="Brand" value={f.brand} onChange={(e) => set('brand', e.target.value)} />
          <TextField label="Model no." value={f.model_no} onChange={(e) => set('model_no', e.target.value)} />
          <TextField label="Serial no." value={f.serial_no} onChange={(e) => set('serial_no', e.target.value)} error={err('serial_no')} />
          <TextField label="Quantity" type="number" min={1} value={f.quantity} onChange={(e) => set('quantity', e.target.value)} error={err('quantity')} />
          <TextField label="Installation date" type="date" value={f.installation_date} onChange={(e) => set('installation_date', e.target.value)} error={err('installation_date')} />
          <TextField label="Purchase date" type="date" value={f.purchase_date} onChange={(e) => set('purchase_date', e.target.value)} error={err('purchase_date')} />
          {editing && <SelectField label="Status" value={f.status} onChange={(e) => set('status', e.target.value)} options={['active', 'under_repair', 'inactive', 'scrapped'].map((s) => ({ value: s, label: s.replace('_', ' ').replace(/^\w/, (c) => c.toUpperCase()) }))} />}
          {fields.map((c) => <CustomInput key={c.field_key} field={c} value={custom[c.field_key] ?? ''} onChange={(v) => setCustom((p) => ({ ...p, [c.field_key]: v }))} error={err(`custom_fields.${c.field_key}`)} />)}
          <TextAreaField className="sm:col-span-2" label="Notes" value={f.notes} onChange={(e) => set('notes', e.target.value)} />
        </div>
      </Card>

      <Card>
        <CardHeader title="Warranty" description={editing ? 'Manage warranty periods on the equipment page.' : 'Optional. Expiry alerts start 30 days before the end date.'} />
        {!editing && (
          <div className="grid gap-4 p-5 sm:grid-cols-3">
            <TextField label="Warranty start" type="date" value={f.warranty_start} onChange={(e) => set('warranty_start', e.target.value)} />
            <TextField label="Warranty expiry" type="date" value={f.warranty_expiry} onChange={(e) => set('warranty_expiry', e.target.value)} error={err('warranty_expiry')} />
            <TextField label="Provider" placeholder="Manufacturer / dealer" value={f.warranty_provider} onChange={(e) => set('warranty_provider', e.target.value)} />
          </div>
        )}
      </Card>

      <div className="flex justify-end gap-2">
        <Button variant="outline" onClick={() => nav(-1)}>Cancel</Button>
        <Button loading={save.isPending} onClick={() => save.mutate()}>{editing ? 'Save changes' : 'Register equipment'}</Button>
      </div>
    </div>
  );
}

function CustomInput({ field, value, onChange, error }: { field: CustomField; value: string; onChange: (v: string) => void; error?: string }) {
  const lbl = field.unit ? `${field.label} (${field.unit})` : field.label;
  switch (field.field_type) {
    case 'select':
      return <SelectField label={lbl} required={field.is_required} placeholder="Select" value={value} onChange={(e) => onChange(e.target.value)} options={(field.options ?? []).map((o) => ({ value: o, label: o }))} error={error} />;
    case 'boolean':
      return <SelectField label={lbl} required={field.is_required} placeholder="—" value={value} onChange={(e) => onChange(e.target.value)} options={[{ value: '1', label: 'Yes' }, { value: '0', label: 'No' }]} error={error} />;
    case 'textarea':
      return <TextAreaField className="sm:col-span-2" label={lbl} required={field.is_required} value={value} onChange={(e) => onChange(e.target.value)} error={error} />;
    default:
      return <TextField label={lbl} required={field.is_required} type={field.field_type === 'number' ? 'number' : field.field_type === 'date' ? 'date' : 'text'} step="any" value={value} onChange={(e) => onChange(e.target.value)} error={error} />;
  }
}

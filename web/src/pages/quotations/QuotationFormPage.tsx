import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { ArrowLeft } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader, SelectField, Skeleton, TextAreaField, TextField } from '@/components/ui';
import { CustomerPicker, type CustomerOption } from '@/components/data/CustomerPicker';
import { LineItemsEditor, blankLine } from '@/components/commercial/LineItemsEditor';
import { INDIAN_STATES } from '@/data/indianStates';
import { useCompanyAuth } from '@/context/AuthContext';
import { toApiError } from '@/services/api';
import { fetchList, fetchOne, send } from '@/services/resources';
import { QUOTATION_TYPES, type LineItem, type QuotationDetail } from '@/types/commercial';
import type { ContractRow, CustomerDetail, EquipmentRow } from '@/types/core';

const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
const plus = (d: string, days: number) => { const x = new Date(`${d}T00:00:00`); x.setDate(x.getDate() + days); return new Date(x.getTime() - x.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };

export default function QuotationFormPage() {
  const { id } = useParams();
  const [sp] = useSearchParams();
  const editing = Boolean(id);
  const nav = useNavigate();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const [customer, setCustomer] = useState<CustomerOption | null>(null);
  const [f, setF] = useState({ type: sp.get('type') ?? 'new_amc', amc_contract_id: sp.get('amc_contract_id') ?? '', quotation_date: today(), valid_until: plus(today(), 30),
    pricing_mode: 'exclusive' as 'exclusive' | 'inclusive', discount: '', place_of_supply: '', terms: '', notes: '' });
  const [items, setItems] = useState<LineItem[]>([blankLine()]);
  const [errors, setErrors] = useState<Record<string, string[]>>({});

  const existing = useQuery({ queryKey: ['quotation', id], queryFn: () => fetchOne<QuotationDetail>(`/quotations/${id}`), enabled: editing });
  const presetId = sp.get('customer_id');
  const preset = useQuery({ queryKey: ['customer', presetId], queryFn: () => fetchOne<CustomerDetail>(`/customers/${presetId}`), enabled: !editing && Boolean(presetId) });
  const company = useQuery({ queryKey: ['company'], queryFn: () => fetchOne<{ settings: Record<string, string | number | null> }>('/company'), enabled: !editing && can('company.view') });
  const equipment = useQuery({ queryKey: ['equipment', { customer_id: customer?.id, per_page: 100 }], queryFn: () => fetchList<EquipmentRow>('/equipment', { customer_id: customer!.id, per_page: 100 }), enabled: Boolean(customer) && can('equipment.view') });
  const contracts = useQuery({ queryKey: ['amc-contracts', { customer_id: customer?.id }], queryFn: () => fetchList<ContractRow>('/amc-contracts', { customer_id: customer!.id, per_page: 50 }), enabled: Boolean(customer) && can('amc_contracts.view') });

  useEffect(() => {
    const p = preset.data;
    if (p) setCustomer({ id: p.id, name: p.name, customer_code: p.customer_code, company_name: p.company_name, mobile: p.mobile, state_code: p.state_code });
  }, [preset.data]);
  useEffect(() => {
    const s = company.data?.settings;
    if (!s) return;
    setF((p) => ({ ...p, terms: p.terms || String(s.invoice_terms ?? '') }));
    if (s.default_tax_rate != null) setItems((it) => it.map((x) => (x.rate === '' && !x.description ? { ...x, tax_rate: String(s.default_tax_rate) } : x)));
  }, [company.data]);
  useEffect(() => {
    const q = existing.data;
    if (!q) return;
    if (q.customer) setCustomer({ id: q.customer.id, name: q.customer.name, customer_code: q.customer.customer_code, company_name: null, mobile: q.customer.mobile, state_code: q.customer.state_code });
    const lineDisc = q.items.reduce((s, i) => s + Number(i.discount), 0);
    setF({ type: q.type, amc_contract_id: q.amc_contract_id ? String(q.amc_contract_id) : '', quotation_date: q.quotation_date, valid_until: q.valid_until, pricing_mode: q.pricing_mode,
      discount: Math.max(0, Number(q.discount) - lineDisc) ? String(Math.max(0, Number(q.discount) - lineDisc)) : '', place_of_supply: q.place_of_supply ?? '', terms: q.terms ?? '', notes: q.notes ?? '' });
    setItems(q.items.map((i) => ({ ...i, quantity: String(Number(i.quantity)), rate: String(Number(i.rate)), discount: Number(i.discount) ? String(Number(i.discount)) : '', tax_rate: String(Number(i.tax_rate)) })));
  }, [existing.data]);

  const set = (k: keyof typeof f, v: string) => setF((p) => ({ ...p, [k]: v }));
  const save = useMutation({
    mutationFn: () => {
      const body = {
        type: f.type, customer_id: customer?.id, amc_contract_id: f.amc_contract_id ? Number(f.amc_contract_id) : null, quotation_date: f.quotation_date, valid_until: f.valid_until,
        pricing_mode: f.pricing_mode, discount: f.discount || 0, place_of_supply: f.place_of_supply || null, terms: f.terms || null, notes: f.notes || null,
        items: items.filter((i) => i.description.trim()).map((i) => ({ equipment_id: i.equipment_id, description: i.description, hsn_sac: i.hsn_sac || null, quantity: i.quantity || 1,
          unit: i.unit || null, rate: i.rate || 0, discount: i.discount || 0, tax_rate: i.tax_rate || 0 })),
      };
      return editing ? send('put', `/quotations/${id}`, body) : send<{ id: number }>('post', '/quotations', body);
    },
    onSuccess: (r) => { toast.success(r.message); void qc.invalidateQueries({ queryKey: ['quotations'] }); void qc.invalidateQueries({ queryKey: ['quotation', id] }); nav(`/quotations/${editing ? id : (r.data as { id: number }).id}`); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });

  if (editing && !existing.data) return <Skeleton className="h-96" />;
  const amcType = f.type === 'new_amc' || f.type === 'amc_renewal';

  return (
    <div className="mx-auto max-w-5xl space-y-6">
      <div>
        <Link to={editing ? `/quotations/${id}` : '/quotations'} className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Back</Link>
        <h1 className="mt-2 text-2xl font-bold tracking-tight">{editing ? `Edit ${existing.data?.quotation_no}` : 'New quotation'}</h1>
      </div>
      {editing && existing.data?.status !== 'draft' && <Alert tone="warning">This quotation was already sent. Saving changes moves it back to draft — send it again afterwards.</Alert>}

      <Card>
        <CardHeader title="Customer & details" />
        <div className="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
          <div className="sm:col-span-2"><CustomerPicker required value={customer} onChange={(c) => { setCustomer(c); set('amc_contract_id', ''); }} error={errors.customer_id?.[0]} /></div>
          <SelectField label="Type" value={f.type} onChange={(e) => set('type', e.target.value)} options={QUOTATION_TYPES} />
          <SelectField label="Related contract" placeholder="None" value={f.amc_contract_id} disabled={!customer} onChange={(e) => set('amc_contract_id', e.target.value)}
            options={(contracts.data?.items ?? []).map((c) => ({ value: String(c.id), label: `${c.contract_no} (${c.status.replace('_', ' ')})` }))} error={errors.amc_contract_id?.[0]} />
          <TextField label="Quotation date" type="date" value={f.quotation_date} onChange={(e) => set('quotation_date', e.target.value)} />
          <TextField label="Valid until" type="date" value={f.valid_until} onChange={(e) => set('valid_until', e.target.value)} error={errors.valid_until?.[0]} />
          <SelectField label="Prices" value={f.pricing_mode} onChange={(e) => set('pricing_mode', e.target.value)} options={[{ value: 'exclusive', label: 'Plus GST' }, { value: 'inclusive', label: 'Including GST' }]} />
          <SelectField label="Place of supply" placeholder="Customer's state" value={f.place_of_supply} onChange={(e) => set('place_of_supply', e.target.value)} options={INDIAN_STATES.map((s) => ({ value: s.code, label: `${s.code} — ${s.name}` }))} />
        </div>
      </Card>

      <Card>
        <CardHeader title="Lines" description={amcType ? 'Link lines to equipment so the contract knows what it covers when the quotation is accepted.' : undefined} />
        <div className="p-5">
          <LineItemsEditor items={items} onChange={setItems} mode={f.pricing_mode} discount={f.discount} customerId={customer?.id ?? null} placeOfSupply={f.place_of_supply}
            equipment={equipment.data?.items} error={errors.items?.[0]} errors={errors} />
          <div className="mt-2 flex justify-end"><TextField className="w-48" label="Overall discount ₹" type="number" min={0} value={f.discount} onChange={(e) => set('discount', e.target.value)} error={errors.discount?.[0]} /></div>
        </div>
      </Card>

      <Card>
        <CardHeader title="Terms & notes" />
        <div className="grid gap-4 p-5 sm:grid-cols-2">
          <TextAreaField label="Terms & conditions (printed)" rows={5} value={f.terms} onChange={(e) => set('terms', e.target.value)} />
          <TextAreaField label="Notes (printed)" rows={5} value={f.notes} onChange={(e) => set('notes', e.target.value)} />
        </div>
      </Card>

      <div className="flex justify-end gap-2">
        <Button variant="outline" onClick={() => nav(-1)}>Cancel</Button>
        <Button loading={save.isPending} onClick={() => save.mutate()}>Save quotation</Button>
      </div>
    </div>
  );
}

import { useEffect, useMemo, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { AlertTriangle, ArrowLeft } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader, SelectField, Skeleton, TextAreaField, TextField } from '@/components/ui';
import { CustomerPicker, type CustomerOption } from '@/components/data/CustomerPicker';
import { useCompanyAuth } from '@/context/AuthContext';
import { toApiError } from '@/services/api';
import { fetchList, fetchOne, send } from '@/services/resources';
import { FREQUENCIES, type AmcType, type ContractDetail, type CustomerDetail, type EquipmentRow, type Overlap } from '@/types/core';
import { date, money } from '@/utils/format';

const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
/** One year minus a day: 01-04-2026 → 31-03-2027. */
const yearEnd = (start: string) => {
  const d = new Date(`${start}T00:00:00`);
  if (Number.isNaN(d.getTime())) return '';
  d.setFullYear(d.getFullYear() + 1);
  d.setDate(d.getDate() - 1);
  return iso(d);
};

const blank = {
  amc_type_id: '', start_date: iso(new Date()), end_date: yearEnd(iso(new Date())), contract_value: '', discount: '0', gst_treatment: 'exclusive', tax_rate: '18',
  service_frequency: 'quarterly', preventive_visits: '4', breakdown_visits: '', response_time_hours: '24', parts_coverage: 'excluded',
  coverage_terms: '', exclusions: '', payment_terms: '', service_manager_id: '', notes: '',
};
const EDITABLE_WHEN_ACTIVE = ['service_manager_id', 'notes', 'payment_terms', 'coverage_terms', 'exclusions', 'response_time_hours'] as const;

export default function AmcContractFormPage() {
  const { id } = useParams();
  const [sp] = useSearchParams();
  const editing = Boolean(id);
  const nav = useNavigate();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const [customer, setCustomer] = useState<CustomerOption | null>(null);
  const [f, setF] = useState(blank);
  const [selected, setSelected] = useState<Record<number, string>>({}); // equipment id → coverage notes
  const [allowOverlap, setAllowOverlap] = useState(false);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [pricing, setPricing] = useState<{ taxable_amount: string; tax_amount: string; total_amount: string } | null>(null);
  const [overlaps, setOverlaps] = useState<Overlap[]>([]);

  const existing = useQuery({ queryKey: ['amc-contract', id], queryFn: () => fetchOne<ContractDetail>(`/amc-contracts/${id}`), enabled: editing });
  const presetId = sp.get('customer_id');
  const preset = useQuery({ queryKey: ['customer', presetId], queryFn: () => fetchOne<CustomerDetail>(`/customers/${presetId}`), enabled: !editing && Boolean(presetId) });
  const types = useQuery({ queryKey: ['amc-types'], queryFn: () => fetchOne<AmcType[]>('/amc-types') });
  const managers = useQuery({ queryKey: ['employee-options'], queryFn: () => fetchOne<{ user_id: number; name: string; roles: string[] }[]>('/employees/options') });
  const company = useQuery({ queryKey: ['company'], queryFn: () => fetchOne<{ settings: Record<string, string | number | null> }>('/company'), enabled: !editing && can('company.view') });
  const equipment = useQuery({
    queryKey: ['equipment', { customer_id: customer?.id, per_page: 100 }],
    queryFn: () => fetchList<EquipmentRow>('/equipment', { customer_id: customer!.id, per_page: 100, sort: 'id' }),
    enabled: Boolean(customer),
  });

  const locked = editing && existing.data?.status !== 'draft';

  useEffect(() => {
    const rate = company.data?.settings.default_tax_rate;
    if (rate != null && rate !== '') setF((p) => ({ ...p, tax_rate: String(rate) }));
  }, [company.data]);
  useEffect(() => {
    const p = preset.data;
    if (!p) return;
    setCustomer({ id: p.id, name: p.name, customer_code: p.customer_code, company_name: p.company_name, mobile: p.mobile, state_code: p.state_code });
    const eq = Number(sp.get('equipment_id'));
    if (eq) setSelected({ [eq]: '' });
  }, [preset.data, sp]);
  useEffect(() => {
    const c = existing.data;
    if (!c) return;
    setCustomer({ id: c.customer.id, name: c.customer.name, customer_code: c.customer.customer_code, company_name: null, mobile: c.customer.mobile ?? '', state_code: c.customer.state_code ?? null });
    setF({ amc_type_id: String(c.amc_type_id), start_date: c.start_date, end_date: c.end_date, contract_value: c.contract_value, discount: c.discount, gst_treatment: c.gst_treatment,
      tax_rate: String(Number(c.tax_rate)), service_frequency: c.service_frequency, preventive_visits: String(c.preventive_visits), breakdown_visits: c.breakdown_visits == null ? '' : String(c.breakdown_visits),
      response_time_hours: c.response_time_hours == null ? '' : String(c.response_time_hours), parts_coverage: c.parts_coverage, coverage_terms: c.coverage_terms ?? '',
      exclusions: c.exclusions ?? '', payment_terms: c.payment_terms ?? '', service_manager_id: c.service_manager_id ? String(c.service_manager_id) : '', notes: c.notes ?? '' });
    setSelected(Object.fromEntries(c.equipment.map((e) => [e.equipment_id, e.coverage_notes ?? ''])));
  }, [existing.data]);

  // Live price preview (server does the GST maths in paise).
  useEffect(() => {
    if (f.contract_value === '' || Number.isNaN(Number(f.contract_value))) { setPricing(null); return; }
    const t = setTimeout(async () => {
      try {
        const r = await send<{ taxable_amount: string; tax_amount: string; total_amount: string }>('post', '/amc-contracts/pricing', {
          contract_value: f.contract_value, discount: f.discount || 0, gst_treatment: f.gst_treatment, tax_rate: f.tax_rate || 0 });
        setPricing(r.data);
        setErrors((e) => ({ ...e, discount: [] }));
      } catch (e) {
        setPricing(null);
        const a = toApiError(e);
        if (a.errors.discount) setErrors((x) => ({ ...x, discount: a.errors.discount }));
      }
    }, 350);
    return () => clearTimeout(t);
  }, [f.contract_value, f.discount, f.gst_treatment, f.tax_rate]);

  // Overlap check whenever equipment or dates change.
  const ids = useMemo(() => Object.keys(selected).map(Number), [selected]);
  useEffect(() => {
    if (locked || !ids.length || !f.start_date || !f.end_date) { setOverlaps([]); return; }
    const t = setTimeout(async () => {
      try {
        setOverlaps((await send<Overlap[]>('post', '/amc-contracts/overlaps', { equipment_ids: ids, start_date: f.start_date, end_date: f.end_date, ignore_id: id ? Number(id) : null })).data);
      } catch { setOverlaps([]); }
    }, 400);
    return () => clearTimeout(t);
  }, [ids, f.start_date, f.end_date, id, locked]);

  const set = (k: keyof typeof blank, v: string) => setF((p) => ({ ...p, [k]: v }));
  const err = (k: string) => errors[k]?.[0];

  const save = useMutation({
    mutationFn: () => {
      const num = (v: string) => (v === '' ? null : Number(v));
      if (locked) {
        const body: Record<string, unknown> = {};
        EDITABLE_WHEN_ACTIVE.forEach((k) => { body[k] = k === 'service_manager_id' || k === 'response_time_hours' ? num(f[k]) : f[k] || null; });
        return send('put', `/amc-contracts/${id}`, body);
      }
      const body = {
        customer_id: customer?.id, amc_type_id: num(f.amc_type_id), start_date: f.start_date, end_date: f.end_date,
        contract_value: f.contract_value, discount: f.discount || 0, gst_treatment: f.gst_treatment, tax_rate: f.tax_rate,
        service_frequency: f.service_frequency, preventive_visits: num(f.preventive_visits), breakdown_visits: num(f.breakdown_visits),
        response_time_hours: num(f.response_time_hours), parts_coverage: f.parts_coverage, coverage_terms: f.coverage_terms || null,
        exclusions: f.exclusions || null, payment_terms: f.payment_terms || null, service_manager_id: num(f.service_manager_id), notes: f.notes || null,
        equipment: ids.map((eid) => ({ equipment_id: eid, coverage_notes: selected[eid]?.trim() || null })),
        allow_overlap: allowOverlap,
      };
      return editing ? send('put', `/amc-contracts/${id}`, body) : send<{ id: number }>('post', '/amc-contracts', body);
    },
    onSuccess: (r) => {
      toast.success(r.message);
      void qc.invalidateQueries({ queryKey: ['amc-contracts'] });
      void qc.invalidateQueries({ queryKey: ['amc-contract', id] });
      nav(`/amc-contracts/${editing ? id : (r.data as { id: number }).id}`);
    },
    onError: (e) => {
      const a = toApiError(e);
      setErrors(a.errors);
      if (a.errors.overlaps) setOverlaps(a.errors.overlaps as unknown as Overlap[]);
      toast.error(a.message);
    },
  });

  if (editing && !existing.data) return <Skeleton className="h-96" />;
  const typeOptions = (types.data ?? []).filter((t) => t.is_active || String(t.id) === f.amc_type_id).map((t) => ({ value: String(t.id), label: t.name }));

  return (
    <div className="mx-auto max-w-5xl space-y-6">
      <div>
        <Link to={editing ? `/amc-contracts/${id}` : '/amc-contracts'} className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Back</Link>
        <h1 className="mt-2 text-2xl font-bold tracking-tight">{editing ? `Edit ${existing.data?.contract_no}` : 'New AMC contract'}</h1>
        {!editing && <p className="mt-1 text-sm text-ink-muted">Saved as a draft. You can activate it from the contract page.</p>}
      </div>
      {locked && <Alert tone="info">This contract is {existing.data?.status.replace('_', ' ')}. Only the service manager, terms, response time and notes can be changed. To change price, dates or equipment, cancel it or create a new contract.</Alert>}
      {errors.active_amcs && <Alert tone="danger">{errors.active_amcs[0]}</Alert>}

      <fieldset disabled={locked} className="space-y-6">
        <Card>
          <CardHeader title="Customer & period" />
          <div className="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
            <div className="sm:col-span-2"><CustomerPicker required disabled={locked} value={customer} onChange={(c) => { setCustomer(c); setSelected({}); }} error={err('customer_id')} /></div>
            <SelectField className="sm:col-span-2" label="AMC type" required placeholder="Select" value={f.amc_type_id} onChange={(e) => {
              const t = types.data?.find((x) => String(x.id) === e.target.value);
              setF((p) => ({ ...p, amc_type_id: e.target.value, parts_coverage: t ? (t.parts_included ? 'included' : 'excluded') : p.parts_coverage }));
            }} options={typeOptions} error={err('amc_type_id')} />
            <TextField label="Start date" type="date" required value={f.start_date} onChange={(e) => setF((p) => ({ ...p, start_date: e.target.value, end_date: yearEnd(e.target.value) || p.end_date }))} error={err('start_date')} />
            <TextField label="End date" type="date" required value={f.end_date} onChange={(e) => set('end_date', e.target.value)} error={err('end_date')} />
            <SelectField label="Service frequency" value={f.service_frequency} onChange={(e) => set('service_frequency', e.target.value)} options={FREQUENCIES} />
            <TextField label="Preventive visits" type="number" min={0} required value={f.preventive_visits} onChange={(e) => set('preventive_visits', e.target.value)} error={err('preventive_visits')} />
          </div>
        </Card>

        <Card>
          <CardHeader title="Covered equipment" description={customer ? `${ids.length} selected` : 'Pick a customer to list their equipment.'}
            actions={customer && (equipment.data?.items.length ?? 0) > 0 && !locked && (
              <Button size="sm" variant="outline" onClick={() => setSelected(ids.length === equipment.data!.items.length ? {} : Object.fromEntries(equipment.data!.items.map((e) => [e.id, selected[e.id] ?? ''])))}>
                {ids.length === equipment.data?.items.length ? 'Clear all' : 'Select all'}
              </Button>
            )} />
          <div className="p-5">
            {err('equipment') && <p className="field-error mb-3">{err('equipment')}</p>}
            {customer && equipment.data?.items.length === 0 && (
              <p className="text-sm text-ink-muted">This customer has no equipment yet. <Link className="font-semibold text-secondary underline" to={`/equipment/new?customer_id=${customer.id}`}>Register equipment</Link> first.</p>
            )}
            <div className="space-y-2">
              {equipment.data?.items.map((e) => {
                const on = e.id in selected;
                const ov = overlaps.find((o) => o.equipment_id === e.id);
                return (
                  <div key={e.id} className={`rounded-lg border p-3 ${ov ? 'border-warning bg-warning-soft/40' : on ? 'border-secondary/50 bg-secondary-soft/30' : 'border-border'}`}>
                    <label className="flex cursor-pointer items-start gap-3 text-sm">
                      <input type="checkbox" className="mt-0.5 h-4 w-4 accent-secondary" checked={on}
                        onChange={() => setSelected((p) => { const n = { ...p }; if (on) delete n[e.id]; else n[e.id] = ''; return n; })} />
                      <span className="flex-1">
                        <b>{e.name}</b> <span className="text-ink-muted">· {e.asset_code}{e.serial_no ? ` · S/N ${e.serial_no}` : ''}{e.category ? ` · ${e.category.name}` : ''}{e.location_name ? ` · ${e.location_name}` : ''}</span>
                        {ov && <span className="mt-1 flex items-center gap-1 text-xs font-semibold text-warning"><AlertTriangle className="h-3.5 w-3.5" /> Already covered by {ov.contract_no} ({date(ov.start_date)} – {date(ov.end_date)})</span>}
                      </span>
                    </label>
                    {on && (ov || selected[e.id]) && (
                      <input className="field-input mt-2 py-1.5 text-sm" placeholder={ov ? 'Required: how is this coverage different? (e.g. parts only)' : 'Coverage notes (optional)'}
                        value={selected[e.id]} onChange={(ev) => setSelected((p) => ({ ...p, [e.id]: ev.target.value }))} />
                    )}
                    {on && !ov && !selected[e.id] && !locked && (
                      <button type="button" className="mt-1 pl-7 text-xs text-secondary hover:underline" onClick={() => setSelected((p) => ({ ...p, [e.id]: ' ' }))}>+ coverage note</button>
                    )}
                  </div>
                );
              })}
            </div>
            {overlaps.length > 0 && overlaps.some((o) => o.equipment_id in selected) && (
              <div className="mt-4">
                <Alert tone="warning" title="Overlapping coverage">
                  Some equipment is already under another active contract for these dates. Remove it, change the dates, or allow the overlap with a coverage note for each.
                  {can('amc_contracts.approve') ? (
                    <label className="mt-2 flex items-center gap-2 font-semibold"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={allowOverlap} onChange={(e) => setAllowOverlap(e.target.checked)} /> Allow overlapping coverage</label>
                  ) : <p className="mt-1 font-semibold">Only users with the “approve contracts” permission can allow overlaps.</p>}
                </Alert>
              </div>
            )}
          </div>
        </Card>

        <Card>
          <CardHeader title="Price" />
          <div className="grid gap-4 p-5 lg:grid-cols-[1fr_18rem]">
            <div className="grid gap-4 sm:grid-cols-2">
              <TextField label="Contract value (₹)" type="number" min={0} step="0.01" required value={f.contract_value} onChange={(e) => set('contract_value', e.target.value)} error={err('contract_value')} />
              <TextField label="Discount (₹)" type="number" min={0} step="0.01" value={f.discount} onChange={(e) => set('discount', e.target.value)} error={err('discount')} />
              <SelectField label="GST" value={f.gst_treatment} onChange={(e) => set('gst_treatment', e.target.value)} options={[
                { value: 'exclusive', label: 'Price + GST (exclusive)' }, { value: 'inclusive', label: 'Price includes GST' }, { value: 'exempt', label: 'No GST / exempt' }]} />
              <TextField label="GST rate (%)" type="number" min={0} max={28} step="0.01" disabled={f.gst_treatment === 'exempt'} value={f.tax_rate} onChange={(e) => set('tax_rate', e.target.value)} error={err('tax_rate')} />
              <TextField label="Payment terms" className="sm:col-span-2" placeholder="e.g. 50% advance, balance in 30 days" value={f.payment_terms} onChange={(e) => set('payment_terms', e.target.value)} />
            </div>
            <div className="rounded-card border border-border bg-background p-4 text-sm">
              <p className="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-muted">Summary</p>
              <dl className="space-y-1.5">
                <div className="flex justify-between"><dt>Taxable value</dt><dd>{pricing ? money(pricing.taxable_amount) : '—'}</dd></div>
                <div className="flex justify-between"><dt>GST {f.gst_treatment !== 'exempt' && `@ ${f.tax_rate || 0}%`}</dt><dd>{pricing ? money(pricing.tax_amount) : '—'}</dd></div>
                <div className="flex justify-between border-t border-border pt-2 text-base font-bold"><dt>Total</dt><dd>{pricing ? money(pricing.total_amount) : '—'}</dd></div>
              </dl>
              <p className="mt-3 text-xs text-ink-subtle">CGST/SGST or IGST is split on the invoice based on the customer’s state.</p>
            </div>
          </div>
        </Card>
      </fieldset>

      <Card>
        <CardHeader title="Service terms" />
        <div className="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
          <SelectField label="Service manager" placeholder="Not assigned" value={f.service_manager_id} onChange={(e) => set('service_manager_id', e.target.value)}
            options={(managers.data ?? []).map((m) => ({ value: String(m.user_id), label: m.name }))} error={err('service_manager_id')} />
          <TextField label="Response time (hours)" type="number" min={1} value={f.response_time_hours} onChange={(e) => set('response_time_hours', e.target.value)} error={err('response_time_hours')} />
          <TextField label="Breakdown visits (blank = unlimited)" type="number" min={0} disabled={locked} value={f.breakdown_visits} onChange={(e) => set('breakdown_visits', e.target.value)} />
          <SelectField label="Spare parts" disabled={locked} value={f.parts_coverage} onChange={(e) => set('parts_coverage', e.target.value)} options={[{ value: 'included', label: 'Included' }, { value: 'excluded', label: 'Excluded' }, { value: 'partial', label: 'Partially included' }]} />
          <TextAreaField className="sm:col-span-2" label="Coverage terms" rows={4} value={f.coverage_terms} onChange={(e) => set('coverage_terms', e.target.value)} />
          <TextAreaField className="sm:col-span-2" label="Exclusions" rows={4} value={f.exclusions} onChange={(e) => set('exclusions', e.target.value)} />
          <TextAreaField className="sm:col-span-4" label="Internal notes" value={f.notes} onChange={(e) => set('notes', e.target.value)} />
        </div>
      </Card>

      <div className="flex justify-end gap-2">
        <Button variant="outline" onClick={() => nav(-1)}>Cancel</Button>
        <Button loading={save.isPending} onClick={() => save.mutate()}>{editing ? 'Save changes' : 'Save draft'}</Button>
      </div>
    </div>
  );
}

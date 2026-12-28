import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { ArrowLeft } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader, SelectField, TextAreaField, TextField } from '@/components/ui';
import { CustomerPicker, type CustomerOption } from '@/components/data/CustomerPicker';
import { LineItemsEditor, blankLine } from '@/components/commercial/LineItemsEditor';
import { INDIAN_STATES } from '@/data/indianStates';
import { useCompanyAuth } from '@/context/AuthContext';
import { toApiError } from '@/services/api';
import { fetchList, fetchOne, send } from '@/services/resources';
import type { LineItem } from '@/types/commercial';
import type { ContractRow, CustomerDetail, EquipmentRow } from '@/types/core';

const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);

/** One-off tax invoice (repairs, parts, extra visits). Contract invoices are raised from the contract page. */
export default function InvoiceFormPage() {
  const nav = useNavigate();
  const [sp] = useSearchParams();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const [customer, setCustomer] = useState<CustomerOption | null>(null);
  const [f, setF] = useState({ amc_contract_id: '', invoice_date: today(), due_date: '', pricing_mode: 'exclusive' as 'exclusive' | 'inclusive', discount: '', place_of_supply: '', notes: '' });
  const [items, setItems] = useState<LineItem[]>([blankLine()]);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const preset = sp.get('customer_id');
  const presetQ = useQuery({ queryKey: ['customer', preset], queryFn: () => fetchOne<CustomerDetail>(`/customers/${preset}`), enabled: Boolean(preset) });
  useEffect(() => {
    const p = presetQ.data;
    if (p) setCustomer({ id: p.id, name: p.name, customer_code: p.customer_code, company_name: p.company_name, mobile: p.mobile, state_code: p.state_code });
  }, [presetQ.data]);
  const equipment = useQuery({ queryKey: ['equipment', { customer_id: customer?.id, per_page: 100 }], queryFn: () => fetchList<EquipmentRow>('/equipment', { customer_id: customer!.id, per_page: 100 }), enabled: Boolean(customer) && can('equipment.view') });
  const contracts = useQuery({ queryKey: ['amc-contracts', { customer_id: customer?.id }], queryFn: () => fetchList<ContractRow>('/amc-contracts', { customer_id: customer!.id, per_page: 50 }), enabled: Boolean(customer) && can('amc_contracts.view') });
  const set = (k: keyof typeof f, v: string) => setF((p) => ({ ...p, [k]: v }));

  const save = useMutation({
    mutationFn: () => send<{ id: number }>('post', '/invoices', {
      customer_id: customer?.id, amc_contract_id: f.amc_contract_id ? Number(f.amc_contract_id) : null, invoice_date: f.invoice_date, due_date: f.due_date || null,
      pricing_mode: f.pricing_mode, discount: f.discount || 0, place_of_supply: f.place_of_supply || null, notes: f.notes || null,
      items: items.filter((i) => i.description.trim()).map((i) => ({ equipment_id: i.equipment_id, description: i.description, hsn_sac: i.hsn_sac || null, quantity: i.quantity || 1,
        unit: i.unit || null, rate: i.rate || 0, discount: i.discount || 0, tax_rate: i.tax_rate || 0 })),
    }),
    onSuccess: (r) => { toast.success(r.message); void qc.invalidateQueries({ queryKey: ['invoices'] }); nav(`/invoices/${r.data.id}`); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });

  return (
    <div className="mx-auto max-w-5xl space-y-6">
      <div>
        <Link to="/invoices" className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Invoices</Link>
        <h1 className="mt-2 text-2xl font-bold tracking-tight">New invoice</h1>
      </div>
      <Alert tone="info">The invoice number is assigned when you save, and the invoice is issued straight away. To bill an AMC, open the contract and use “Raise invoice”.</Alert>
      <Card>
        <CardHeader title="Customer & dates" />
        <div className="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
          <div className="sm:col-span-2"><CustomerPicker required value={customer} onChange={setCustomer} error={errors.customer_id?.[0]} /></div>
          <SelectField label="Related contract" placeholder="None" value={f.amc_contract_id} disabled={!customer} onChange={(e) => set('amc_contract_id', e.target.value)}
            options={(contracts.data?.items ?? []).map((c) => ({ value: String(c.id), label: c.contract_no }))} />
          <SelectField label="Place of supply" placeholder="Customer's state" value={f.place_of_supply} onChange={(e) => set('place_of_supply', e.target.value)} options={INDIAN_STATES.map((s) => ({ value: s.code, label: `${s.code} — ${s.name}` }))} />
          <TextField label="Invoice date" type="date" value={f.invoice_date} onChange={(e) => set('invoice_date', e.target.value)} />
          <TextField label="Due date" type="date" hint="Default: 15 days" value={f.due_date} onChange={(e) => set('due_date', e.target.value)} error={errors.due_date?.[0]} />
          <SelectField label="Prices" value={f.pricing_mode} onChange={(e) => set('pricing_mode', e.target.value)} options={[{ value: 'exclusive', label: 'Plus GST' }, { value: 'inclusive', label: 'Including GST' }]} />
        </div>
      </Card>
      <Card>
        <CardHeader title="Lines" />
        <div className="p-5">
          <LineItemsEditor items={items} onChange={setItems} mode={f.pricing_mode} discount={f.discount} customerId={customer?.id ?? null} placeOfSupply={f.place_of_supply}
            equipment={equipment.data?.items} error={errors.items?.[0]} errors={errors} />
          <div className="mt-2 flex justify-end"><TextField className="w-48" label="Overall discount ₹" type="number" min={0} value={f.discount} onChange={(e) => set('discount', e.target.value)} /></div>
          <TextAreaField className="mt-4" label="Notes (printed)" value={f.notes} onChange={(e) => set('notes', e.target.value)} />
        </div>
      </Card>
      <div className="flex justify-end gap-2">
        <Button variant="outline" onClick={() => nav(-1)}>Cancel</Button>
        <Button loading={save.isPending} onClick={() => save.mutate()}>Issue invoice</Button>
      </div>
    </div>
  );
}

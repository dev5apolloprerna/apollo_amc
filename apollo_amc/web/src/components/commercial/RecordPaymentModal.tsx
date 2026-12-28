import { useState } from 'react';
import { useMutation, useQuery } from '@tanstack/react-query';
import { toast } from 'sonner';
import { Button, Modal, SelectField, TextField } from '@/components/ui';
import { CustomerPicker, type CustomerOption } from '@/components/data/CustomerPicker';
import { toApiError } from '@/services/api';
import { fetchList, send } from '@/services/resources';
import { PAYMENT_MODES, type InvoiceRow } from '@/types/commercial';
import { money } from '@/utils/format';

const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);

/** Record money received — against an invoice (balance pre-filled) or on account. */
export function RecordPaymentModal({ invoice, onClose, onDone }: {
  invoice?: { id: number; invoice_no: string; balance: string; customer: CustomerOption } | null;
  onClose: () => void;
  onDone: () => void;
}) {
  const [customer, setCustomer] = useState<CustomerOption | null>(invoice?.customer ?? null);
  const [f, setF] = useState({ customer_invoice_id: invoice ? String(invoice.id) : '', amount: invoice ? String(Number(invoice.balance)) : '', payment_date: today(), mode: 'upi',
    transaction_reference: '', cheque_no: '', cheque_date: '', bank_name: '', notes: '' });
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const open = useQuery({ queryKey: ['invoices', 'unpaid', customer?.id], queryFn: () => fetchList<InvoiceRow>('/invoices', { customer_id: customer!.id, status: 'unpaid', per_page: 50 }), enabled: Boolean(customer) && !invoice });
  const set = (k: keyof typeof f, v: string) => setF((p) => ({ ...p, [k]: v }));
  const m = useMutation({
    mutationFn: () => send('post', '/payments', {
      customer_id: customer?.id, customer_invoice_id: f.customer_invoice_id ? Number(f.customer_invoice_id) : null, amount: f.amount, payment_date: f.payment_date, mode: f.mode,
      transaction_reference: f.transaction_reference || null, cheque_no: f.cheque_no || null, cheque_date: f.cheque_date || null, bank_name: f.bank_name || null, notes: f.notes || null,
    }),
    onSuccess: (r) => { toast.success(r.message); onDone(); onClose(); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  return (
    <Modal open onClose={onClose} title={invoice ? `Record payment for ${invoice.invoice_no}` : 'Record payment'} description={invoice ? `Balance due ${money(invoice.balance)}` : undefined}
      footer={<><Button variant="outline" onClick={onClose}>Cancel</Button><Button loading={m.isPending} onClick={() => m.mutate()}>Save payment</Button></>}>
      <div className="grid gap-4 sm:grid-cols-2">
        {!invoice && <div className="sm:col-span-2"><CustomerPicker required value={customer} onChange={(c) => { setCustomer(c); set('customer_invoice_id', ''); }} error={errors.customer_id?.[0]} /></div>}
        {!invoice && customer && (
          <SelectField className="sm:col-span-2" label="Against invoice" placeholder="On account (no invoice)" value={f.customer_invoice_id}
            onChange={(e) => { const inv = open.data?.items.find((i) => String(i.id) === e.target.value); setF((p) => ({ ...p, customer_invoice_id: e.target.value, amount: inv ? String(Number(inv.balance)) : p.amount })); }}
            options={(open.data?.items ?? []).map((i) => ({ value: String(i.id), label: `${i.invoice_no} — balance ${money(i.balance)}` }))} error={errors.customer_invoice_id?.[0]} />
        )}
        <TextField label="Amount ₹" required type="number" min={0} step="0.01" value={f.amount} onChange={(e) => set('amount', e.target.value)} error={errors.amount?.[0]} />
        <TextField label="Date received" type="date" max={today()} value={f.payment_date} onChange={(e) => set('payment_date', e.target.value)} error={errors.payment_date?.[0]} />
        <SelectField label="Mode" value={f.mode} onChange={(e) => set('mode', e.target.value)} options={PAYMENT_MODES} />
        {f.mode === 'cheque' ? <>
          <TextField label="Cheque no." required value={f.cheque_no} onChange={(e) => set('cheque_no', e.target.value)} error={errors.cheque_no?.[0]} />
          <TextField label="Cheque date" type="date" value={f.cheque_date} onChange={(e) => set('cheque_date', e.target.value)} />
          <TextField label="Bank" value={f.bank_name} onChange={(e) => set('bank_name', e.target.value)} />
        </> : f.mode !== 'cash' && <TextField label="Transaction / UTR no." value={f.transaction_reference} onChange={(e) => set('transaction_reference', e.target.value)} />}
        <TextField className="sm:col-span-2" label="Notes" value={f.notes} onChange={(e) => set('notes', e.target.value)} />
      </div>
    </Modal>
  );
}

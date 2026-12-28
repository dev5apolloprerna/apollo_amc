import { useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { Download, IndianRupee, Wallet } from 'lucide-react';
import { toast } from 'sonner';
import { Button, Card } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { RecordPaymentModal } from '@/components/commercial/RecordPaymentModal';
import { useCompanyAuth } from '@/context/AuthContext';
import { useListParams } from '@/hooks/useListParams';
import { useCanWrite } from '@/hooks/useWritable';
import { companyApi, toApiError } from '@/services/api';
import { send } from '@/services/resources';
import type { ApiSuccess, Pagination as PageMeta } from '@/types/api';
import { PAYMENT_MODES, type PaymentRow } from '@/types/commercial';
import { downloadFile } from '@/utils/download';
import { date, label, money } from '@/utils/format';

export default function PaymentsPage() {
  const qc = useQueryClient();
  const lp = useListParams();
  const canCreate = useCanWrite('customer_payments.create');
  const [pay, setPay] = useState(false);
  const list = useQuery({
    queryKey: ['payments', lp.params, lp.page],
    queryFn: async () => {
      const clean = Object.fromEntries(Object.entries({ ...lp.params, page: lp.page }).filter(([, v]) => v != null && String(v) !== ''));
      const r = await companyApi.get<ApiSuccess<PaymentRow[]>>('/payments', { params: clean });
      const meta = r.data.meta as unknown as { pagination: PageMeta; total_received: number };
      return { items: r.data.data, pagination: meta.pagination, total: meta.total_received };
    },
    placeholderData: keepPreviousData,
  });
  const refresh = () => { void qc.invalidateQueries({ queryKey: ['payments'] }); void qc.invalidateQueries({ queryKey: ['invoices'] }); };
  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Payments received</h1>
          <p className="mt-1 text-sm text-ink-muted">Every rupee received, with receipts. Bounced cheques and refunds are reversed automatically.</p>
        </div>
        {canCreate && <Button onClick={() => setPay(true)}><IndianRupee className="h-4 w-4" /> Record payment</Button>}
      </div>
      <Card>
        <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Receipt, UTR, cheque no. or customer…"
          filters={<>
            <FilterSelect label="Mode" value={lp.get('mode')} onChange={(v) => lp.set('mode', v)} options={PAYMENT_MODES} />
            <FilterSelect label="Status" value={lp.get('status')} onChange={(v) => lp.set('status', v)} options={['received', 'bounced', 'refunded', 'cancelled'].map((s) => ({ value: s, label: label(s) }))} />
            <input type="date" aria-label="From" className="field-input w-auto py-2" value={lp.get('from')} onChange={(e) => lp.set('from', e.target.value)} />
            <input type="date" aria-label="To" className="field-input w-auto py-2" value={lp.get('to')} onChange={(e) => lp.set('to', e.target.value)} />
          </>}
          actions={list.data && <p className="text-sm">Received: <b>{money(list.data.total)}</b></p>} />
        <DataTable rows={list.data?.items} loading={list.isLoading} rowKey={(p) => p.id} emptyIcon={Wallet} emptyTitle="No payments found"
          columns={[
            { key: 'no', header: 'Receipt', render: (p) => <><p className="font-semibold">{p.receipt_no}</p><p className="text-xs text-ink-muted">{date(p.payment_date)}</p></> },
            { key: 'c', header: 'Customer', render: (p) => p.customer_name },
            { key: 'm', header: 'Mode', render: (p) => <>{label(p.mode)}<p className="text-xs text-ink-muted">{p.transaction_reference ?? p.cheque_no ?? ''}</p></> },
            { key: 'for', header: 'For', render: (p) => p.customer_invoice_id ? <Link className="text-secondary hover:underline" to={`/invoices/${p.customer_invoice_id}`}>{p.invoice_no}</Link> : p.contract_no ?? 'On account' },
            { key: 'a', header: 'Amount', align: 'right', render: (p) => <span className="font-semibold">{money(p.amount)}</span> },
            { key: 's', header: 'Status', render: (p) => <StatusBadge status={p.status} /> },
            { key: 'x', header: '', align: 'right', render: (p) => <PaymentActions p={p} onDone={refresh} /> },
          ]} />
        {list.data && list.data.pagination.total > 0 && <Pagination meta={list.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
      </Card>
      {pay && <RecordPaymentModal onClose={() => setPay(false)} onDone={refresh} />}
    </div>
  );
}

/** Receipt download + reverse (bounced / refunded / cancelled). */
export function PaymentActions({ p, onDone }: { p: PaymentRow; onDone: () => void }) {
  const { can } = useCompanyAuth();
  const canEdit = useCanWrite('customer_payments.edit');
  const m = useMutation({
    mutationFn: (status: string) => send('post', `/payments/${p.id}/status`, { status, note: window.prompt('Note (optional)') || null }),
    onSuccess: (r) => { toast.success(r.message); onDone(); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  return (
    <div className="flex justify-end gap-1">
      {can('customer_payments.print') && <Button size="sm" variant="ghost" aria-label="Receipt PDF" title="Receipt" onClick={() => downloadFile(companyApi, `/payments/${p.id}/receipt`, `${p.receipt_no.replace(/\//g, '-')}.pdf`)}><Download className="h-4 w-4" /></Button>}
      {canEdit && p.status === 'received' && (
        <select aria-label="Reverse payment" className="field-input w-auto py-1 text-xs" value="" onChange={(e) => e.target.value && window.confirm(`Mark ${p.receipt_no} as ${e.target.value}? The amount will be added back to the balance.`) && m.mutate(e.target.value)}>
          <option value="">Reverse…</option><option value="bounced">Cheque bounced</option><option value="refunded">Refunded</option><option value="cancelled">Entered by mistake</option>
        </select>
      )}
    </div>
  );
}

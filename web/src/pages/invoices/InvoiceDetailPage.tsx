import { useState, type ReactNode } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useParams } from 'react-router-dom';
import { ArrowLeft, Ban, Download, IndianRupee } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Badge, Button, Card, CardHeader, Skeleton } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { StatusBadge } from '@/components/data/StatusBadge';
import { RecordPaymentModal } from '@/components/commercial/RecordPaymentModal';
import { PaymentActions } from '@/pages/payments/PaymentsPage';
import { useCompanyAuth } from '@/context/AuthContext';
import { useCanWrite } from '@/hooks/useWritable';
import { companyApi, toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { InvoiceDetail } from '@/types/commercial';
import { downloadFile } from '@/utils/download';
import { date, label, money } from '@/utils/format';

export default function InvoiceDetailPage() {
  const { id } = useParams();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const canPay = useCanWrite('customer_payments.create');
  const canEdit = useCanWrite('customer_payments.edit');
  const [pay, setPay] = useState(false);
  const [pdf, setPdf] = useState(false);
  const q = useQuery({ queryKey: ['invoice', id], queryFn: () => fetchOne<InvoiceDetail>(`/invoices/${id}`) });
  const refresh = () => { void q.refetch(); void qc.invalidateQueries({ queryKey: ['invoices'] }); void qc.invalidateQueries({ queryKey: ['payments'] }); };
  const cancel = useMutation({
    mutationFn: (reason: string) => send('post', `/invoices/${id}/cancel`, { reason }),
    onSuccess: (r) => { toast.success(r.message); refresh(); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  const i = q.data;
  if (!i) return <Skeleton className="h-96" />;
  const open = ['issued', 'partially_paid'].includes(i.status);

  return (
    <div className="space-y-6">
      <div>
        <Link to="/invoices" className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Invoices</Link>
        <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight">{i.invoice_no} <StatusBadge status={i.status} /> {i.overdue && <Badge tone="danger">Overdue</Badge>}</h1>
            <p className="mt-1 text-sm text-ink-muted">{i.customer && <Link className="text-secondary hover:underline" to={`/customers/${i.customer.id}`}>{i.customer.name}</Link>} · {date(i.invoice_date)}{i.due_date ? ` · due ${date(i.due_date)}` : ''}</p>
          </div>
          <div className="flex flex-wrap gap-2">
            {can('customer_payments.print') && <Button variant="outline" loading={pdf} onClick={async () => { setPdf(true); await downloadFile(companyApi, `/invoices/${i.id}/pdf`, `${i.invoice_no.replace(/\//g, '-')}.pdf`); setPdf(false); }}><Download className="h-4 w-4" /> PDF</Button>}
            {canPay && open && <Button onClick={() => setPay(true)}><IndianRupee className="h-4 w-4" /> Record payment</Button>}
            {canEdit && i.status !== 'cancelled' && Number(i.amount_paid) === 0 && <Button variant="ghost" onClick={() => { const r = window.prompt('Why cancel this invoice?'); if (r && r.trim().length >= 3) cancel.mutate(r); }}><Ban className="h-4 w-4 text-danger" /> Cancel</Button>}
          </div>
        </div>
      </div>
      {i.status === 'cancelled' && <Alert tone="danger">This invoice is cancelled. Its number stays in the series.</Alert>}

      <div className="grid gap-4 sm:grid-cols-3">
        <Stat l="Total" v={money(i.total_amount)} />
        <Stat l="Paid" v={money(i.amount_paid)} />
        <Stat l="Balance" v={money(i.balance)} danger={i.overdue} />
      </div>

      <Card>
        <CardHeader title="Lines" description={i.contract_no ? `Contract ${i.contract_no}` : undefined} />
        <DataTable rows={i.items} rowKey={(x) => x.id ?? x.description}
          columns={[
            { key: 'd', header: 'Description', render: (x) => x.description },
            { key: 'h', header: 'HSN/SAC', render: (x) => x.hsn_sac ?? '—' },
            { key: 'q', header: 'Qty', align: 'right', render: (x) => `${Number(x.quantity)} ${x.unit ?? ''}` },
            { key: 'r', header: 'Rate', align: 'right', render: (x) => money(x.rate) },
            { key: 'g', header: 'GST', align: 'right', render: (x) => `${Number(x.tax_rate)}%` },
            { key: 'a', header: 'Amount', align: 'right', render: (x) => <span className="font-semibold">{money(x.total ?? 0)}</span> },
          ]} />
        <div className="flex justify-end px-5 py-4">
          <dl className="w-full max-w-xs space-y-1 text-sm">
            <Row l="Taxable value">{money(i.taxable_amount)}</Row>
            {Number(i.igst) > 0 ? <Row l="IGST">{money(i.igst)}</Row> : <><Row l="CGST">{money(i.cgst)}</Row><Row l="SGST">{money(i.sgst)}</Row></>}
            <div className="flex justify-between border-t border-border pt-2 text-base font-bold"><dt>Total</dt><dd>{money(i.total_amount)}</dd></div>
          </dl>
        </div>
      </Card>

      <Card>
        <CardHeader title="Payments" />
        <DataTable rows={i.payments} rowKey={(p) => p.id} emptyTitle="No payments yet"
          columns={[
            { key: 'no', header: 'Receipt', render: (p) => <span className="font-semibold">{p.receipt_no}</span> },
            { key: 'd', header: 'Date', render: (p) => date(p.payment_date) },
            { key: 'm', header: 'Mode', render: (p) => <>{label(p.mode)}<p className="text-xs text-ink-muted">{p.transaction_reference ?? p.cheque_no ?? ''}</p></> },
            { key: 'a', header: 'Amount', align: 'right', render: (p) => money(p.amount) },
            { key: 's', header: 'Status', render: (p) => <StatusBadge status={p.status} /> },
            { key: 'x', header: '', align: 'right', render: (p) => <PaymentActions p={p} onDone={refresh} /> },
          ]} />
      </Card>

      {pay && i.customer && <RecordPaymentModal invoice={{ id: i.id, invoice_no: i.invoice_no, balance: i.balance, customer: { id: i.customer.id, name: i.customer.name, customer_code: i.customer.customer_code, company_name: null, mobile: i.customer.mobile, state_code: i.customer.state_code } }}
        onClose={() => setPay(false)} onDone={refresh} />}
    </div>
  );
}

function Stat({ l, v, danger }: { l: string; v: string; danger?: boolean }) {
  return <Card className="p-4"><p className="text-xs font-semibold uppercase tracking-wide text-ink-muted">{l}</p><p className={danger ? 'mt-1 text-2xl font-bold text-danger' : 'mt-1 text-2xl font-bold'}>{v}</p></Card>;
}

function Row({ l, children }: { l: string; children: ReactNode }) {
  return <div className="flex justify-between gap-4"><dt className="text-ink-muted">{l}</dt><dd>{children}</dd></div>;
}

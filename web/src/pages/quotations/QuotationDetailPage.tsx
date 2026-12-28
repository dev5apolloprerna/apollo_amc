import { useState, type ReactNode } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Check, Copy, Download, FileOutput, Pencil, Send, Trash2, X } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader, Modal, Skeleton, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCompanyAuth } from '@/context/AuthContext';
import { useCanWrite } from '@/hooks/useWritable';
import { companyApi, toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import { QUOTATION_TYPES, type QuotationDetail } from '@/types/commercial';
import { downloadFile } from '@/utils/download';
import { date, money } from '@/utils/format';

export default function QuotationDetailPage() {
  const { id } = useParams();
  const nav = useNavigate();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const canEdit = useCanWrite('quotations.edit');
  const canApprove = useCanWrite('quotations.approve');
  const canDelete = useCanWrite('quotations.delete');
  const [acceptOpen, setAcceptOpen] = useState(false);
  const [name, setName] = useState('');
  const [pdf, setPdf] = useState(false);
  const q = useQuery({ queryKey: ['quotation', id], queryFn: () => fetchOne<QuotationDetail>(`/quotations/${id}`) });
  const refresh = () => { void q.refetch(); void qc.invalidateQueries({ queryKey: ['quotations'] }); void qc.invalidateQueries({ queryKey: ['renewals'] }); };
  const act = useMutation({
    mutationFn: (a: { path: string; body?: unknown; method?: 'post' | 'delete' }) => (a.method === 'delete' ? send('delete', `/quotations/${id}`) : send<{ type?: string; id?: number }>('post', `/quotations/${id}/${a.path}`, a.body)),
    onSuccess: (r, a) => {
      toast.success(r.message);
      if (a.method === 'delete') { nav('/quotations'); return; }
      setAcceptOpen(false);
      const d = r.data as { type?: string; id?: number } | null;
      if (a.path === 'convert' && d?.id) { nav(d.type === 'contract' ? `/amc-contracts/${d.id}` : `/invoices/${d.id}`); return; }
      refresh();
    },
    onError: (e) => toast.error(toApiError(e).message),
  });

  const x = q.data;
  if (!x) return <Skeleton className="h-96" />;
  const open = ['draft', 'sent', 'viewed'].includes(x.status);
  const copy = async () => { try { await navigator.clipboard.writeText(x.public_url); toast.success('Link copied.'); } catch { window.prompt('Copy this link', x.public_url); } };
  const wa = x.customer?.mobile ? `https://wa.me/91${x.customer.mobile}?text=${encodeURIComponent(`Quotation ${x.quotation_no} for ${money(x.grand_total)}: ${x.public_url}`)}` : null;

  return (
    <div className="space-y-6">
      <div>
        <Link to="/quotations" className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Quotations</Link>
        <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight">{x.quotation_no} <StatusBadge status={x.status} /></h1>
            <p className="mt-1 text-sm text-ink-muted">{QUOTATION_TYPES.find((t) => t.value === x.type)?.label} · {x.customer && <Link className="text-secondary hover:underline" to={`/customers/${x.customer.id}`}>{x.customer.name}</Link>} · {date(x.quotation_date)} · valid till {date(x.valid_until)}</p>
          </div>
          <div className="flex flex-wrap gap-2">
            {can('quotations.print') && <Button variant="outline" loading={pdf} onClick={async () => { setPdf(true); await downloadFile(companyApi, `/quotations/${x.id}/pdf`, `${x.quotation_no.replace(/\//g, '-')}.pdf`); setPdf(false); }}><Download className="h-4 w-4" /> PDF</Button>}
            {canEdit && open && <Button variant="outline" onClick={() => nav(`/quotations/${x.id}/edit`)}><Pencil className="h-4 w-4" /> Edit</Button>}
            {canEdit && open && <Button loading={act.isPending} onClick={() => act.mutate({ path: 'send' })}><Send className="h-4 w-4" /> {x.sent_at ? 'Send again' : 'Send to customer'}</Button>}
            {canApprove && open && <Button variant="outline" onClick={() => { setName(x.customer?.name ?? ''); setAcceptOpen(true); }}><Check className="h-4 w-4" /> Accepted</Button>}
            {canApprove && open && <Button variant="ghost" onClick={() => { const r = window.prompt('Reason for rejection (optional)'); if (r !== null) act.mutate({ path: 'reject', body: { reason: r || null } }); }}><X className="h-4 w-4 text-danger" /> Rejected</Button>}
            {canApprove && x.status === 'accepted' && <Button onClick={() => window.confirm(['new_amc', 'amc_renewal'].includes(x.type) ? 'Create a draft AMC contract from this quotation?' : 'Issue a tax invoice from this quotation?') && act.mutate({ path: 'convert' })}><FileOutput className="h-4 w-4" /> {['new_amc', 'amc_renewal'].includes(x.type) ? 'Create contract' : 'Create invoice'}</Button>}
            {canDelete && ['draft', 'rejected', 'expired'].includes(x.status) && <Button variant="ghost" aria-label="Delete" onClick={() => window.confirm('Delete this quotation?') && act.mutate({ path: '', method: 'delete' })}><Trash2 className="h-4 w-4 text-danger" /></Button>}
          </div>
        </div>
      </div>

      {x.status !== 'draft' && open && (
        <Alert tone="info" title="Customer link">
          <span className="break-all">{x.public_url}</span>
          <div className="mt-2 flex gap-2"><Button size="sm" variant="outline" onClick={() => void copy()}><Copy className="h-4 w-4" /> Copy link</Button>
            {wa && <a href={wa} target="_blank" rel="noreferrer" className="inline-flex items-center rounded-lg border border-border px-3 py-1.5 text-sm font-semibold">Share on WhatsApp</a>}</div>
        </Alert>
      )}
      {x.status === 'accepted' && <Alert tone="success">Accepted by {x.accepted_by_name} on {x.accepted_at && new Date(x.accepted_at).toLocaleString('en-IN')}. {['new_amc', 'amc_renewal'].includes(x.type) ? 'Create the contract next.' : 'Create the invoice next.'}</Alert>}
      {x.status === 'rejected' && <Alert tone="danger" title="Rejected">{x.rejection_reason ?? 'No reason given.'}</Alert>}
      {x.status === 'converted' && <Alert tone="success">Converted to {x.converted_contract ? <Link className="font-semibold underline" to={`/amc-contracts/${x.converted_contract.id}`}>contract {x.converted_contract.contract_no}</Link> : x.invoice ? <Link className="font-semibold underline" to={`/invoices/${x.invoice.id}`}>invoice {x.invoice.invoice_no}</Link> : 'a document'}.</Alert>}

      <Card>
        <CardHeader title="Lines" />
        <DataTable rows={x.items} rowKey={(i) => i.id ?? i.description}
          columns={[
            { key: 'd', header: 'Description', render: (i) => <>{i.description}{i.equipment && <p className="text-xs text-ink-muted">{i.equipment}</p>}</> },
            { key: 'h', header: 'HSN/SAC', render: (i) => i.hsn_sac ?? '—' },
            { key: 'q', header: 'Qty', align: 'right', render: (i) => `${Number(i.quantity)} ${i.unit ?? ''}` },
            { key: 'r', header: 'Rate', align: 'right', render: (i) => money(i.rate) },
            { key: 't', header: 'Taxable', align: 'right', render: (i) => money(i.taxable_amount ?? 0) },
            { key: 'g', header: 'GST', align: 'right', render: (i) => <>{Number(i.tax_rate)}%<p className="text-xs text-ink-muted">{money(i.tax_amount ?? 0)}</p></> },
            { key: 'a', header: 'Amount', align: 'right', render: (i) => <span className="font-semibold">{money(i.total ?? 0)}</span> },
          ]} />
        <div className="flex justify-end px-5 py-4">
          <dl className="w-full max-w-xs space-y-1 text-sm">
            {Number(x.discount) > 0 && <Row l="Discount">− {money(x.discount)}</Row>}
            <Row l="Taxable value">{money(x.taxable_amount)}</Row>
            {Number(x.igst) > 0 ? <Row l="IGST">{money(x.igst)}</Row> : <><Row l="CGST">{money(x.cgst)}</Row><Row l="SGST">{money(x.sgst)}</Row></>}
            <div className="flex justify-between border-t border-border pt-2 text-base font-bold"><dt>Total</dt><dd>{money(x.grand_total)}</dd></div>
          </dl>
        </div>
      </Card>

      <div className="grid gap-6 lg:grid-cols-2">
        <Card><CardHeader title="Terms" /><p className="whitespace-pre-line px-5 pb-5 text-sm">{x.terms || '—'}</p></Card>
        <Card>
          <CardHeader title="Activity" />
          <dl className="space-y-1 px-5 pb-5 text-sm">
            <Row l="Created by">{x.created_by ?? '—'}</Row>
            <Row l="Sent">{x.sent_at ? new Date(x.sent_at).toLocaleString('en-IN') : '—'}</Row>
            <Row l="Viewed by customer">{x.viewed_at ? new Date(x.viewed_at).toLocaleString('en-IN') : '—'}</Row>
            <Row l="Related contract">{x.amc_contract ? <Link className="text-secondary hover:underline" to={`/amc-contracts/${x.amc_contract.id}`}>{x.amc_contract.contract_no}</Link> : '—'}</Row>
          </dl>
        </Card>
      </div>

      <Modal open={acceptOpen} onClose={() => setAcceptOpen(false)} size="sm" title="Mark as accepted" description="Use this when the customer accepted by phone, email or in person."
        footer={<><Button variant="outline" onClick={() => setAcceptOpen(false)}>Cancel</Button><Button disabled={name.trim().length < 2} loading={act.isPending} onClick={() => act.mutate({ path: 'accept', body: { accepted_by_name: name } })}>Mark accepted</Button></>}>
        <TextField label="Accepted by" required value={name} onChange={(e) => setName(e.target.value)} />
      </Modal>
    </div>
  );
}

function Row({ l, children }: { l: string; children: ReactNode }) {
  return <div className="flex justify-between gap-4"><dt className="text-ink-muted">{l}</dt><dd className="text-right">{children}</dd></div>;
}

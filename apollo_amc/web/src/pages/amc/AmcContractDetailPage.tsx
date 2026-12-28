import { useState, type ReactNode } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Ban, CheckCircle2, Download, Pause, Pencil, Play, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Badge, Button, Card, CardHeader, Modal, Skeleton, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { ContractVisits } from '@/components/service/ContractVisits';
import { ContractBilling } from '@/components/commercial/ContractBilling';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCompanyAuth } from '@/context/AuthContext';
import { useCanWrite, useWritable } from '@/hooks/useWritable';
import { companyApi, toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import { FREQUENCIES, type ContractDetail } from '@/types/core';
import { downloadFile } from '@/utils/download';
import { date, label, money } from '@/utils/format';

export default function AmcContractDetailPage() {
  const { id } = useParams();
  const nav = useNavigate();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const writable = useWritable();
  const canEdit = useCanWrite('amc_contracts.edit');
  const canApprove = useCanWrite('amc_contracts.approve');
  const canDelete = useCanWrite('amc_contracts.delete');
  const [cancelOpen, setCancelOpen] = useState(false);
  const [reason, setReason] = useState('');
  const [pdfBusy, setPdfBusy] = useState(false);
  const q = useQuery({ queryKey: ['amc-contract', id], queryFn: () => fetchOne<ContractDetail>(`/amc-contracts/${id}`) });

  const act = useMutation({
    mutationFn: (a: 'activate' | 'suspend' | 'resume' | 'cancel' | 'delete') =>
      a === 'delete' ? send('delete', `/amc-contracts/${id}`) : send('post', `/amc-contracts/${id}/${a}`, a === 'cancel' ? { reason } : undefined),
    onSuccess: (r, a) => {
      toast.success(r.message);
      void qc.invalidateQueries({ queryKey: ['amc-contracts'] });
      if (a === 'delete') { nav('/amc-contracts'); return; }
      setCancelOpen(false);
      void q.refetch();
    },
    onError: (e) => toast.error(toApiError(e).message),
  });

  const c = q.data;
  if (!c) return <Skeleton className="h-96" />;
  const running = c.status === 'active' || c.status === 'expiring_soon';

  return (
    <div className="space-y-6">
      <div>
        <Link to="/amc-contracts" className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> AMC contracts</Link>
        <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight">{c.contract_no} <StatusBadge status={c.status} /></h1>
            <p className="mt-1 text-sm text-ink-muted">
              <Link className="text-secondary hover:underline" to={`/customers/${c.customer.id}`}>{c.customer.name}</Link> · {c.amc_type?.name} · {date(c.start_date)} – {date(c.end_date)}
            </p>
          </div>
          <div className="flex flex-wrap gap-2">
            {can('amc_contracts.print') && (
              <Button variant="outline" loading={pdfBusy} onClick={async () => { setPdfBusy(true); await downloadFile(companyApi, `/amc-contracts/${c.id}/pdf`, `${c.contract_no.replace(/\//g, '-')}.pdf`); setPdfBusy(false); }}>
                <Download className="h-4 w-4" /> PDF
              </Button>
            )}
            {canEdit && !['cancelled', 'expired', 'renewed'].includes(c.status) && <Button variant="outline" onClick={() => nav(`/amc-contracts/${c.id}/edit`)}><Pencil className="h-4 w-4" /> Edit</Button>}
            {canApprove && c.status === 'draft' && <Button loading={act.isPending} onClick={() => window.confirm('Activate this contract? Price, dates and equipment will be locked.') && act.mutate('activate')}><CheckCircle2 className="h-4 w-4" /> Activate</Button>}
            {canApprove && running && <Button variant="outline" onClick={() => window.confirm('Suspend this contract? No new visits will be planned until it is resumed.') && act.mutate('suspend')}><Pause className="h-4 w-4" /> Suspend</Button>}
            {canApprove && c.status === 'suspended' && <Button variant="outline" onClick={() => act.mutate('resume')}><Play className="h-4 w-4" /> Resume</Button>}
            {canApprove && (running || c.status === 'suspended' || c.status === 'draft') && <Button variant="outline" onClick={() => { setReason(''); setCancelOpen(true); }}><Ban className="h-4 w-4 text-danger" /> Cancel</Button>}
            {canDelete && c.status === 'draft' && <Button variant="ghost" aria-label="Delete draft" onClick={() => window.confirm('Delete this draft?') && act.mutate('delete')}><Trash2 className="h-4 w-4 text-danger" /></Button>}
          </div>
        </div>
      </div>

      {c.status === 'draft' && writable && <Alert tone="info">This contract is a draft. Check the details and download the PDF for the customer, then activate it.</Alert>}
      {c.status === 'cancelled' && <Alert tone="danger" title={`Cancelled on ${date(c.cancelled_at)}`}>{c.cancellation_reason}</Alert>}

      <div className="grid gap-4 sm:grid-cols-4">
        <Stat label="Total value" value={money(c.total_amount)} />
        <Stat label="Paid" value={money(c.amount_paid)} sub={<StatusBadge status={c.payment_status} />} />
        <Stat label="Duration" value={`${c.duration_months} months`} />
        <Stat label="Equipment covered" value={String(c.equipment.length)} />
      </div>

      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader title="Contract terms" />
          <dl className="divide-y divide-border px-5 pb-3">
            <Row label="AMC type">{c.amc_type?.name} {c.amc_type?.category && <Badge className="ml-1">{label(c.amc_type.category)}</Badge>}</Row>
            <Row label="Service frequency">{FREQUENCIES.find((x) => x.value === c.service_frequency)?.label ?? label(c.service_frequency)}</Row>
            <Row label="Preventive visits">{c.preventive_visits}</Row>
            <Row label="Breakdown visits">{c.breakdown_visits ?? 'Unlimited'}</Row>
            <Row label="Response time">{c.response_time_hours ? `${c.response_time_hours} hours` : null}</Row>
            <Row label="Spare parts">{label(c.parts_coverage)}</Row>
            <Row label="Service manager">{c.service_manager?.name}</Row>
            {c.branch && <Row label="Branch">{c.branch.name}</Row>}
            <Row label="Coverage terms"><span className="whitespace-pre-line">{c.coverage_terms}</span></Row>
            <Row label="Exclusions"><span className="whitespace-pre-line">{c.exclusions}</span></Row>
          </dl>
        </Card>
        <Card>
          <CardHeader title="Price" />
          <dl className="divide-y divide-border px-5 pb-3">
            <Row label="Contract value">{money(c.contract_value)}</Row>
            {Number(c.discount) > 0 && <Row label="Discount">− {money(c.discount)}</Row>}
            <Row label="Taxable value">{money(c.taxable_amount)}</Row>
            <Row label="GST">{c.gst_treatment === 'exempt' ? 'Exempt' : `${money(c.tax_amount)} @ ${Number(c.tax_rate)}% (${c.gst_treatment})`}</Row>
            <Row label="Total"><b>{money(c.total_amount)}</b></Row>
            <Row label="Payment terms">{c.payment_terms}</Row>
            <Row label="Created by">{c.created_by}</Row>
            <Row label="Activated">{c.activated_at && date(c.activated_at)}</Row>
            <Row label="Notes"><span className="whitespace-pre-line">{c.notes}</span></Row>
          </dl>
        </Card>
      </div>

      <Card>
        <CardHeader title="Covered equipment" />
        <DataTable rows={c.equipment} rowKey={(e) => e.equipment_id} onRowClick={(e) => nav(`/equipment/${e.equipment_id}`)}
          columns={[
            { key: 'name', header: 'Equipment', render: (e) => <><p className="font-semibold">{e.name}</p><p className="text-xs text-ink-muted">{e.asset_code}</p></> },
            { key: 'model', header: 'Brand / model', render: (e) => [e.brand, e.model_no].filter(Boolean).join(' ') || '—' },
            { key: 'serial', header: 'Serial no.', render: (e) => e.serial_no ?? '—' },
            { key: 'cat', header: 'Type', render: (e) => e.category ?? '—' },
            { key: 'loc', header: 'Location', render: (e) => e.location ?? '—' },
            { key: 'notes', header: 'Coverage notes', render: (e) => <>{e.coverage_notes ?? '—'}{e.overlap_approved && <Badge tone="warning" className="ml-1">Overlap approved</Badge>}</> },
          ]} />
      </Card>

      {c.status !== 'draft' && <ContractBilling contractId={c.id} status={c.status} />}

      {can('service_visits.view') && c.status !== 'draft' && <ContractVisits contractId={c.id} status={c.status} preventive={c.preventive_visits} start={c.start_date} end={c.end_date} />}

      <Modal open={cancelOpen} onClose={() => setCancelOpen(false)} size="sm" title={`Cancel ${c.contract_no}?`} description="Planned visits will stop. This cannot be undone."
        footer={<><Button variant="outline" onClick={() => setCancelOpen(false)}>Keep contract</Button><Button variant="danger" disabled={reason.trim().length < 3} loading={act.isPending} onClick={() => act.mutate('cancel')}>Cancel contract</Button></>}>
        <TextField label="Reason" required value={reason} onChange={(e) => setReason(e.target.value)} placeholder="e.g. Customer sold the equipment" />
      </Modal>
    </div>
  );
}

function Stat({ label: l, value, sub }: { label: string; value: string; sub?: ReactNode }) {
  return <Card className="p-4"><p className="text-xs font-semibold uppercase tracking-wide text-ink-muted">{l}</p><p className="mt-1 text-xl font-bold">{value}</p>{sub && <div className="mt-1">{sub}</div>}</Card>;
}

function Row({ label: l, children }: { label: string; children?: ReactNode }) {
  return <div className="grid grid-cols-[10rem_1fr] gap-2 py-2 text-sm"><dt className="text-ink-muted">{l}</dt><dd className="font-medium">{children || children === 0 ? children : '—'}</dd></div>;
}

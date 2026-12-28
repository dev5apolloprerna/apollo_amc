import { useRef, useState, type ReactNode } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, FileText, Paperclip, Phone, RefreshCcw, UserPlus } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Badge, Button, Card, CardHeader, Modal, SelectField, Skeleton, TextAreaField, TextField } from '@/components/ui';
import { AuthImage } from '@/components/data/AuthImage';
import { DataTable } from '@/components/data/DataTable';
import { StatusBadge } from '@/components/data/StatusBadge';
import { SlaBadge } from '@/components/service/SlaBadge';
import { TechnicianSelect } from '@/components/service/TechnicianSelect';
import { today } from '@/components/service/VisitActionModals';
import { useCompanyAuth } from '@/context/AuthContext';
import { useCanWrite } from '@/hooks/useWritable';
import { companyApi, toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { ComplaintDetail } from '@/types/service';
import { downloadFile } from '@/utils/download';
import { date, label } from '@/utils/format';

const STATUS_HELP: Record<string, string> = {
  waiting_for_parts: 'Waiting for parts', waiting_for_customer: 'Waiting for customer', service_completed: 'Service completed',
  customer_acknowledged: 'Customer acknowledged', closed: 'Close complaint', reopened: 'Reopen', cancelled: 'Cancel complaint',
};

export default function ComplaintDetailPage() {
  const { id } = useParams();
  const nav = useNavigate();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const canAssign = useCanWrite('complaints.assign');
  const canEdit = useCanWrite('complaints.edit');
  const [assignOpen, setAssignOpen] = useState(false);
  const [statusOpen, setStatusOpen] = useState(false);
  const fileRef = useRef<HTMLInputElement>(null);
  const q = useQuery({ queryKey: ['complaint', id], queryFn: () => fetchOne<ComplaintDetail>(`/complaints/${id}`) });
  const refresh = () => { void q.refetch(); void qc.invalidateQueries({ queryKey: ['complaints'] }); };

  const upload = useMutation({
    mutationFn: async (file: File) => { const fd = new FormData(); fd.append('file', file); return (await companyApi.post(`/complaints/${id}/attachments`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })).data; },
    onSuccess: () => { toast.success('File attached.'); void q.refetch(); },
    onError: (e) => toast.error(toApiError(e).message),
  });

  const c = q.data;
  if (!c) return <Skeleton className="h-96" />;
  const closedish = ['closed', 'cancelled'].includes(c.status);
  const tel = c.reporter_phone || c.customer?.mobile;

  return (
    <div className="space-y-6">
      <div>
        <Link to="/complaints" className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Complaints</Link>
        <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight">{c.complaint_no} <StatusBadge status={c.status} /> <StatusBadge status={c.priority} /></h1>
            <p className="mt-1 text-sm text-ink-muted">Reported {new Date(c.reported_at).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' })} via {label(c.source)}{c.created_by ? ` · logged by ${c.created_by}` : ''}</p>
          </div>
          <div className="flex flex-wrap gap-2">
            {!closedish && canAssign && <Button onClick={() => setAssignOpen(true)}><UserPlus className="h-4 w-4" /> {c.technician_id ? 'Reassign' : 'Assign technician'}</Button>}
            {canEdit && <Button variant="outline" onClick={() => setStatusOpen(true)}><RefreshCcw className="h-4 w-4" /> Change status</Button>}
          </div>
        </div>
      </div>

      {c.sla === 'breached' && <Alert tone="danger">The response deadline ({new Date(c.expected_resolution_at!).toLocaleString('en-IN')}) has passed.</Alert>}

      <div className="grid gap-6 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader title="Problem" />
          <div className="space-y-4 px-5 pb-5">
            <p className="whitespace-pre-line">{c.description}</p>
            {c.category && <Badge>{c.category}</Badge>}
            <dl className="divide-y divide-border border-t border-border">
              <Row label="Customer">{c.customer && <Link className="text-secondary hover:underline" to={`/customers/${c.customer.id}`}>{c.customer.name}</Link>} <span className="text-ink-muted">{c.customer?.customer_code}</span></Row>
              <Row label="Caller">{[c.reporter_name, tel].filter(Boolean).join(' · ')} {tel && <a href={`tel:${tel}`} className="ml-1 inline-flex items-center gap-0.5 text-secondary"><Phone className="h-3.5 w-3.5" />Call</a>}</Row>
              <Row label="Equipment">{c.equipment && <><Link className="text-secondary hover:underline" to={`/equipment/${c.equipment.id}`}>{c.equipment.name}</Link> <span className="text-ink-muted">· {c.equipment.asset_code}{c.equipment.serial_no ? ` · S/N ${c.equipment.serial_no}` : ''}</span></>}</Row>
              <Row label="Location">{c.location && `${c.location.name} — ${[c.location.address_line1, c.location.city].filter(Boolean).join(', ')}`}</Row>
              <Row label="Notes"><span className="whitespace-pre-line">{c.notes}</span></Row>
            </dl>
          </div>
        </Card>
        <Card>
          <CardHeader title="Coverage & deadline" />
          <dl className="divide-y divide-border px-5 pb-3">
            <Row label="AMC"><StatusBadge status={c.amc_coverage} />{c.contract && <p className="mt-1"><Link className="text-secondary hover:underline" to={`/amc-contracts/${c.contract.id}`}>{c.contract.contract_no}</Link> <span className="text-ink-muted">· parts {label(c.contract.parts_coverage).toLowerCase()}</span></p>}</Row>
            <Row label="Warranty"><StatusBadge status={c.warranty_coverage} />{c.equipment?.warranty_expiry && <span className="ml-1 text-ink-muted">till {date(c.equipment.warranty_expiry)}</span>}</Row>
            <Row label="Billing">{c.is_chargeable ? <Badge tone="warning">Chargeable</Badge> : <Badge tone="success">No charge</Badge>}</Row>
            <Row label="Respond by">{c.expected_resolution_at && <>{new Date(c.expected_resolution_at).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' })}<div className="mt-1"><SlaBadge sla={c.sla} due={c.expected_resolution_at} /></div></>}</Row>
            <Row label="Technician">{c.technician ? <>{c.technician.name}{c.technician.mobile && <p className="text-ink-muted">{c.technician.mobile}</p>}</> : <span className="text-warning">Not assigned</span>}</Row>
            <Row label="Resolved">{c.resolved_at && new Date(c.resolved_at).toLocaleString('en-IN')}</Row>
          </dl>
        </Card>
      </div>

      <Card>
        <CardHeader title="Visits" />
        <DataTable rows={c.visits} rowKey={(v) => v.id} onRowClick={(v) => nav(`/visits/${v.id}`)} emptyTitle="No visit yet" emptyText="Assign a technician to schedule the breakdown visit."
          columns={[
            { key: 'no', header: 'Visit', render: (v) => <span className="font-semibold">{v.visit_no}</span> },
            { key: 'date', header: 'Date', render: (v) => `${date(v.scheduled_date)}${v.scheduled_time ? ` ${v.scheduled_time}` : ''}` },
            { key: 'tech', header: 'Technician', render: (v) => v.technician ?? '—' },
            { key: 'report', header: 'Report', render: (v) => v.report_id ? <Link onClick={(e) => e.stopPropagation()} className="inline-flex items-center gap-1 text-secondary" to={`/service-reports/${v.report_id}`}><FileText className="h-4 w-4" />{v.report_no}</Link> : '—' },
            { key: 'status', header: 'Status', render: (v) => <StatusBadge status={v.status} /> },
          ]} />
      </Card>

      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader title="Photos & files" actions={canEdit && !closedish && <>
            <input ref={fileRef} type="file" accept="image/*,application/pdf" capture="environment" className="hidden" onChange={(e) => { const f = e.target.files?.[0]; if (f) upload.mutate(f); e.target.value = ''; }} />
            <Button size="sm" variant="outline" loading={upload.isPending} onClick={() => fileRef.current?.click()}><Paperclip className="h-4 w-4" /> Attach</Button>
          </>} />
          <div className="grid grid-cols-3 gap-3 px-5 pb-5 sm:grid-cols-4">
            {c.attachments.length === 0 && <p className="col-span-full text-sm text-ink-muted">No files.</p>}
            {c.attachments.map((a) => a.mime.startsWith('image/')
              ? <AuthImage key={a.id} path={`/complaints/${c.id}/attachments/${a.id}`} alt="Complaint photo" className="h-24 w-full rounded-lg" />
              : <button key={a.id} type="button" className="flex h-24 flex-col items-center justify-center rounded-lg border border-border text-xs text-ink-muted hover:bg-background"
                  onClick={() => downloadFile(companyApi, `/complaints/${c.id}/attachments/${a.id}`, `complaint-${c.complaint_no}-${a.id}.pdf`)}><FileText className="h-6 w-6" />PDF</button>)}
          </div>
        </Card>
        <Card>
          <CardHeader title="History" />
          <ol className="space-y-3 px-5 pb-5">
            {c.history.map((h, i) => (
              <li key={i} className="flex gap-3 text-sm">
                <span className="mt-1.5 h-2 w-2 flex-none rounded-full bg-secondary" />
                <div><StatusBadge status={h.to} />{h.note && <p className="mt-0.5">{h.note}</p>}<p className="text-xs text-ink-muted">{h.by ?? 'System'} · {new Date(h.at).toLocaleString('en-IN')}</p></div>
              </li>
            ))}
          </ol>
        </Card>
      </div>

      {assignOpen && <AssignComplaint id={c.id} current={c.technician_id} onClose={() => setAssignOpen(false)} onDone={refresh} />}
      {statusOpen && <StatusModal c={c} ownOnly={!can('technicians.view')} onClose={() => setStatusOpen(false)} onDone={refresh} />}
    </div>
  );
}

function AssignComplaint({ id, current, onClose, onDone }: { id: number; current: number | null; onClose: () => void; onDone: () => void }) {
  const [f, setF] = useState({ technician_id: current ? String(current) : '', scheduled_date: today(), scheduled_time: '', note: '' });
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const m = useMutation({
    mutationFn: () => send('post', `/complaints/${id}/assign`, { technician_id: Number(f.technician_id), scheduled_date: f.scheduled_date, scheduled_time: f.scheduled_time || null, note: f.note || null }),
    onSuccess: (r) => { toast.success(r.message); onDone(); onClose(); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  return (
    <Modal open onClose={onClose} title="Assign technician" description="Schedules (or moves) the breakdown visit for this complaint."
      footer={<><Button variant="outline" onClick={onClose}>Cancel</Button><Button disabled={!f.technician_id} loading={m.isPending} onClick={() => m.mutate()}>Assign</Button></>}>
      <div className="grid gap-4 sm:grid-cols-2">
        <div className="sm:col-span-2"><TechnicianSelect required value={f.technician_id} onChange={(v) => setF({ ...f, technician_id: v })} date={f.scheduled_date} error={errors.technician_id?.[0]} /></div>
        <TextField label="Visit date" type="date" min={today()} value={f.scheduled_date} onChange={(e) => setF({ ...f, scheduled_date: e.target.value })} error={errors.scheduled_date?.[0]} />
        <TextField label="Time" type="time" value={f.scheduled_time} onChange={(e) => setF({ ...f, scheduled_time: e.target.value })} />
        <TextField className="sm:col-span-2" label="Note for the technician" value={f.note} onChange={(e) => setF({ ...f, note: e.target.value })} />
      </div>
    </Modal>
  );
}

function StatusModal({ c, ownOnly, onClose, onDone }: { c: ComplaintDetail; ownOnly: boolean; onClose: () => void; onDone: () => void }) {
  const options = (ownOnly ? ['waiting_for_parts', 'waiting_for_customer'] : c.allowed_statuses)
    .filter((s) => s !== c.status && (c.status === 'closed' ? s === 'reopened' : s !== 'reopened') && c.status !== 'cancelled');
  const [status, setStatus] = useState(options[0] ?? '');
  const [note, setNote] = useState('');
  const m = useMutation({
    mutationFn: () => send('post', `/complaints/${c.id}/status`, { status, note: note || null }),
    onSuccess: (r) => { toast.success(r.message); onDone(); onClose(); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  return (
    <Modal open onClose={onClose} size="sm" title="Change status"
      footer={<><Button variant="outline" onClick={onClose}>Back</Button><Button disabled={!status} loading={m.isPending} onClick={() => m.mutate()}>Save</Button></>}>
      {options.length === 0 ? <p className="text-sm text-ink-muted">No changes are possible for a {label(c.status).toLowerCase()} complaint.</p> : (
        <div className="space-y-4">
          <SelectField label="New status" value={status} onChange={(e) => setStatus(e.target.value)} options={options.map((s) => ({ value: s, label: STATUS_HELP[s] ?? label(s) }))} />
          <TextAreaField label={['reopened', 'cancelled'].includes(status) ? 'Reason (required)' : 'Note'} value={note} onChange={(e) => setNote(e.target.value)} />
        </div>
      )}
    </Modal>
  );
}

function Row({ label: l, children }: { label: string; children?: ReactNode }) {
  return <div className="grid grid-cols-[7rem_1fr] gap-2 py-2 text-sm"><dt className="text-ink-muted">{l}</dt><dd className="font-medium">{children || '—'}</dd></div>;
}

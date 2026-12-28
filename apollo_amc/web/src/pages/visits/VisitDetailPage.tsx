import { useState, type ReactNode } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Ban, CalendarClock, CheckCheck, ClipboardCheck, FileText, MapPin, Phone, UserPlus } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader, Skeleton } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { StatusBadge } from '@/components/data/StatusBadge';
import { AssignModal, ReasonModal, RescheduleModal } from '@/components/service/VisitActionModals';
import { useCompanyAuth } from '@/context/AuthContext';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { VisitDetail } from '@/types/service';
import { date, label } from '@/utils/format';

const OPEN = ['scheduled', 'assigned', 'customer_confirmed', 'overdue', 'on_hold'];

export default function VisitDetailPage() {
  const { id } = useParams();
  const nav = useNavigate();
  const qc = useQueryClient();
  const { me, can } = useCompanyAuth();
  const canAssign = useCanWrite('service_visits.assign');
  const canEdit = useCanWrite('service_visits.edit');
  const [assign, setAssign] = useState(false);
  const [resched, setResched] = useState(false);
  const [cancel, setCancel] = useState(false);
  const q = useQuery({ queryKey: ['service-visit', id], queryFn: () => fetchOne<VisitDetail>(`/service-visits/${id}`) });
  const refresh = () => { void q.refetch(); void qc.invalidateQueries({ queryKey: ['service-visits'] }); };
  const act = useMutation({
    mutationFn: (a: { path: string; body?: unknown }) => send('post', `/service-visits/${id}/${a.path}`, a.body),
    onSuccess: (r) => { toast.success(r.message); setCancel(false); refresh(); },
    onError: (e) => toast.error(toApiError(e).message),
  });

  const v = q.data;
  if (!v) return <Skeleton className="h-96" />;
  const open = OPEN.includes(v.status);
  const mine = v.technician_id === me?.user.id;
  const addr = v.location ? [v.location.address_line1, v.location.address_line2, v.location.city, v.location.pincode].filter(Boolean).join(', ') : null;
  const mapUrl = v.location ? (v.location.latitude && v.location.longitude ? `https://www.google.com/maps/search/?api=1&query=${v.location.latitude},${v.location.longitude}` : `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(addr ?? '')}`) : null;

  return (
    <div className="space-y-6">
      <div>
        <Link to={can('technicians.view') ? '/visits' : '/technician/dashboard'} className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Back</Link>
        <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight">{v.visit_no} <StatusBadge status={v.status} /></h1>
            <p className="mt-1 text-sm text-ink-muted">{label(v.kind)} visit · {date(v.scheduled_date)}{v.scheduled_time ? ` at ${v.scheduled_time}` : ''}{v.sequence_no ? ` · visit ${v.sequence_no} of the contract` : ''}</p>
          </div>
          <div className="flex flex-wrap gap-2">
            {(open || v.status === 'in_progress') && (mine || canAssign) && canEdit && <Button onClick={() => nav(`/technician/jobs/${v.id}`)}><ClipboardCheck className="h-4 w-4" /> {v.status === 'in_progress' ? 'Continue job' : 'Open job'}</Button>}
            {v.report && <Button variant="outline" onClick={() => nav(`/service-reports/${v.report!.id}`)}><FileText className="h-4 w-4" /> Report {v.report.report_no}</Button>}
            {open && canAssign && <Button variant="outline" onClick={() => setAssign(true)}><UserPlus className="h-4 w-4" /> {v.technician_id ? 'Reassign' : 'Assign'}</Button>}
            {open && canAssign && <Button variant="outline" onClick={() => setResched(true)}><CalendarClock className="h-4 w-4" /> Reschedule</Button>}
            {open && canEdit && v.status !== 'customer_confirmed' && <Button variant="outline" loading={act.isPending} onClick={() => act.mutate({ path: 'confirm' })}><CheckCheck className="h-4 w-4" /> Customer confirmed</Button>}
            {open && canAssign && <Button variant="ghost" onClick={() => setCancel(true)}><Ban className="h-4 w-4 text-danger" /> Cancel</Button>}
          </div>
        </div>
      </div>

      {v.status === 'overdue' && <Alert tone="danger">This visit was not completed on {date(v.scheduled_date)}. Reschedule it or complete it now.</Alert>}
      {v.status === 'on_hold' && <Alert tone="warning">On hold because the AMC contract is suspended.</Alert>}
      {v.status === 'cancelled' && <Alert tone="danger" title="Cancelled">{v.cancellation_reason}</Alert>}
      {v.follow_up_required && <Alert tone="warning">The technician marked that a follow-up visit is required.</Alert>}

      <div className="grid gap-6 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader title="Customer & site" />
          <dl className="divide-y divide-border px-5 pb-3">
            <Row label="Customer">{v.customer && <Link className="text-secondary hover:underline" to={`/customers/${v.customer.id}`}>{v.customer.name}</Link>} <span className="text-ink-muted">{v.customer?.customer_code}</span></Row>
            <Row label="Phone">{v.customer?.mobile && <a className="inline-flex items-center gap-1 text-secondary" href={`tel:${v.customer.mobile}`}><Phone className="h-3.5 w-3.5" />{v.customer.mobile}</a>}</Row>
            <Row label="Location">{v.location && <>{v.location.name} — {addr} {mapUrl && <a className="ml-1 inline-flex items-center gap-0.5 text-secondary" href={mapUrl} target="_blank" rel="noreferrer"><MapPin className="h-3.5 w-3.5" />Map</a>}</>}</Row>
            <Row label="Site contact">{v.location?.contact_person && `${v.location.contact_person}${v.location.contact_phone ? ` · ${v.location.contact_phone}` : ''}`}</Row>
            <Row label="AMC contract">{v.contract && <Link className="text-secondary hover:underline" to={`/amc-contracts/${v.contract.id}`}>{v.contract.contract_no}</Link>}{v.contract && <span className="text-ink-muted"> · parts {label(v.contract.parts_coverage).toLowerCase()} · till {date(v.contract.end_date)}</span>}</Row>
            <Row label="Complaint">{v.complaint && <><Link className="text-secondary hover:underline" to={`/complaints/${v.complaint.id}`}>{v.complaint.complaint_no}</Link> <StatusBadge status={v.complaint.priority} /><p className="mt-1 text-ink-muted">{v.complaint.description}</p></>}</Row>
          </dl>
        </Card>
        <Card>
          <CardHeader title="Work" />
          <dl className="divide-y divide-border px-5 pb-3">
            <Row label="Technician">{v.technician ? <>{v.technician.name}{v.technician.mobile && <p className="text-ink-muted">{v.technician.mobile}</p>}</> : <span className="text-warning">Not assigned</span>}</Row>
            <Row label="Service type">{v.service_type?.name}</Row>
            <Row label="Started">{v.started_at && new Date(v.started_at).toLocaleString('en-IN')}</Row>
            <Row label="Completed">{v.completed_at && new Date(v.completed_at).toLocaleString('en-IN')}</Row>
            <Row label="Time on site">{v.duration_minutes != null && `${v.duration_minutes} min`}</Row>
            <Row label="Created by">{v.created_by ?? 'Auto-planned'}</Row>
          </dl>
        </Card>
      </div>

      <Card>
        <CardHeader title="Equipment" />
        <DataTable rows={v.equipment} rowKey={(e) => e.id} onRowClick={can('equipment.view') ? (e) => nav(`/equipment/${e.id}`) : undefined} emptyTitle="No equipment linked"
          columns={[
            { key: 'name', header: 'Equipment', render: (e) => <><p className="font-semibold">{e.name}</p><p className="text-xs text-ink-muted">{e.asset_code}</p></> },
            { key: 'cat', header: 'Type', render: (e) => e.category ?? '—' },
            { key: 'model', header: 'Brand / model', render: (e) => [e.brand, e.model_no].filter(Boolean).join(' ') || '—' },
            { key: 'serial', header: 'Serial no.', render: (e) => e.serial_no ?? '—' },
          ]} />
      </Card>

      <Card>
        <CardHeader title="History" />
        <ol className="space-y-3 px-5 pb-5">
          {v.history.map((h, i) => (
            <li key={i} className="flex gap-3 text-sm">
              <span className="mt-1.5 h-2 w-2 flex-none rounded-full bg-secondary" />
              <div>
                <p><StatusBadge status={h.to} />{h.new_date && h.old_date && <span className="ml-2 text-ink-muted">{date(h.old_date)} → {date(h.new_date)}</span>}</p>
                {h.reason && <p className="mt-0.5">{h.reason}</p>}
                <p className="text-xs text-ink-muted">{h.by ?? 'System'} · {new Date(h.at).toLocaleString('en-IN')}</p>
              </div>
            </li>
          ))}
        </ol>
      </Card>

      {assign && <AssignModal visitIds={[v.id]} date={v.scheduled_date} current={v.technician_id} onClose={() => setAssign(false)} onDone={refresh} />}
      {resched && <RescheduleModal visitId={v.id} date={v.scheduled_date} time={v.scheduled_time} onClose={() => setResched(false)} onDone={refresh} />}
      <ReasonModal open={cancel} title={`Cancel ${v.visit_no}?`} confirmLabel="Cancel visit" loading={act.isPending} onClose={() => setCancel(false)} onConfirm={(reason) => act.mutate({ path: 'cancel', body: { reason } })} />
    </div>
  );
}

function Row({ label: l, children }: { label: string; children?: ReactNode }) {
  return <div className="grid grid-cols-[8rem_1fr] gap-2 py-2 text-sm"><dt className="text-ink-muted">{l}</dt><dd className="font-medium">{children || '—'}</dd></div>;
}

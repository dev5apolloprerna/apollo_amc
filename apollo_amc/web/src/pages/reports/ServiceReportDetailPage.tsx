import { useState, type ReactNode } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useParams } from 'react-router-dom';
import { ArrowLeft, CheckCircle2, Download } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Badge, Button, Card, CardHeader, Skeleton } from '@/components/ui';
import { AuthImage } from '@/components/data/AuthImage';
import { DataTable } from '@/components/data/DataTable';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCompanyAuth } from '@/context/AuthContext';
import { useCanWrite } from '@/hooks/useWritable';
import { companyApi, toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { ReportDetail } from '@/types/service';
import { downloadFile } from '@/utils/download';
import { cn } from '@/utils/cn';
import { date, label, money } from '@/utils/format';

export default function ServiceReportDetailPage() {
  const { id } = useParams();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const canApprove = useCanWrite('service_reports.approve');
  const [pdf, setPdf] = useState(false);
  const q = useQuery({ queryKey: ['service-report', id], queryFn: () => fetchOne<ReportDetail>(`/service-reports/${id}`) });
  const approve = useMutation({
    mutationFn: () => send('post', `/service-reports/${id}/approve`),
    onSuccess: (r) => { toast.success(r.message); void q.refetch(); void qc.invalidateQueries({ queryKey: ['service-reports'] }); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  const r = q.data;
  if (!r) return <Skeleton className="h-96" />;
  const v = r.visit;
  const groups = r.answers.reduce<Record<string, ReportDetail['answers']>>((m, a) => { (m[a.checklist] ??= []).push(a); return m; }, {});
  const chargeable = r.parts.filter((p) => p.is_chargeable && p.unit_price != null).reduce((s, p) => s + p.quantity * (p.unit_price ?? 0), 0);

  return (
    <div className="space-y-6">
      <div>
        <Link to={can('technicians.view') ? '/service-reports' : '/technician/dashboard'} className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Back</Link>
        <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight">{r.report_no} <StatusBadge status={r.status} /></h1>
            <p className="mt-1 text-sm text-ink-muted">
              <Link className="text-secondary hover:underline" to={`/visits/${v.id}`}>{v.visit_no}</Link> · {label(v.kind)} · {v.customer?.name}
              {v.completed_at && ` · ${new Date(v.completed_at).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' })}`}
            </p>
          </div>
          <div className="flex gap-2">
            {can('service_reports.print') && <Button variant="outline" loading={pdf} onClick={async () => { setPdf(true); await downloadFile(companyApi, `/service-reports/${r.id}/pdf`, `${r.report_no.replace(/\//g, '-')}.pdf`); setPdf(false); }}><Download className="h-4 w-4" /> PDF</Button>}
            {canApprove && r.status !== 'approved' && <Button loading={approve.isPending} onClick={() => approve.mutate()}><CheckCircle2 className="h-4 w-4" /> Approve</Button>}
          </div>
        </div>
      </div>
      {r.status === 'approved' && <Alert tone="success">Approved by {r.approved_by} on {r.approved_at && new Date(r.approved_at).toLocaleDateString('en-IN')}.</Alert>}
      {v.follow_up_required && <Alert tone="warning">The technician says another visit is needed.</Alert>}

      <div className="grid gap-6 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader title="Work" />
          <dl className="divide-y divide-border px-5 pb-3">
            <Row label="Work performed"><span className="whitespace-pre-line">{r.work_performed}</span></Row>
            <Row label="Findings"><span className="whitespace-pre-line">{r.findings}</span></Row>
            <Row label="Recommendations"><span className="whitespace-pre-line">{r.recommendations}</span></Row>
            <Row label="Next service">{r.next_service_date && date(r.next_service_date)}</Row>
            {v.complaint && <Row label="Complaint"><Link className="text-secondary hover:underline" to={`/complaints/${v.complaint.id}`}>{v.complaint.complaint_no}</Link> — {v.complaint.description}</Row>}
          </dl>
        </Card>
        <Card>
          <CardHeader title="Sign-off" />
          <dl className="divide-y divide-border px-5 pb-3">
            <Row label="Technician">{r.technician?.name}</Row>
            <Row label="Time on site">{v.duration_minutes != null && `${v.duration_minutes} min`}</Row>
            <Row label="Customer">{r.signature ? <>{r.signature.name}{r.signature.designation ? `, ${r.signature.designation}` : ''}</> : r.acknowledgment_method === 'verbal' ? `Verbal${r.acknowledged_by_name ? ` (${r.acknowledged_by_name})` : ''}` : 'Not signed'}</Row>
          </dl>
          {r.signature && <div className="px-5 pb-5"><AuthImage path={`/service-reports/${r.id}/files/signature`} alt="Customer signature" className="h-24 w-full rounded-lg border border-border bg-white object-contain" /></div>}
        </Card>
      </div>

      {(Object.entries(groups) as [string, ReportDetail['answers']][]).map(([name, rows]) => (
        <Card key={name}>
          <CardHeader title={name} description={`${rows.filter((x) => x.flag).length} item(s) need attention`} />
          <DataTable rows={rows} rowKey={(x) => `${name}-${x.question}`}
            columns={[
              { key: 'q', header: 'Check', render: (x) => x.question },
              { key: 'a', header: 'Result', render: (x) => <span className={cn('font-semibold capitalize', x.flag && 'text-danger')}>{x.answer ?? '—'}{x.unit && x.answer && x.answer !== 'N/A' ? ` ${x.unit}` : ''}</span> },
              { key: 'r', header: 'Remarks', render: (x) => x.remarks ?? '' },
            ]} />
        </Card>
      ))}

      {r.parts.length > 0 && (
        <Card>
          <CardHeader title="Parts used" description={chargeable > 0 ? `Chargeable: ${money(chargeable)}` : undefined} />
          <DataTable rows={r.parts} rowKey={(p) => `${p.part_name}-${p.part_code}-${p.quantity}`}
            columns={[
              { key: 'n', header: 'Part', render: (p) => <>{p.part_name}{p.part_code && <p className="text-xs text-ink-muted">{p.part_code}</p>}</> },
              { key: 'q', header: 'Qty', render: (p) => `${p.quantity} ${p.unit ?? ''}` },
              { key: 'c', header: 'Billing', render: (p) => (p.is_chargeable ? <Badge tone="warning">Chargeable</Badge> : <Badge tone="success">Covered</Badge>) },
              { key: 'p', header: 'Rate', align: 'right', render: (p) => (p.unit_price != null ? money(p.unit_price) : '—') },
            ]} />
        </Card>
      )}

      {r.photos.length > 0 && (
        <Card>
          <CardHeader title="Photos" />
          <div className="grid grid-cols-2 gap-3 px-5 pb-5 sm:grid-cols-4">
            {r.photos.map((p) => (
              <div key={p.id}>
                <AuthImage path={`/service-reports/${r.id}/files/photo/${p.id}`} alt={`${p.type} photo`} className="h-36 w-full rounded-lg" />
                <p className="mt-1 text-xs font-semibold uppercase text-ink-muted">{p.type}</p>
              </div>
            ))}
          </div>
        </Card>
      )}

      <Card>
        <CardHeader title="Equipment serviced" />
        <DataTable rows={v.equipment} rowKey={(e) => e.id}
          columns={[
            { key: 'n', header: 'Equipment', render: (e) => <><p className="font-semibold">{e.name}</p><p className="text-xs text-ink-muted">{e.asset_code}</p></> },
            { key: 'c', header: 'Type', render: (e) => e.category ?? '—' },
            { key: 's', header: 'Serial no.', render: (e) => e.serial_no ?? '—' },
          ]} />
      </Card>
    </div>
  );
}

function Row({ label: l, children }: { label: string; children?: ReactNode }) {
  return <div className="grid grid-cols-[9rem_1fr] gap-2 py-2 text-sm"><dt className="text-ink-muted">{l}</dt><dd className="font-medium">{children || '—'}</dd></div>;
}

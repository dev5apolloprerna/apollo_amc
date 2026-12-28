import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { FileCheck2 } from 'lucide-react';
import { Badge, Card } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useListParams } from '@/hooks/useListParams';
import { fetchList } from '@/services/resources';
import type { ReportRow } from '@/types/service';
import { label } from '@/utils/format';

export default function ServiceReportsPage() {
  const nav = useNavigate();
  const lp = useListParams();
  const list = useQuery({ queryKey: ['service-reports', lp.params, lp.page], queryFn: () => fetchList<ReportRow>('/service-reports', { ...lp.params, page: lp.page }), placeholderData: keepPreviousData });
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Service reports</h1>
        <p className="mt-1 text-sm text-ink-muted">Submitted by technicians when a visit is completed. Review and approve them here.</p>
      </div>
      <Card>
        <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Report no., visit no. or customer…"
          filters={<FilterSelect label="Status" value={lp.get('status')} onChange={(v) => lp.set('status', v)} options={[{ value: 'submitted', label: 'Waiting for approval' }, { value: 'approved', label: 'Approved' }]} />} />
        <DataTable rows={list.data?.items} loading={list.isLoading} rowKey={(r) => r.id} onRowClick={(r) => nav(`/service-reports/${r.id}`)} emptyIcon={FileCheck2} emptyTitle="No reports yet"
          columns={[
            { key: 'no', header: 'Report', render: (r) => <><p className="font-semibold">{r.report_no}</p><p className="text-xs text-ink-muted">{new Date(r.created_at).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' })}</p></> },
            { key: 'visit', header: 'Visit', render: (r) => <>{r.visit_no}<p className="text-xs text-ink-muted">{label(r.kind)}</p></> },
            { key: 'customer', header: 'Customer', render: (r) => r.customer?.name ?? '—' },
            { key: 'tech', header: 'Technician', render: (r) => r.technician ?? '—' },
            { key: 'flags', header: '', render: (r) => <div className="flex flex-wrap gap-1">{r.signed && <Badge tone="success">Signed</Badge>}{r.follow_up_required && <Badge tone="warning">Follow-up</Badge>}</div> },
            { key: 'status', header: 'Status', render: (r) => <StatusBadge status={r.status} /> },
          ]} />
        {list.data && list.data.pagination.total > 0 && <Pagination meta={list.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
      </Card>
    </div>
  );
}

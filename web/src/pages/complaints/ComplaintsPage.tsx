import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { Headset, Plus } from 'lucide-react';
import { Badge, Button, Card } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { SlaBadge } from '@/components/service/SlaBadge';
import { useCompanyAuth } from '@/context/AuthContext';
import { useListParams } from '@/hooks/useListParams';
import { useCanWrite } from '@/hooks/useWritable';
import { fetchList, fetchOne } from '@/services/resources';
import { PRIORITIES, SOURCES, type ComplaintRow, type Technician } from '@/types/service';
import { label } from '@/utils/format';

export default function ComplaintsPage() {
  const nav = useNavigate();
  const { can } = useCompanyAuth();
  const lp = useListParams({ status: 'open' });
  const canCreate = useCanWrite('complaints.create');
  const list = useQuery({ queryKey: ['complaints', lp.params, lp.page], queryFn: () => fetchList<ComplaintRow>('/complaints', { ...lp.params, page: lp.page }), placeholderData: keepPreviousData });
  const techs = useQuery({ queryKey: ['tech-workload', ''], queryFn: () => fetchOne<Technician[]>('/technicians/workload'), enabled: can('technicians.view') });

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Complaints</h1>
          <p className="mt-1 text-sm text-ink-muted">Breakdown calls with AMC/warranty check and response deadlines. Most urgent first.</p>
        </div>
        {canCreate && <Button onClick={() => nav('/complaints/new')}><Plus className="h-4 w-4" /> New complaint</Button>}
      </div>
      <Card>
        <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Complaint no., customer, phone, text…"
          filters={<>
            <FilterSelect label="Status" value={lp.get('status')} onChange={(v) => lp.set('status', v)} options={[{ value: 'open', label: 'Open' }, { value: 'resolved', label: 'Resolved (not closed)' },
              ...['received', 'technician_assigned', 'in_progress', 'waiting_for_parts', 'waiting_for_customer', 'closed', 'cancelled'].map((s) => ({ value: s, label: label(s) }))]} />
            <FilterSelect label="Priority" value={lp.get('priority')} onChange={(v) => lp.set('priority', v)} options={PRIORITIES} />
            <FilterSelect label="Deadline" value={lp.get('sla')} onChange={(v) => lp.set('sla', v)} options={[{ value: 'breached', label: 'Overdue' }]} />
            <FilterSelect label="Source" value={lp.get('source')} onChange={(v) => lp.set('source', v)} options={SOURCES} />
            {(techs.data ?? []).length > 0 && <FilterSelect label="Technician" value={lp.get('technician_id')} onChange={(v) => lp.set('technician_id', v)} options={(techs.data ?? []).map((t) => ({ value: String(t.user_id), label: t.name }))} />}
            <label className="flex items-center gap-1.5 text-sm"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={lp.get('unassigned') === '1'} onChange={(e) => lp.set('unassigned', e.target.checked ? '1' : '')} /> Unassigned</label>
          </>} />
        <DataTable rows={list.data?.items} loading={list.isLoading} rowKey={(c) => c.id} onRowClick={(c) => nav(`/complaints/${c.id}`)} emptyIcon={Headset} emptyTitle="No complaints found"
          columns={[
            { key: 'no', header: 'Complaint', render: (c) => <><p className="font-semibold">{c.complaint_no}</p><p className="text-xs text-ink-muted">{new Date(c.reported_at).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' })} · {label(c.source)}</p></> },
            { key: 'customer', header: 'Customer / equipment', render: (c) => <>{c.customer_name}<p className="text-xs text-ink-muted">{c.equipment_name ?? c.location_name ?? '—'}</p></> },
            { key: 'desc', header: 'Problem', className: 'max-w-xs', render: (c) => <p className="line-clamp-2">{c.description}</p> },
            { key: 'priority', header: 'Priority', render: (c) => <StatusBadge status={c.priority} /> },
            { key: 'cov', header: 'Coverage', render: (c) => c.amc_coverage === 'covered' ? <Badge tone="success">AMC</Badge> : c.warranty_coverage === 'covered' ? <Badge tone="teal">Warranty</Badge> : c.is_chargeable ? <Badge tone="warning">Chargeable</Badge> : <StatusBadge status={c.amc_coverage} /> },
            { key: 'tech', header: 'Technician', render: (c) => c.technician_name ?? <Badge tone="warning">Unassigned</Badge> },
            { key: 'sla', header: 'Respond by', render: (c) => <SlaBadge sla={c.sla} due={c.expected_resolution_at} /> },
            { key: 'status', header: 'Status', render: (c) => <StatusBadge status={c.status} /> },
          ]} />
        {list.data && list.data.pagination.total > 0 && <Pagination meta={list.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
      </Card>
    </div>
  );
}

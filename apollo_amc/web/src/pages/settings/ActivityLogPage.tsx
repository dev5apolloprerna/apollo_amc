import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { History } from 'lucide-react';
import { Card } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { useListParams } from '@/hooks/useListParams';
import { fetchList, fetchOne } from '@/services/resources';
import { label } from '@/utils/format';

interface Row { id: number; action: string; area: string; actor: string; record: string | null; changes: string | null; ip: string | null; created_at: string }
const AREAS = ['auth', 'customer', 'equipment', 'amc', 'visit', 'complaint', 'service_report', 'quotation', 'invoice', 'payment', 'renewal', 'role', 'employee', 'company'];

/** Read-only audit trail of changes made in the company account. */
export default function ActivityLogPage() {
  const lp = useListParams();
  const q = useQuery({ queryKey: ['activity-log', lp.params, lp.page], queryFn: () => fetchList<Row>('/activity-log', { ...lp.params, page: lp.page }), placeholderData: keepPreviousData });
  const staff = useQuery({ queryKey: ['employee-options'], queryFn: () => fetchOne<{ user_id: number; name: string }[]>('/employees/options') });
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Activity log</h1>
        <p className="mt-1 text-sm text-ink-muted">Who changed what, and when. Entries cannot be edited or deleted.</p>
      </div>
      <Card>
        <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Action or record…"
          filters={<>
            <FilterSelect label="Area" value={lp.get('area')} onChange={(v) => lp.set('area', v)} options={AREAS.map((a) => ({ value: a, label: label(a) }))} />
            <FilterSelect label="Person" value={lp.get('user_id')} onChange={(v) => lp.set('user_id', v)} options={(staff.data ?? []).map((u) => ({ value: String(u.user_id), label: u.name }))} />
            <input type="date" aria-label="From" className="field-input w-auto py-2" value={lp.get('from')} onChange={(e) => lp.set('from', e.target.value)} />
            <input type="date" aria-label="To" className="field-input w-auto py-2" value={lp.get('to')} onChange={(e) => lp.set('to', e.target.value)} />
          </>} />
        <DataTable rows={q.data?.items} loading={q.isLoading} rowKey={(r) => r.id} emptyIcon={History} emptyTitle="No activity found"
          columns={[
            { key: 'w', header: 'When', render: (r) => new Date(r.created_at).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' }) },
            { key: 'a', header: 'Who', render: (r) => <>{r.actor}{r.ip && <p className="text-xs text-ink-muted">{r.ip}</p>}</> },
            { key: 'x', header: 'What', render: (r) => <><p className="font-semibold">{label(r.action.replace(/\./g, ' '))}</p>{r.record && <p className="text-xs text-ink-muted">{r.record}</p>}</> },
            { key: 'c', header: 'Details', className: 'max-w-md', render: (r) => <span className="text-xs text-ink-muted">{r.changes ?? ''}</span> },
          ]} />
        {q.data && q.data.pagination.total > 0 && <Pagination meta={q.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
      </Card>
    </div>
  );
}

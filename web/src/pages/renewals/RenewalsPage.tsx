import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { RefreshCcw } from 'lucide-react';
import { Badge, Card } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useListParams } from '@/hooks/useListParams';
import { fetchList, fetchOne } from '@/services/resources';
import { RENEWAL_STATUSES, type RenewalRow } from '@/types/commercial';
import { cn } from '@/utils/cn';
import { date, money } from '@/utils/format';

interface Summary { by_status: Record<string, number>; open: number; open_value: number; follow_ups_due: number; renewed: number; lost: number }

export default function RenewalsPage() {
  const nav = useNavigate();
  const lp = useListParams({ status: 'open' });
  const summary = useQuery({ queryKey: ['renewals', 'summary'], queryFn: () => fetchOne<Summary>('/renewals/summary') });
  const list = useQuery({ queryKey: ['renewals', lp.params, lp.page], queryFn: () => fetchList<RenewalRow>('/renewals', { ...lp.params, page: lp.page }), placeholderData: keepPreviousData });
  const s = summary.data;
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Renewals</h1>
        <p className="mt-1 text-sm text-ink-muted">Contracts ending in the next 90 days appear here automatically. Follow up, send a renewal quotation, then renew.</p>
      </div>
      <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <Tile l="Open renewals" v={s?.open ?? '—'} sub={s ? `${money(s.open_value)} in pipeline` : ''} onClick={() => lp.set('status', 'open')} />
        <Tile l="Follow-ups due" v={s?.follow_ups_due ?? '—'} danger={(s?.follow_ups_due ?? 0) > 0} onClick={() => { lp.set('follow_up', 'due'); }} />
        <Tile l="Renewed" v={s?.renewed ?? '—'} onClick={() => lp.set('status', 'renewed')} />
        <Tile l="Lost / declined" v={s?.lost ?? '—'} onClick={() => lp.set('status', 'lost')} />
      </div>
      <Card>
        <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Contract no. or customer…"
          filters={<>
            <FilterSelect label="Status" value={lp.get('status')} onChange={(v) => lp.set('status', v)} options={[{ value: 'open', label: 'Open' }, ...RENEWAL_STATUSES]} />
            <FilterSelect label="Ending" value={lp.get('ending_within')} onChange={(v) => lp.set('ending_within', v)} options={[{ value: '30', label: 'Within 30 days' }, { value: '60', label: 'Within 60 days' }]} />
            <FilterSelect label="Follow-up" value={lp.get('follow_up')} onChange={(v) => lp.set('follow_up', v)} options={[{ value: 'due', label: 'Due today or earlier' }]} />
            <label className="flex items-center gap-1.5 text-sm"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={lp.get('mine') === '1'} onChange={(e) => lp.set('mine', e.target.checked ? '1' : '')} /> Mine</label>
          </>} />
        <DataTable rows={list.data?.items} loading={list.isLoading} rowKey={(r) => r.id} onRowClick={(r) => nav(`/renewals/${r.id}`)} emptyIcon={RefreshCcw} emptyTitle="Nothing to renew right now"
          columns={[
            { key: 'c', header: 'Customer / contract', render: (r) => <><p className="font-semibold">{r.customer_name}</p><p className="text-xs text-ink-muted">{r.contract_no}</p></> },
            { key: 'e', header: 'Ends', render: (r) => <>{date(r.end_date)}{r.days_left != null && <p className={cn('text-xs', r.days_left < 0 ? 'font-semibold text-danger' : r.days_left <= 15 ? 'font-semibold text-warning' : 'text-ink-muted')}>{r.days_left < 0 ? `ended ${-r.days_left} days ago` : `${r.days_left} days left`}</p>}</> },
            { key: 'v', header: 'Value', align: 'right', render: (r) => <>{money(r.proposed_value ?? r.current_value)}{r.proposed_value && <p className="text-xs text-ink-muted">was {money(r.current_value)}</p>}</> },
            { key: 'o', header: 'Owner', render: (r) => r.assigned_user ?? <Badge tone="warning">Unassigned</Badge> },
            { key: 'f', header: 'Next follow-up', render: (r) => r.next_follow_up_date ? <span className={r.follow_up_due ? 'font-semibold text-danger' : ''}>{date(r.next_follow_up_date)}</span> : '—' },
            { key: 's', header: 'Status', render: (r) => <><StatusBadge status={r.status} />{r.quotation && <p className="mt-1 text-xs text-ink-muted">{r.quotation.quotation_no}</p>}</> },
          ]} />
        {list.data && list.data.pagination.total > 0 && <Pagination meta={list.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
      </Card>
    </div>
  );
}

function Tile({ l, v, sub, danger, onClick }: { l: string; v: string | number; sub?: string; danger?: boolean; onClick: () => void }) {
  return (
    <button type="button" onClick={onClick} className="text-left">
      <Card className="h-full p-4 hover:shadow-pop"><p className="text-xs font-semibold uppercase tracking-wide text-ink-muted">{l}</p>
        <p className={cn('mt-1 text-2xl font-bold', danger && 'text-danger')}>{v}</p>{sub && <p className="text-xs text-ink-muted">{sub}</p>}</Card>
    </button>
  );
}

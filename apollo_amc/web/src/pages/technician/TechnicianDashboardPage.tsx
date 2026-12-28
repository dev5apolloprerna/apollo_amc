import { useQuery } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { CalendarCheck, ChevronRight, MapPin } from 'lucide-react';
import { Card, CardHeader, EmptyState, Skeleton } from '@/components/ui';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCompanyAuth } from '@/context/AuthContext';
import { fetchList, fetchOne } from '@/services/resources';
import type { VisitRow } from '@/types/service';
import { cn } from '@/utils/cn';
import { date, label } from '@/utils/format';

interface Summary { today: number; today_done: number; in_progress: number; overdue: number; upcoming_7: number; completed_month: number }

/** Technician home: today's jobs first, then overdue and the next 7 days. */
export default function TechnicianDashboardPage() {
  const { me } = useCompanyAuth();
  const todayLabel = new Intl.DateTimeFormat('en-IN', { weekday: 'long', day: 'numeric', month: 'long', timeZone: me?.company.timezone }).format(new Date());
  const summary = useQuery({ queryKey: ['tech-summary'], queryFn: () => fetchOne<Summary>('/technician/summary'), refetchInterval: 120_000 });
  const today = useQuery({ queryKey: ['service-visits', 'mine-today'], queryFn: () => fetchList<VisitRow>('/service-visits', { mine: 1, date: 'today', per_page: 50 }) });
  const active = useQuery({ queryKey: ['service-visits', 'mine-active'], queryFn: () => fetchList<VisitRow>('/service-visits', { mine: 1, status: 'in_progress', per_page: 20 }) });
  const overdue = useQuery({ queryKey: ['service-visits', 'mine-overdue'], queryFn: () => fetchList<VisitRow>('/service-visits', { mine: 1, status: 'overdue', per_page: 20 }) });
  const upcoming = useQuery({ queryKey: ['service-visits', 'mine-upcoming'], queryFn: () => fetchList<VisitRow>('/service-visits', { mine: 1, status: 'open', date: 'upcoming', per_page: 10 }) });
  const s = summary.data;
  const inProgressNotToday = (active.data?.items ?? []).filter((v) => !(today.data?.items ?? []).some((t) => t.id === v.id));

  return (
    <div className="mx-auto max-w-3xl space-y-5">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">My jobs</h1>
        <p className="mt-1 text-sm text-ink-muted">{todayLabel} · {me?.company.name}</p>
      </div>
      <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <Tile label="Today" value={s ? `${s.today_done}/${s.today}` : '—'} />
        <Tile label="Overdue" value={s?.overdue ?? '—'} danger={(s?.overdue ?? 0) > 0} />
        <Tile label="Next 7 days" value={s?.upcoming_7 ?? '—'} />
        <Tile label="Done this month" value={s?.completed_month ?? '—'} />
      </div>
      {inProgressNotToday.length > 0 && <JobList title="In progress" rows={inProgressNotToday} />}
      {today.isLoading ? <Skeleton className="h-40" /> : (today.data?.items.length ?? 0) > 0 ? <JobList title="Today" rows={today.data!.items} /> : (
        <Card><CardHeader title="Today" /><EmptyState icon={CalendarCheck} title="No jobs today" description="New assignments will appear here." /></Card>
      )}
      {(overdue.data?.items.length ?? 0) > 0 && <JobList title="Overdue" rows={overdue.data!.items} danger />}
      {(upcoming.data?.items.length ?? 0) > 0 && <JobList title="Coming up" rows={upcoming.data!.items} />}
    </div>
  );
}

function Tile({ label: l, value, danger }: { label: string; value: string | number; danger?: boolean }) {
  return <Card className="p-3"><p className="text-xs font-semibold uppercase tracking-wide text-ink-muted">{l}</p><p className={cn('mt-0.5 text-2xl font-bold', danger && 'text-danger')}>{value}</p></Card>;
}

function JobList({ title, rows, danger }: { title: string; rows: VisitRow[]; danger?: boolean }) {
  return (
    <Card>
      <CardHeader title={<span className={cn(danger && 'text-danger')}>{title} ({rows.length})</span>} />
      <ul className="divide-y divide-border">
        {rows.map((v) => (
          <li key={v.id}>
            <Link to={v.status === 'completed' ? `/visits/${v.id}` : `/technician/jobs/${v.id}`} className="flex items-center gap-3 px-4 py-3 hover:bg-background">
              <div className="w-14 flex-none text-center">
                <p className="text-sm font-bold">{v.scheduled_time ?? '—'}</p>
                <p className="text-[11px] text-ink-muted">{date(v.scheduled_date)}</p>
              </div>
              <div className="min-w-0 flex-1">
                <p className="truncate font-semibold">{v.customer?.name}</p>
                <p className="flex items-center gap-1 truncate text-xs text-ink-muted"><MapPin className="h-3 w-3 flex-none" />{v.location_name ?? '—'}</p>
                <p className="mt-1 flex flex-wrap gap-1"><StatusBadge status={v.status} /><span className="text-xs text-ink-muted">{label(v.kind)}{v.complaint_no ? ` · ${v.complaint_no}` : ''}</span>{v.priority && <StatusBadge status={v.priority} />}</p>
              </div>
              <ChevronRight className="h-5 w-5 flex-none text-ink-subtle" />
            </Link>
          </li>
        ))}
      </ul>
    </Card>
  );
}

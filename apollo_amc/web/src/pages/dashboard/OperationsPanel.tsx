import { useQuery } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { AlertTriangle, CalendarCheck, FileSignature, Headset, Wrench } from 'lucide-react';
import { Card, CardHeader, EmptyState, Skeleton } from '@/components/ui';
import { StatusBadge } from '@/components/data/StatusBadge';
import { SlaBadge } from '@/components/service/SlaBadge';
import { fetchOne } from '@/services/resources';
import type { VisitRow } from '@/types/service';
import { cn } from '@/utils/cn';

interface Ops {
  kpis: Record<'visits_today' | 'visits_done_today' | 'visits_overdue' | 'visits_unassigned' | 'complaints_open' | 'complaints_unassigned' | 'complaints_breached' | 'contracts_active' | 'contracts_expiring_30' | 'equipment_total', number>;
  today: VisitRow[];
  urgent_complaints: { id: number; complaint_no: string; priority: string; status: string; customer: string | null; technician: string | null; description: string; expected_resolution_at: string | null; sla: string }[];
}

/** Live operations figures from /dashboard/operations (no sample data). */
export function OperationsPanel() {
  const q = useQuery({ queryKey: ['ops-dashboard'], queryFn: () => fetchOne<Ops>('/dashboard/operations'), refetchInterval: 120_000 });
  if (!q.data) return <Skeleton className="h-72" />;
  const k = q.data.kpis;
  return (
    <div className="space-y-6">
      <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <Kpi to="/visits?date=today&status=" icon={CalendarCheck} label="Visits today" value={`${k.visits_done_today}/${k.visits_today}`} sub="completed" />
        <Kpi to="/visits?status=overdue" icon={AlertTriangle} label="Overdue visits" value={k.visits_overdue} danger={k.visits_overdue > 0} sub={`${k.visits_unassigned} unassigned this week`} />
        <Kpi to="/complaints?status=open" icon={Headset} label="Open complaints" value={k.complaints_open} danger={k.complaints_breached > 0} sub={`${k.complaints_breached} past deadline · ${k.complaints_unassigned} unassigned`} />
        <Kpi to="/amc-contracts?status=current" icon={FileSignature} label="Active AMCs" value={k.contracts_active} sub={`${k.contracts_expiring_30} ending in 30 days`} />
      </div>
      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader title="Today's visits" actions={<Link to="/visits?view=calendar" className="text-sm font-semibold text-secondary hover:underline">Calendar →</Link>} />
          {q.data.today.length === 0 ? <EmptyState icon={Wrench} title="No visits today" /> : (
            <ul className="divide-y divide-border">
              {q.data.today.map((v) => (
                <li key={v.id}><Link to={`/visits/${v.id}`} className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-background">
                  <div className="min-w-0"><p className="truncate font-semibold">{v.scheduled_time ? `${v.scheduled_time} · ` : ''}{v.customer?.name}</p><p className="truncate text-xs text-ink-muted">{v.visit_no} · {v.technician_name ?? 'Unassigned'}</p></div>
                  <StatusBadge status={v.status} />
                </Link></li>
              ))}
            </ul>
          )}
        </Card>
        <Card>
          <CardHeader title="Urgent complaints" actions={<Link to="/complaints" className="text-sm font-semibold text-secondary hover:underline">All →</Link>} />
          {q.data.urgent_complaints.length === 0 ? <EmptyState icon={Headset} title="No open complaints" /> : (
            <ul className="divide-y divide-border">
              {q.data.urgent_complaints.map((c) => (
                <li key={c.id}><Link to={`/complaints/${c.id}`} className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-background">
                  <div className="min-w-0"><p className="truncate font-semibold">{c.customer} <StatusBadge status={c.priority} /></p><p className="truncate text-xs text-ink-muted">{c.complaint_no} · {c.description}</p></div>
                  <SlaBadge sla={c.sla} due={c.expected_resolution_at} />
                </Link></li>
              ))}
            </ul>
          )}
        </Card>
      </div>
    </div>
  );
}

function Kpi({ to, icon: Icon, label, value, sub, danger }: { to: string; icon: typeof Wrench; label: string; value: string | number; sub?: string; danger?: boolean }) {
  return (
    <Link to={to}><Card className="h-full p-4 hover:shadow-pop">
      <div className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-ink-muted"><Icon className="h-4 w-4" />{label}</div>
      <p className={cn('mt-1 text-2xl font-bold', danger && 'text-danger')}>{value}</p>
      {sub && <p className="mt-0.5 text-xs text-ink-muted">{sub}</p>}
    </Card></Link>
  );
}

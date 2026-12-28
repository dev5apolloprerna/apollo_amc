import { Badge } from '@/components/ui';

/** Response deadline as "2h 10m left" / "overdue by 3h". */
export function SlaBadge({ sla, due }: { sla: string; due: string | null }) {
  if (!due || sla === 'none') return <span className="text-ink-subtle">—</span>;
  const mins = Math.round((new Date(due).getTime() - Date.now()) / 60000);
  const fmt = (m: number) => { const a = Math.abs(m); const d = Math.floor(a / 1440); const h = Math.floor((a % 1440) / 60); const mm = a % 60; return d ? `${d}d ${h}h` : h ? `${h}h ${mm}m` : `${mm}m`; };
  if (sla === 'met') return <Badge tone="success">Met</Badge>;
  if (sla === 'missed') return <Badge tone="danger">Missed</Badge>;
  if (sla === 'breached') return <Badge tone="danger">Overdue {fmt(mins)}</Badge>;
  return <Badge tone={sla === 'due_soon' ? 'warning' : 'success'}>{fmt(mins)} left</Badge>;
}

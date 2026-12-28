import { Building2, ShieldCheck, UserCog } from 'lucide-react';
import { Link } from 'react-router-dom';
import { Card, CardHeader, EmptyState } from '@/components/ui';
import { useCompanyAuth } from '@/context/AuthContext';
import { OperationsPanel } from './OperationsPanel';

/**
 * Phase 1: workspace landing. KPI cards and charts are added in Phase 5 and are
 * always fed by the dashboard API — no sample numbers are shown here.
 */
export default function DashboardPage() {
  const { me, can } = useCompanyAuth();
  if (!me) return null;
  const hour = Number(new Intl.DateTimeFormat('en-GB', { hour: 'numeric', hourCycle: 'h23', timeZone: me.company.timezone }).format(new Date()));
  const greeting = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">{greeting}, {me.user.name.split(' ')[0]}</h1>
        <p className="mt-1 text-sm text-ink-muted">{me.company.name}</p>
      </div>

      <div className="grid gap-4 sm:grid-cols-3">
        <InfoTile icon={Building2} label="Company" value={me.company.name} />
        <InfoTile icon={UserCog} label="Your role" value={me.roles.map((r) => r.replace(/_/g, ' ')).join(', ') || '—'} />
        <InfoTile icon={ShieldCheck} label="Permissions" value={`${me.permissions.length} granted`} />
      </div>

      {can('service_visits.view') && can('complaints.view') && <OperationsPanel />}

      <Card>
        <CardHeader title="Business overview" />
        <EmptyState
          icon={Building2}
          title="More insights coming"
          description="Revenue, renewal and trend charts arrive with reporting (Phase 5)."
          action={can('roles.view') ? <Link to="/settings/roles" className="text-sm font-semibold text-secondary hover:underline">Set up team roles →</Link> : undefined}
        />
      </Card>
    </div>
  );
}

function InfoTile({ icon: Icon, label, value }: { icon: typeof Building2; label: string; value: string }) {
  return (
    <Card className="flex items-center gap-4 p-5">
      <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-secondary-soft text-secondary"><Icon className="h-5 w-5" /></span>
      <div className="min-w-0">
        <p className="text-xs font-medium uppercase tracking-wide text-ink-subtle">{label}</p>
        <p className="truncate font-semibold capitalize text-ink">{value}</p>
      </div>
    </Card>
  );
}

import { useState, type ReactElement, type ReactNode } from 'react';
import { useNavigate } from 'react-router-dom';
import { keepPreviousData, useQuery } from '@tanstack/react-query';
import {
  Area, AreaChart, Bar, BarChart, CartesianGrid, Cell, Legend, Line, LineChart, Pie, PieChart,
  ResponsiveContainer, Tooltip, XAxis, YAxis,
} from 'recharts';
import {
  AlertOctagon, Building2, CalendarClock, CircleDollarSign, Clock, IndianRupee, PauseCircle, Percent, RefreshCw,
  Sparkles, TrendingUp, UserPlus, type LucideIcon,
} from 'lucide-react';
import { Alert, Card, CardHeader, EmptyState, Skeleton } from '@/components/ui';
import { useAdminAuth } from '@/context/AuthContext';
import { adminApi, toApiError, unwrap } from '@/services/api';
import type { DashboardData } from '@/types/admin';
import { cn } from '@/utils/cn';
import { money, moneyCompact } from '@/utils/format';
import { chartPalette, color } from '@/theme/colors';
import { iconTones } from '@/theme/ui';

/** Chart colours come from src/theme/tokens.css. */
const themeColors = () => ({
  primary: color('primary'), secondary: color('secondary'), success: color('success'), warning: color('warning'),
  danger: color('danger'), border: color('border'), chart4: color('chart-4'), chart8: color('chart-8'),
});


const RANGES = [
  { key: 'today', label: 'Today' }, { key: 'week', label: 'This week' }, { key: 'month', label: 'This month' },
  { key: 'last_month', label: 'Last month' }, { key: 'fy', label: 'This FY' }, { key: 'custom', label: 'Custom' },
];
const tooltipStyle = { borderRadius: 10, border: '1px solid rgb(226 231 240)', boxShadow: '0 8px 24px rgb(23 32 51 / 0.12)', fontSize: 12 };

export default function AdminDashboardPage() {
  const COLORS = chartPalette();
  const C = themeColors();
  const { me } = useAdminAuth();
  const navigate = useNavigate();
  const [range, setRange] = useState('month');
  const [from, setFrom] = useState('');
  const [to, setTo] = useState('');
  const [industry, setIndustry] = useState('');
  const [plan, setPlan] = useState('');

  const q = useQuery({
    queryKey: ['admin-dashboard', range, from, to, industry, plan],
    queryFn: () => unwrap<DashboardData>(adminApi.get('/admin/dashboard', {
      params: { range, from: range === 'custom' ? from || undefined : undefined, to: range === 'custom' ? to || undefined : undefined, industry: industry || undefined, plan: plan || undefined },
    })),
    placeholderData: keepPreviousData,
    enabled: range !== 'custom' || (Boolean(from) && Boolean(to)),
  });

  const d = q.data;
  const go = (state: string) => navigate(`/admin/companies?state=${state}`);
  const payments = (status: string) => navigate(`/admin/payments?status=${status}&range=${range}${range === 'custom' ? `&from=${from}&to=${to}` : ''}`);

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Platform overview</h1>
          <p className="mt-1 text-sm text-ink-muted">Signed in as {me?.admin.email}{d ? ` · ${d.range.label}` : ''}</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <select value={range} onChange={(e) => setRange(e.target.value)} className="field-input w-auto py-2" aria-label="Date range">
            {RANGES.map((r) => <option key={r.key} value={r.key}>{r.label}</option>)}
          </select>
          {range === 'custom' && (
            <>
              <input type="date" value={from} onChange={(e) => setFrom(e.target.value)} className="field-input w-auto py-2" aria-label="From" />
              <input type="date" value={to} onChange={(e) => setTo(e.target.value)} className="field-input w-auto py-2" aria-label="To" />
            </>
          )}
          <select value={industry} onChange={(e) => setIndustry(e.target.value)} className="field-input w-auto py-2" aria-label="Industry">
            <option value="">All industries</option>
            {d?.filters.industries.map((i) => <option key={i.code} value={i.code}>{i.name}</option>)}
          </select>
          <select value={plan} onChange={(e) => setPlan(e.target.value)} className="field-input w-auto py-2" aria-label="Plan">
            <option value="">All plans</option>
            {d?.filters.plans.map((p) => <option key={p.code} value={p.code}>{p.name}</option>)}
          </select>
        </div>
      </div>

      {q.isError && <Alert tone="danger" title="Could not load the dashboard">{toApiError(q.error).message}</Alert>}

      <div className={cn('grid gap-4 sm:grid-cols-2 lg:grid-cols-4', q.isFetching && 'opacity-70 transition-opacity')}>
        {!d
          ? Array.from({ length: 12 }).map((_, i) => <Skeleton key={i} className="h-[6.5rem]" />)
          : (
            <>
              <Kpi icon={Building2} label="Registered companies" value={d.cards.total_companies} onClick={() => navigate('/admin/companies')} />
              <Kpi icon={TrendingUp} label="Active subscriptions" value={d.cards.active_subscriptions} tone="success" onClick={() => go('active')} />
              <Kpi icon={Sparkles} label="On free trial" value={d.cards.trial_companies} tone="teal" onClick={() => go('trial')} />
              <Kpi icon={Clock} label="Expired / grace" value={d.cards.expired_subscriptions} tone="danger" onClick={() => go('expired')} />
              <Kpi icon={IndianRupee} label="MRR (excl. GST)" value={money(d.cards.mrr)} hint="Recurring, normalised to 30 days" />
              <Kpi icon={CircleDollarSign} label="ARR (excl. GST)" value={moneyCompact(d.cards.arr)} hint="MRR × 12" />
              <Kpi icon={IndianRupee} label="Collections" value={money(d.cards.collections)} hint={`Cash received (incl. GST) · ${d.range.label}`} tone="success" onClick={() => payments('captured')} />
              <Kpi icon={AlertOctagon} label="Failed payments" value={d.cards.failed_payments} hint={d.range.label} tone="danger" onClick={() => payments('failed')} />
              <Kpi icon={CalendarClock} label="Renewals due (15 days)" value={d.cards.renewals_due} tone="warning" onClick={() => go('expiring_soon')} />
              <Kpi icon={UserPlus} label="New registrations today" value={d.cards.new_registrations_today} onClick={() => navigate('/admin/companies')} />
              <Kpi icon={PauseCircle} label="Suspended" value={d.cards.suspended_companies} onClick={() => go('suspended')} />
              <Kpi icon={Percent} label="Trial → paid conversion" value={`${d.cards.trial_to_paid_rate}%`} hint="All time" />
            </>
          )}
      </div>

      {d && (
        <>
          <div className="grid gap-4 xl:grid-cols-2">
            <ChartCard title="Monthly registrations" subtitle="New companies, last 12 months">
              <LineChart data={d.charts.monthly}>
                <CartesianGrid strokeDasharray="3 3" stroke={C.border} />
                <XAxis dataKey="month" tick={{ fontSize: 11 }} />
                <YAxis allowDecimals={false} tick={{ fontSize: 11 }} width={32} />
                <Tooltip contentStyle={tooltipStyle} />
                <Line type="monotone" dataKey="registrations" name="Registrations" stroke={C.primary} strokeWidth={2.5} dot={{ r: 3 }} activeDot={{ r: 5 }} />
              </LineChart>
            </ChartCard>
            <ChartCard title="Monthly subscription revenue" subtitle="Captured payments incl. GST">
              <AreaChart data={d.charts.monthly}>
                <defs>
                  <linearGradient id="rev" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stopColor={C.secondary} stopOpacity={0.35} />
                    <stop offset="95%" stopColor={C.secondary} stopOpacity={0} />
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="3 3" stroke={C.border} />
                <XAxis dataKey="month" tick={{ fontSize: 11 }} />
                <YAxis tickFormatter={(v: number) => moneyCompact(v)} tick={{ fontSize: 11 }} width={56} />
                <Tooltip contentStyle={tooltipStyle} formatter={(v) => money(Number(v))} />
                <Area type="monotone" dataKey="revenue" name="Revenue" stroke={C.secondary} strokeWidth={2.5} fill="url(#rev)" />
              </AreaChart>
            </ChartCard>
          </div>

          <div className="grid gap-4 xl:grid-cols-3">
            <ChartCard title="Subscribers by plan" subtitle="Active and trial companies" empty={d.charts.plan_wise.length === 0}>
              <PieChart>
                <Pie data={d.charts.plan_wise} dataKey="value" nameKey="name" innerRadius="55%" outerRadius="85%" paddingAngle={2}>
                  {d.charts.plan_wise.map((_, i) => <Cell key={i} fill={COLORS[i % COLORS.length]} />)}
                </Pie>
                <Tooltip contentStyle={tooltipStyle} />
                <Legend iconType="circle" wrapperStyle={{ fontSize: 12 }} />
              </PieChart>
            </ChartCard>
            <ChartCard title="Subscription status" subtitle="Click a bar to see the companies">
              <BarChart data={d.charts.status}>
                <CartesianGrid strokeDasharray="3 3" stroke={C.border} vertical={false} />
                <XAxis dataKey="name" tick={{ fontSize: 10 }} interval={0} />
                <YAxis allowDecimals={false} tick={{ fontSize: 11 }} width={32} />
                <Tooltip contentStyle={tooltipStyle} />
                <Bar dataKey="value" name="Companies" radius={[6, 6, 0, 0]} cursor="pointer"
                  onClick={(entry: unknown) => {
                    const e = entry as { status?: string; payload?: { status?: string } };
                    const st = e.payload?.status ?? e.status;
                    if (st) go(st);
                  }}>
                  {d.charts.status.map((s, i) => (
                    <Cell key={s.status} fill={[C.success, C.warning, C.secondary, C.chart4, C.danger, C.chart8][i] ?? C.primary} />
                  ))}
                </Bar>
              </BarChart>
            </ChartCard>
            <ChartCard title="Trial to paid funnel" subtitle="All time">
              <BarChart data={d.charts.funnel} layout="vertical" margin={{ left: 20 }}>
                <XAxis type="number" allowDecimals={false} tick={{ fontSize: 11 }} />
                <YAxis type="category" dataKey="name" width={100} tick={{ fontSize: 11 }} />
                <Tooltip contentStyle={tooltipStyle} />
                <Bar dataKey="value" name="Companies" radius={[0, 6, 6, 0]}>
                  {d.charts.funnel.map((_, i) => <Cell key={i} fill={COLORS[i % COLORS.length]} />)}
                </Bar>
              </BarChart>
            </ChartCard>
          </div>

          <div className="grid gap-4 xl:grid-cols-3">
            <ChartCard title="Companies by industry" empty={d.charts.industry_wise.length === 0}>
              <BarChart data={d.charts.industry_wise} layout="vertical" margin={{ left: 30 }}>
                <XAxis type="number" allowDecimals={false} tick={{ fontSize: 11 }} />
                <YAxis type="category" dataKey="name" width={130} tick={{ fontSize: 10 }} />
                <Tooltip contentStyle={tooltipStyle} />
                <Bar dataKey="value" name="Companies" fill={C.primary} radius={[0, 6, 6, 0]} />
              </BarChart>
            </ChartCard>
            <ChartCard title="Payment success vs failure" subtitle="Per month">
              <BarChart data={d.charts.monthly}>
                <CartesianGrid strokeDasharray="3 3" stroke={C.border} vertical={false} />
                <XAxis dataKey="month" tick={{ fontSize: 11 }} />
                <YAxis allowDecimals={false} tick={{ fontSize: 11 }} width={32} />
                <Tooltip contentStyle={tooltipStyle} />
                <Legend wrapperStyle={{ fontSize: 12 }} />
                <Bar dataKey="payments_success" name="Successful" stackId="p" fill={C.success} />
                <Bar dataKey="payments_failed" name="Failed" stackId="p" fill={C.danger} radius={[6, 6, 0, 0]} />
              </BarChart>
            </ChartCard>
            <ChartCard title="Monthly renewals" subtitle="Paid activations and renewals">
              <BarChart data={d.charts.monthly}>
                <CartesianGrid strokeDasharray="3 3" stroke={C.border} vertical={false} />
                <XAxis dataKey="month" tick={{ fontSize: 11 }} />
                <YAxis allowDecimals={false} tick={{ fontSize: 11 }} width={32} />
                <Tooltip contentStyle={tooltipStyle} />
                <Bar dataKey="renewals" name="Renewals" fill={C.secondary} radius={[6, 6, 0, 0]} />
              </BarChart>
            </ChartCard>
          </div>
        </>
      )}
    </div>
  );
}

function Kpi({ icon: Icon, label, value, hint, tone = 'primary', onClick }: {
  icon: LucideIcon; label: string; value: ReactNode; hint?: string; tone?: 'primary' | 'success' | 'warning' | 'danger' | 'teal'; onClick?: () => void;
}) {
  const body = (
    <>
      <span className={cn('flex h-10 w-10 shrink-0 items-center justify-center rounded-xl', iconTones[tone])}><Icon className="h-5 w-5" /></span>
      <span className="min-w-0">
        <span className="block text-xs font-medium text-ink-muted">{label}</span>
        <span className="block truncate text-xl font-bold tabular-nums text-ink">{value}</span>
        {hint && <span className="block truncate text-[11px] text-ink-subtle">{hint}</span>}
      </span>
    </>
  );
  const cls = 'card flex items-start gap-3 p-4 text-left';
  return onClick ? (
    <button type="button" onClick={onClick} className={cn(cls, 'transition hover:-translate-y-0.5 hover:shadow-pop')}>{body}</button>
  ) : (
    <div className={cls}>{body}</div>
  );
}

function ChartCard({ title, subtitle, children, empty }: { title: string; subtitle?: string; children: ReactNode; empty?: boolean }) {
  return (
    <Card>
      <CardHeader title={title} description={subtitle} />
      <div className="h-72 p-4">
        {empty ? (
          <EmptyState icon={RefreshCw} title="No data yet" description="This chart fills in as companies sign up and pay." />
        ) : (
          <ResponsiveContainer width="100%" height="100%">{children as ReactElement}</ResponsiveContainer>
        )}
      </div>
    </Card>
  );
}

import { useState, type ReactNode } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Bar, BarChart, CartesianGrid, Legend, Line, LineChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { Download } from 'lucide-react';
import { Button, Card, CardHeader, Skeleton } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { companyApi } from '@/services/api';
import { fetchOne } from '@/services/resources';
import { downloadFile } from '@/utils/download';
import { money, moneyCompact } from '@/utils/format';
import { color } from '@/theme/colors';

interface Summary {
  period: { from: string; to: string };
  contracts: { active: number; active_value: number; new: number; new_value: number; expiring_30: number; expiring_90: number; expiring_90_value: number };
  renewals: { due: number; renewed: number; lost: number; rate: number | null; open_pipeline: number; pipeline_value: number };
  service: { visits_planned: number; visits_completed: number; on_time_rate: number | null; overdue_now: number; complaints: number; complaints_resolved: number; sla_rate: number | null; avg_resolution_hours: number | null; complaints_by_priority: Record<string, number> };
  technicians: { technician: string; visits: number; completed: number; on_time_rate: number | null; avg_minutes: number | null; complaints: number; complaints_resolved: number; sla_rate: number | null }[];
  trend: { month: string; visits_completed: number; complaints: number; new_contract_value: number; invoiced: number; collected: number }[];
  finance?: { invoiced: number; collected: number; outstanding: number; overdue: number; gst_collected: number; top_customers: { customer: string; code: string; total: number }[]; ageing: Record<string, number> };
  exports: { key: string; label: string }[];
  can_export: boolean;
}

const fyStart = () => { const d = new Date(); const y = d.getMonth() >= 3 ? d.getFullYear() : d.getFullYear() - 1; return `${y}-04-01`; };
const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
const pct = (v: number | null) => (v == null ? '—' : `${v}%`);

export default function ReportsPage() {
  const COLORS = { primary: color('primary'), secondary: color('secondary'), warning: color('warning') };
  const [range, setRange] = useState({ from: fyStart(), to: today() });
  const [busy, setBusy] = useState<string | null>(null);
  const q = useQuery({ queryKey: ['reports', range], queryFn: () => fetchOne<Summary>('/reports/summary', range) });
  const r = q.data;
  const presets: [string, () => { from: string; to: string }][] = [
    ['This FY', () => ({ from: fyStart(), to: today() })],
    ['This month', () => ({ from: today().slice(0, 8) + '01', to: today() })],
    ['Last 30 days', () => { const d = new Date(); d.setDate(d.getDate() - 29); return { from: new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10), to: today() }; }],
  ];

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Reports</h1>
          <p className="mt-1 text-sm text-ink-muted">Contracts, renewals, service performance and money for the chosen period.</p>
        </div>
        <div className="flex flex-wrap items-end gap-2">
          {presets.map(([l, f]) => <Button key={l} size="sm" variant="ghost" onClick={() => setRange(f())}>{l}</Button>)}
          <input type="date" aria-label="From" className="field-input w-auto py-1.5" value={range.from} onChange={(e) => setRange({ ...range, from: e.target.value })} />
          <input type="date" aria-label="To" className="field-input w-auto py-1.5" value={range.to} onChange={(e) => setRange({ ...range, to: e.target.value })} />
        </div>
      </div>

      {!r ? <Skeleton className="h-96" /> : (
        <>
          {r.finance && (
            <Section title="Money">
              <Kpi l="Invoiced" v={money(r.finance.invoiced)} sub={`GST ${money(r.finance.gst_collected)}`} />
              <Kpi l="Collected" v={money(r.finance.collected)} />
              <Kpi l="Outstanding" v={money(r.finance.outstanding)} />
              <Kpi l="Overdue" v={money(r.finance.overdue)} danger={r.finance.overdue > 0} />
            </Section>
          )}
          <Section title="Contracts & renewals">
            <Kpi l="Active AMCs" v={r.contracts.active} sub={`${money(r.contracts.active_value)} per year`} />
            <Kpi l="New in period" v={r.contracts.new} sub={money(r.contracts.new_value)} />
            <Kpi l="Renewal rate" v={pct(r.renewals.rate)} sub={`${r.renewals.renewed} of ${r.renewals.due} due · ${r.renewals.lost} lost`} />
            <Kpi l="Ending in 90 days" v={r.contracts.expiring_90} sub={`${money(r.contracts.expiring_90_value)} · ${r.renewals.open_pipeline} in pipeline`} />
          </Section>
          <Section title="Service">
            <Kpi l="Visits done" v={`${r.service.visits_completed}/${r.service.visits_planned}`} sub={`${pct(r.service.on_time_rate)} on the planned day`} />
            <Kpi l="Overdue visits now" v={r.service.overdue_now} danger={r.service.overdue_now > 0} />
            <Kpi l="Complaints" v={`${r.service.complaints_resolved}/${r.service.complaints}`} sub="resolved" />
            <Kpi l="Deadline met" v={pct(r.service.sla_rate)} sub={r.service.avg_resolution_hours != null ? `avg ${r.service.avg_resolution_hours} h to resolve` : undefined} />
          </Section>

          <div className="grid gap-6 lg:grid-cols-2">
            {r.finance && (
              <Card>
                <CardHeader title="Invoiced vs collected (12 months)" />
                <div className="h-72 px-2 pb-4">
                  <ResponsiveContainer width="100%" height="100%">
                    <BarChart data={r.trend}><CartesianGrid strokeDasharray="3 3" vertical={false} /><XAxis dataKey="month" fontSize={11} /><YAxis fontSize={11} tickFormatter={(v: number) => moneyCompact(v)} width={60} />
                      <Tooltip formatter={(v) => money(Number(v))} /><Legend /><Bar dataKey="invoiced" name="Invoiced" fill={COLORS.primary} radius={[4, 4, 0, 0]} /><Bar dataKey="collected" name="Collected" fill={COLORS.secondary} radius={[4, 4, 0, 0]} /></BarChart>
                  </ResponsiveContainer>
                </div>
              </Card>
            )}
            <Card>
              <CardHeader title="Service activity (12 months)" />
              <div className="h-72 px-2 pb-4">
                <ResponsiveContainer width="100%" height="100%">
                  <LineChart data={r.trend}><CartesianGrid strokeDasharray="3 3" vertical={false} /><XAxis dataKey="month" fontSize={11} /><YAxis fontSize={11} allowDecimals={false} width={40} /><Tooltip /><Legend />
                    <Line type="monotone" dataKey="visits_completed" name="Visits completed" stroke={COLORS.secondary} strokeWidth={2} dot={false} />
                    <Line type="monotone" dataKey="complaints" name="Complaints" stroke={COLORS.warning} strokeWidth={2} dot={false} /></LineChart>
                </ResponsiveContainer>
              </div>
            </Card>
            {!r.finance && (
              <Card>
                <CardHeader title="New contract value (12 months)" />
                <div className="h-72 px-2 pb-4">
                  <ResponsiveContainer width="100%" height="100%">
                    <BarChart data={r.trend}><CartesianGrid strokeDasharray="3 3" vertical={false} /><XAxis dataKey="month" fontSize={11} /><YAxis fontSize={11} tickFormatter={(v: number) => moneyCompact(v)} width={60} />
                      <Tooltip formatter={(v) => money(Number(v))} /><Bar dataKey="new_contract_value" name="New contracts" fill={COLORS.primary} radius={[4, 4, 0, 0]} /></BarChart>
                  </ResponsiveContainer>
                </div>
              </Card>
            )}
          </div>

          <Card>
            <CardHeader title="Technician performance" />
            <DataTable rows={r.technicians} rowKey={(t) => t.technician} emptyTitle="No field work in this period"
              columns={[
                { key: 'n', header: 'Technician', render: (t) => <span className="font-semibold">{t.technician}</span> },
                { key: 'v', header: 'Visits done', align: 'right', render: (t) => `${t.completed}/${t.visits}` },
                { key: 'o', header: 'On planned day', align: 'right', render: (t) => pct(t.on_time_rate) },
                { key: 'm', header: 'Avg time on site', align: 'right', render: (t) => (t.avg_minutes != null ? `${t.avg_minutes} min` : '—') },
                { key: 'c', header: 'Complaints resolved', align: 'right', render: (t) => `${t.complaints_resolved}/${t.complaints}` },
                { key: 's', header: 'Deadline met', align: 'right', render: (t) => pct(t.sla_rate) },
              ]} />
          </Card>

          {r.finance && (
            <div className="grid gap-6 lg:grid-cols-2">
              <Card>
                <CardHeader title="Receivables ageing" />
                <DataTable rows={Object.entries(r.finance.ageing).map(([k, v]) => ({ k, v }))} rowKey={(x) => x.k}
                  columns={[
                    { key: 'k', header: 'Overdue by', render: (x) => ({ current: 'Not yet due', '1_30': '1–30 days', '31_60': '31–60 days', '61_90': '61–90 days', '90_plus': 'Over 90 days' } as Record<string, string>)[x.k] },
                    { key: 'v', header: 'Amount', align: 'right', render: (x) => money(x.v) },
                  ]} />
              </Card>
              <Card>
                <CardHeader title="Top customers by payments" />
                <DataTable rows={r.finance.top_customers} rowKey={(x) => x.code ?? x.customer} emptyTitle="No payments in this period"
                  columns={[{ key: 'c', header: 'Customer', render: (x) => <>{x.customer}<p className="text-xs text-ink-muted">{x.code}</p></> }, { key: 't', header: 'Received', align: 'right', render: (x) => money(x.total) }]} />
              </Card>
            </div>
          )}

          {r.can_export && (
            <Card>
              <CardHeader title="Download to Excel" description={`For ${r.period.from} to ${r.period.to}`} />
              <div className="flex flex-wrap gap-2 px-5 pb-5">
                {r.exports.map((x) => (
                  <Button key={x.key} variant="outline" size="sm" loading={busy === x.key} onClick={async () => {
                    setBusy(x.key);
                    await downloadFile(companyApi, `/reports/export/${x.key}?from=${range.from}&to=${range.to}`, `${x.key}-${range.from}-to-${range.to}.xlsx`);
                    setBusy(null);
                  }}><Download className="h-4 w-4" /> {x.label}</Button>
                ))}
              </div>
            </Card>
          )}
        </>
      )}
    </div>
  );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
  return <div><h2 className="mb-2 text-sm font-bold uppercase tracking-wide text-ink-muted">{title}</h2><div className="grid grid-cols-2 gap-4 lg:grid-cols-4">{children}</div></div>;
}

function Kpi({ l, v, sub, danger }: { l: string; v: string | number; sub?: string; danger?: boolean }) {
  return <Card className="p-4"><p className="text-xs font-semibold uppercase tracking-wide text-ink-muted">{l}</p><p className={danger ? 'mt-1 text-2xl font-bold text-danger' : 'mt-1 text-2xl font-bold'}>{v}</p>{sub && <p className="mt-0.5 text-xs text-ink-muted">{sub}</p>}</Card>;
}

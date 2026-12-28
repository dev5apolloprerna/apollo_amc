import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Save } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Badge, Button, Card, CardHeader, Skeleton } from '@/components/ui';
import { adminApi, toApiError, unwrap } from '@/services/api';
import type { AdminPlan } from '@/types/admin';
import { LIMIT_LABELS } from '@/types/billing';

interface PlansResponse {
  plans: AdminPlan[];
  limit_keys: string[];
  cycles: Record<string, string>;
  trial: { days: number; plan_code: string; limits: Record<string, number> };
}

const CYCLE_DAYS: Record<string, number> = { monthly: 30, days_180: 180, annual: 365 };

export default function AdminPlansPage() {
  const q = useQuery({ queryKey: ['admin-plans'], queryFn: () => unwrap<PlansResponse>(adminApi.get('/admin/plans')) });

  if (q.isLoading) return <Skeleton className="h-96" />;
  if (q.isError || !q.data) return <Alert tone="danger">{toApiError(q.error).message}</Alert>;

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Plans & trial</h1>
        <p className="mt-1 text-sm text-ink-muted">Prices are GST-inclusive. Changes apply to new orders; existing subscriptions keep their terms until renewal. Use -1 for unlimited.</p>
      </div>
      <TrialCard data={q.data} />
      {q.data.plans.map((p) => <PlanEditor key={p.id} plan={p} limitKeys={q.data.limit_keys} />)}
    </div>
  );
}

function PlanEditor({ plan, limitKeys }: { plan: AdminPlan; limitKeys: string[] }) {
  const qc = useQueryClient();
  const [name, setName] = useState(plan.name);
  const [status, setStatus] = useState(plan.status);
  const [prices, setPrices] = useState<Record<string, string>>({});
  const [limits, setLimits] = useState<Record<string, string>>({});

  useEffect(() => {
    setPrices(Object.fromEntries(Object.keys(CYCLE_DAYS).map((c) => [c, plan.prices.find((p) => p.cycle === c)?.inclusive_price ?? ''])));
    setLimits(Object.fromEntries(limitKeys.map((k) => [k, String(plan.limits[k] ?? -1)])));
  }, [plan, limitKeys]);

  const save = useMutation({
    mutationFn: () => adminApi.put(`/admin/plans/${plan.id}`, {
      name, status,
      prices: plan.is_custom ? undefined : Object.entries(prices).filter(([, v]) => v !== '').map(([cycle, v]) => ({ cycle, duration_days: CYCLE_DAYS[cycle], inclusive_price: Number(v) })),
      limits: Object.fromEntries(Object.entries(limits).map(([k, v]) => [k, Number(v)])),
    }),
    onSuccess: () => { toast.success(`${name} saved.`); void qc.invalidateQueries({ queryKey: ['admin-plans'] }); },
    onError: (e) => toast.error(toApiError(e).message),
  });

  return (
    <Card>
      <CardHeader
        title={<span className="flex items-center gap-2">{plan.name} <Badge tone={status === 'active' ? 'success' : 'neutral'}>{status}</Badge>{plan.is_custom && <Badge tone="primary">Custom pricing</Badge>}</span>}
        description={`Code: ${plan.code}`}
        actions={<Button size="sm" loading={save.isPending} onClick={() => save.mutate()}><Save className="h-3.5 w-3.5" /> Save</Button>}
      />
      <div className="grid gap-6 p-5 lg:grid-cols-3">
        <div className="space-y-3">
          <label className="block"><span className="field-label">Plan name</span><input className="field-input" value={name} onChange={(e) => setName(e.target.value)} /></label>
          <label className="block"><span className="field-label">Status</span>
            <select className="field-input" value={status} onChange={(e) => setStatus(e.target.value as AdminPlan['status'])}>
              <option value="active">Active (shown and purchasable)</option><option value="inactive">Inactive (hidden)</option>
            </select>
          </label>
        </div>
        <div className="space-y-3">
          <p className="field-label">Prices (₹, GST-inclusive)</p>
          {plan.is_custom ? <p className="text-sm text-ink-muted">Enterprise is quoted per customer.</p> : Object.keys(CYCLE_DAYS).map((c) => (
            <label key={c} className="flex items-center gap-3">
              <span className="w-24 text-sm text-ink-muted">{c === 'days_180' ? '180 days' : c === 'annual' ? 'Annual' : 'Monthly'}</span>
              <input className="field-input" type="number" min={1} step="0.01" value={prices[c] ?? ''} onChange={(e) => setPrices((p) => ({ ...p, [c]: e.target.value }))} />
            </label>
          ))}
        </div>
        <div className="grid grid-cols-2 gap-3">
          {limitKeys.map((k) => (
            <label key={k} className="block">
              <span className="mb-1 block text-xs font-medium text-ink-muted">{LIMIT_LABELS[k] ?? k}</span>
              <input className="field-input py-2" type="number" min={-1} value={limits[k] ?? ''} onChange={(e) => setLimits((l) => ({ ...l, [k]: e.target.value }))} />
            </label>
          ))}
        </div>
      </div>
    </Card>
  );
}

function TrialCard({ data }: { data: PlansResponse }) {
  const qc = useQueryClient();
  const [days, setDays] = useState(String(data.trial.days));
  const [planCode, setPlanCode] = useState(data.trial.plan_code);
  const [limits, setLimits] = useState<Record<string, string>>(
    Object.fromEntries(data.limit_keys.map((k) => [k, String(data.trial.limits[k] ?? -1)])),
  );
  const save = useMutation({
    mutationFn: () => adminApi.put('/admin/settings/trial', {
      days: Number(days), plan_code: planCode, limits: Object.fromEntries(Object.entries(limits).map(([k, v]) => [k, Number(v)])),
    }),
    onSuccess: () => { toast.success('Trial settings saved.'); void qc.invalidateQueries({ queryKey: ['admin-plans'] }); },
    onError: (e) => toast.error(toApiError(e).message),
  });

  return (
    <Card>
      <CardHeader title="Free trial" description="Applies to companies that register from now on."
        actions={<Button size="sm" loading={save.isPending} onClick={() => save.mutate()}><Save className="h-3.5 w-3.5" /> Save</Button>} />
      <div className="grid gap-6 p-5 lg:grid-cols-3">
        <div className="space-y-3">
          <label className="block"><span className="field-label">Trial length (days)</span><input className="field-input" type="number" min={1} max={90} value={days} onChange={(e) => setDays(e.target.value)} /></label>
          <label className="block"><span className="field-label">Features based on plan</span>
            <select className="field-input" value={planCode} onChange={(e) => setPlanCode(e.target.value)}>
              {data.plans.filter((p) => !p.is_custom).map((p) => <option key={p.code} value={p.code}>{p.name}</option>)}
            </select>
          </label>
        </div>
        <div className="grid grid-cols-2 gap-3 lg:col-span-2 lg:grid-cols-4">
          {data.limit_keys.map((k) => (
            <label key={k} className="block">
              <span className="mb-1 block text-xs font-medium text-ink-muted">{LIMIT_LABELS[k] ?? k}</span>
              <input className="field-input py-2" type="number" min={-1} value={limits[k] ?? ''} onChange={(e) => setLimits((l) => ({ ...l, [k]: e.target.value }))} />
            </label>
          ))}
        </div>
      </div>
    </Card>
  );
}

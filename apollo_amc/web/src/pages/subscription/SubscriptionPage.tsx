import { useEffect, useMemo, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { CreditCard, Download, FileText, ShieldCheck, TriangleAlert } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Badge, Button, Card, CardHeader, EmptyState, Skeleton } from '@/components/ui';
import { CycleToggle, PlanCards } from '@/components/billing/PlanCards';
import { useCompanyAuth } from '@/context/AuthContext';
import { companyApi, toApiError, unwrap } from '@/services/api';
import type { ApiSuccess } from '@/types/api';
import { LIMIT_LABELS, type CatalogPlan, type CheckoutOrder, type PlanPriceOption, type SaasInvoice, type SubscriptionSummary } from '@/types/billing';
import { cn } from '@/utils/cn';
import { downloadFile } from '@/utils/download';
import { date, label, money } from '@/utils/format';
import { openRazorpay } from '@/utils/razorpay';

interface CurrentResponse {
  subscription: SubscriptionSummary | null;
  plans: CatalogPlan[];
  payment_mode: 'razorpay' | 'simulator' | 'unavailable';
  gst_note: string;
}

const STATUS_TONE: Record<string, 'success' | 'warning' | 'danger' | 'primary' | 'teal'> = {
  active: 'success', trial: 'teal', expiring_soon: 'warning', grace_period: 'warning', expired: 'danger', suspended: 'danger', cancelled: 'danger',
};

export default function SubscriptionPage() {
  const qc = useQueryClient();
  const { can, reload } = useCompanyAuth();
  const [params, setParams] = useSearchParams();
  const [cycle, setCycle] = useState('annual');
  const [selected, setSelected] = useState<{ plan: CatalogPlan; price: PlanPriceOption } | null>(null);
  const [pendingSim, setPendingSim] = useState<CheckoutOrder | null>(null);
  const canManage = can('subscription.manage');

  const current = useQuery({ queryKey: ['subscription'], queryFn: () => unwrap<CurrentResponse>(companyApi.get('/subscriptions/current')) });
  const invoices = useQuery({
    queryKey: ['saas-invoices'],
    queryFn: async () => (await companyApi.get<ApiSuccess<SaasInvoice[]>>('/billing/invoices', { params: { per_page: 50 } })).data.data,
  });

  // Deep link from the pricing page: /subscription?price=ID
  useEffect(() => {
    const priceId = Number(params.get('price'));
    if (!priceId || !current.data) return;
    for (const plan of current.data.plans) {
      const price = plan.prices.find((p) => p.id === priceId);
      if (price) {
        setCycle(price.cycle);
        setSelected({ plan, price });
      }
    }
    setParams({}, { replace: true });
  }, [params, current.data, setParams]);

  const afterPaid = async (message: string) => {
    toast.success(message);
    setSelected(null);
    setPendingSim(null);
    await Promise.all([qc.invalidateQueries({ queryKey: ['subscription'] }), qc.invalidateQueries({ queryKey: ['saas-invoices'] }), reload()]);
  };

  const pay = useMutation({
    mutationFn: async (priceId: number) => unwrap<CheckoutOrder>(companyApi.post('/billing/create-order', { plan_price_id: priceId })),
    onSuccess: async (order) => {
      if (order.gateway === 'simulator') {
        setPendingSim(order);
        return;
      }
      try {
        const r = await openRazorpay({
          key: order.key_id ?? '', orderId: order.gateway_order_id ?? '', amountPaise: order.amount_paise,
          name: order.company_name, description: order.description, prefill: order.prefill,
        });
        await companyApi.post('/billing/verify-payment', { order_id: order.order_id, ...r });
        await afterPaid('Payment successful. Your subscription is active.');
      } catch (e) {
        const msg = e instanceof Error && !('status' in e) ? e.message : toApiError(e).message;
        if (msg !== 'Payment cancelled.') toast.error(msg);
      }
    },
    onError: (e) => toast.error(toApiError(e).message),
  });

  const simulate = useMutation({
    mutationFn: (orderId: string) => companyApi.post('/billing/simulate-payment', { order_id: orderId }),
    onSuccess: () => afterPaid('Test payment recorded. Your subscription is active.'),
    onError: (e) => toast.error(toApiError(e).message),
  });

  const sub = current.data?.subscription ?? null;
  const usageRows = useMemo(
    () => (sub ? Object.entries(sub.limits).filter(([k]) => k in sub.usage).map(([k, limit]) => ({ key: k, limit, used: sub.usage[k] ?? 0 })) : []),
    [sub],
  );

  if (current.isLoading) return <div className="space-y-4"><Skeleton className="h-40" /><Skeleton className="h-96" /></div>;
  if (current.isError) return <Alert tone="danger" title="Could not load your subscription">{toApiError(current.error).message}</Alert>;

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Subscription & billing</h1>
        <p className="mt-1 text-sm text-ink-muted">{current.data?.gst_note}</p>
      </div>

      {sub?.read_only && (
        <Alert tone="danger" title="Your account is read-only">
          Your subscription ended on {date(sub.paid_through)}. Your data is safe and kept for {sub.data_retention_days} days. Renew below to restore full access.
        </Alert>
      )}

      {sub && (
        <div className="grid gap-4 lg:grid-cols-3">
          <Card className="p-5 lg:col-span-1">
            <div className="flex items-start justify-between">
              <div>
                <p className="text-xs font-medium uppercase tracking-wide text-ink-subtle">Current plan</p>
                <p className="mt-1 text-xl font-bold">{sub.is_trial ? 'Free trial' : sub.plan?.name ?? '—'}</p>
                {!sub.is_trial && sub.cycle && <p className="text-sm text-ink-muted">{label(sub.cycle === 'days_180' ? '180 days' : sub.cycle)}</p>}
              </div>
              <Badge tone={STATUS_TONE[sub.status] ?? 'neutral'}>{label(sub.status)}</Badge>
            </div>
            <dl className="mt-5 grid grid-cols-2 gap-3 text-sm">
              <div><dt className="text-ink-subtle">Valid till</dt><dd className="font-semibold">{date(sub.paid_through)}</dd></div>
              <div><dt className="text-ink-subtle">Days left</dt><dd className={cn('font-semibold', sub.days_left <= 7 && 'text-warning')}>{sub.days_left}</dd></div>
            </dl>
          </Card>
          <Card className="p-5 lg:col-span-2">
            <p className="mb-3 text-xs font-medium uppercase tracking-wide text-ink-subtle">Usage</p>
            <div className="grid gap-4 sm:grid-cols-2">
              {usageRows.map((r) => {
                const pct = r.limit < 0 ? 0 : Math.min(100, Math.round((r.used / Math.max(1, r.limit)) * 100));
                return (
                  <div key={r.key}>
                    <div className="flex justify-between text-sm">
                      <span className="text-ink-muted">{LIMIT_LABELS[r.key] ?? r.key}</span>
                      <span className="font-semibold">{r.used} / {r.limit < 0 ? '∞' : r.limit}</span>
                    </div>
                    <div className="mt-1.5 h-2 rounded-full bg-background">
                      <div className={cn('h-2 rounded-full', pct >= 90 ? 'bg-danger' : pct >= 70 ? 'bg-warning' : 'bg-secondary')} style={{ width: `${pct}%` }} />
                    </div>
                  </div>
                );
              })}
            </div>
          </Card>
        </div>
      )}

      {canManage && (
        <Card>
          <CardHeader
            title={sub?.is_trial || sub?.read_only ? 'Choose a plan' : 'Renew or change plan'}
            description="Renewing the same plan extends your current end date. Switching plans starts today and credits your unused days."
            actions={<CycleToggle value={cycle} onChange={setCycle} />}
          />
          <div className="p-5">
            {current.data?.payment_mode === 'unavailable' && (
              <div className="mb-4"><Alert tone="warning">Online payment is not configured yet. Please contact Apollo Infotech to renew.</Alert></div>
            )}
            {current.data?.payment_mode === 'simulator' && (
              <div className="mb-4"><Alert tone="info" title="Test mode">Razorpay keys are not set, so payments are simulated (local development only).</Alert></div>
            )}
            <PlanCards
              plans={current.data?.plans ?? []}
              cycle={cycle}
              currentPlanCode={sub && !sub.is_trial ? sub.plan?.code : null}
              ctaLabel={sub && !sub.is_trial && !sub.read_only ? 'Renew / switch' : 'Choose plan'}
              disabled={current.data?.payment_mode === 'unavailable'}
              onSelect={(plan, price) => price && setSelected({ plan, price })}
            />
          </div>
        </Card>
      )}

      {selected && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-ink/50 p-4" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
          <div className="card w-full max-w-md p-6 shadow-pop">
            <h2 id="confirm-title" className="flex items-center gap-2 text-lg font-bold"><CreditCard className="h-5 w-5 text-secondary" /> Confirm your plan</h2>
            <p className="mt-1 text-sm text-ink-muted">Apollo AMC {selected.plan.name} · {selected.price.cycle_label}</p>
            <dl className="mt-4 space-y-2 text-sm">
              <div className="flex justify-between"><dt className="text-ink-muted">Taxable value</dt><dd>{money(selected.price.taxable)}</dd></div>
              <div className="flex justify-between"><dt className="text-ink-muted">GST ({Number(selected.price.tax_rate)}%)</dt><dd>{money(selected.price.gst)}</dd></div>
              <div className="flex justify-between border-t border-border pt-2 text-base font-bold"><dt>Total payable</dt><dd>{money(selected.price.price)}</dd></div>
            </dl>
            <p className="mt-3 text-xs text-ink-subtle">One-time payment for {selected.price.duration_days} days; renew manually before it ends. A GST invoice is emailed and available below.</p>

            {pendingSim ? (
              <div className="mt-5 space-y-3">
                <Alert tone="info">Test mode: no money is charged.</Alert>
                <div className="flex gap-2">
                  <Button variant="outline" block onClick={() => setPendingSim(null)}>Cancel</Button>
                  <Button variant="secondary" block loading={simulate.isPending} onClick={() => simulate.mutate(pendingSim.order_id)}>Simulate successful payment</Button>
                </div>
              </div>
            ) : (
              <div className="mt-5 flex gap-2">
                <Button variant="outline" block onClick={() => setSelected(null)}>Cancel</Button>
                <Button block loading={pay.isPending} onClick={() => pay.mutate(selected.price.id)}>
                  <ShieldCheck className="h-4 w-4" /> Pay {money(selected.price.price)}
                </Button>
              </div>
            )}
          </div>
        </div>
      )}

      <Card>
        <CardHeader title="Invoices" description="GST tax invoices from Apollo Infotech." />
        {invoices.data && invoices.data.length === 0 ? (
          <EmptyState icon={FileText} title="No invoices yet" description="Your GST invoice appears here after your first payment." />
        ) : (
          <div className="overflow-x-auto">
            <table className="min-w-full text-sm">
              <thead className="bg-background/60 text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
                <tr><th className="px-5 py-3">Invoice</th><th className="px-5 py-3">Date</th><th className="px-5 py-3">Description</th><th className="px-5 py-3 text-right">GST</th><th className="px-5 py-3 text-right">Total</th><th className="px-5 py-3" /></tr>
              </thead>
              <tbody className="divide-y divide-border">
                {invoices.isLoading && <tr><td colSpan={6} className="px-5 py-4"><Skeleton className="h-5 w-full" /></td></tr>}
                {invoices.data?.map((i) => (
                  <tr key={i.id}>
                    <td className="px-5 py-3 font-semibold">{i.invoice_no}</td>
                    <td className="px-5 py-3">{date(i.invoice_date)}</td>
                    <td className="px-5 py-3 text-ink-muted">{i.description}</td>
                    <td className="px-5 py-3 text-right tabular-nums">{money(i.total_tax)}</td>
                    <td className="px-5 py-3 text-right font-semibold tabular-nums">{money(i.total_amount)}</td>
                    <td className="px-5 py-3 text-right">
                      <Button size="sm" variant="outline" onClick={() => downloadFile(companyApi, `/billing/invoices/${i.id}/pdf`, `${i.invoice_no.replace(/\//g, '-')}.pdf`)}>
                        <Download className="h-3.5 w-3.5" /> PDF
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      {!canManage && (
        <p className="flex items-center gap-2 text-sm text-ink-muted"><TriangleAlert className="h-4 w-4" /> Only the company administrator can change or pay for the plan.</p>
      )}
    </div>
  );
}

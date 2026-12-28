import { Check } from 'lucide-react';
import { Badge, Button } from '@/components/ui';
import { FEATURE_LABELS, LIMIT_LABELS, type CatalogPlan, type PlanPriceOption } from '@/types/billing';
import { cn } from '@/utils/cn';
import { money } from '@/utils/format';

export const CYCLES = [
  { key: 'monthly', label: 'Monthly' },
  { key: 'days_180', label: '180 days' },
  { key: 'annual', label: 'Annual' },
] as const;

export function CycleToggle({ value, onChange }: { value: string; onChange: (v: string) => void }) {
  return (
    <div className="inline-flex rounded-lg border border-border bg-surface p-1" role="radiogroup" aria-label="Billing period">
      {CYCLES.map((c) => (
        <button key={c.key} type="button" role="radio" aria-checked={value === c.key} onClick={() => onChange(c.key)}
          className={cn('rounded-md px-4 py-1.5 text-sm font-semibold', value === c.key ? 'bg-primary text-white shadow-sm' : 'text-ink-muted hover:text-ink')}>
          {c.label}
        </button>
      ))}
    </div>
  );
}

const SHOWN_LIMITS = ['active_amcs', 'customers', 'equipment', 'staff', 'branches'];

export function PlanCards({ plans, cycle, onSelect, currentPlanCode, busyPriceId, ctaLabel = 'Choose plan', disabled }: {
  plans: CatalogPlan[];
  cycle: string;
  onSelect: (plan: CatalogPlan, price: PlanPriceOption | null) => void;
  currentPlanCode?: string | null;
  busyPriceId?: number | null;
  ctaLabel?: string;
  disabled?: boolean;
}) {
  return (
    <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-4">
      {plans.map((plan) => {
        const price = plan.prices.find((p) => p.cycle === cycle) ?? null;
        const popular = plan.code === 'growth';
        const current = currentPlanCode === plan.code;
        return (
          <div key={plan.id} className={cn('card relative flex flex-col p-6', popular && 'border-secondary ring-2 ring-secondary/30')}>
            {popular && <span className="absolute -top-3 left-6 rounded-full bg-secondary px-3 py-0.5 text-xs font-bold text-white">Most popular</span>}
            <div className="flex items-center justify-between">
              <h3 className="text-lg font-bold">{plan.name}</h3>
              {current && <Badge tone="primary">Current</Badge>}
            </div>
            <p className="mt-1 min-h-[2.5rem] text-sm text-ink-muted">{plan.description}</p>
            <div className="mt-4 min-h-[4.5rem]">
              {plan.is_custom || !price ? (
                <p className="text-2xl font-bold">Custom</p>
              ) : (
                <>
                  <p className="text-3xl font-bold tracking-tight">{money(price.price)}</p>
                  <p className="text-xs text-ink-muted">
                    {price.cycle_label} · incl. GST{cycle !== 'monthly' && ` · ≈ ${money(price.per_month)}/month`}
                  </p>
                  <p className="text-xs text-ink-subtle">{money(price.taxable)} + {money(price.gst)} GST</p>
                </>
              )}
            </div>
            <ul className="mt-4 space-y-1.5 text-sm">
              {SHOWN_LIMITS.map((k) => {
                const v = plan.limits[k];
                if (v === undefined) return null;
                return (
                  <li key={k} className="flex justify-between gap-2">
                    <span className="text-ink-muted">{LIMIT_LABELS[k]}</span>
                    <span className="font-semibold">{v < 0 ? 'Unlimited' : v.toLocaleString('en-IN')}</span>
                  </li>
                );
              })}
            </ul>
            <ul className="mt-4 flex-1 space-y-1.5 border-t border-border pt-4 text-sm">
              {plan.features.slice(0, 9).map((f) => (
                <li key={f} className="flex items-start gap-2"><Check className="mt-0.5 h-4 w-4 shrink-0 text-secondary" />{FEATURE_LABELS[f] ?? f}</li>
              ))}
              {plan.features.length > 9 && <li className="pl-6 text-xs text-ink-subtle">+ {plan.features.length - 9} more</li>}
            </ul>
            <div className="mt-6">
              {plan.is_custom ? (
                <a href="mailto:sales@apolloinfotech.com?subject=Apollo%20AMC%20Enterprise" className="block">
                  <Button variant="outline" block>Contact sales</Button>
                </a>
              ) : (
                <Button block variant={popular ? 'secondary' : 'primary'} disabled={disabled || !price}
                  loading={busyPriceId != null && busyPriceId === price?.id} onClick={() => onSelect(plan, price)}>
                  {ctaLabel}
                </Button>
              )}
            </div>
          </div>
        );
      })}
    </div>
  );
}

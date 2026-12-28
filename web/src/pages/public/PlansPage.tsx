import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Logo, Skeleton } from '@/components/ui';
import { CycleToggle, PlanCards } from '@/components/billing/PlanCards';
import { useCompanyAuth } from '@/context/AuthContext';
import { companyApi, unwrap } from '@/services/api';
import type { CatalogPlan } from '@/types/billing';

/** Public pricing page — prices come from the API (GST-inclusive, editable by Super Admin). */
export default function PlansPage() {
  const [cycle, setCycle] = useState('monthly');
  const navigate = useNavigate();
  const { status } = useCompanyAuth();
  const plans = useQuery({ queryKey: ['public-plans'], queryFn: () => unwrap<CatalogPlan[]>(companyApi.get('/plans')) });

  return (
    <div className="min-h-screen bg-background">
      <header className="border-b border-border bg-surface">
        <div className="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
          <Link to="/"><Logo /></Link>
          <div className="flex items-center gap-4 text-sm font-semibold">
            {status === 'authenticated' ? (
              <Link to="/subscription" className="text-secondary hover:underline">My subscription</Link>
            ) : (
              <>
                <Link to="/login" className="text-ink-muted hover:text-ink">Sign in</Link>
                <Link to="/register" className="rounded-lg bg-primary px-4 py-2 text-white hover:bg-primary-hover">Start free trial</Link>
              </>
            )}
          </div>
        </div>
      </header>
      <main className="mx-auto max-w-7xl px-6 py-12">
        <div className="text-center">
          <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">Simple plans for every service business</h1>
          <p className="mx-auto mt-3 max-w-2xl text-ink-muted">Start with a 7-day free trial. All prices include GST. Upgrade, renew or switch any time.</p>
          <div className="mt-6"><CycleToggle value={cycle} onChange={setCycle} /></div>
        </div>
        <div className="mt-10">
          {plans.isLoading ? (
            <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-4">{[0, 1, 2, 3].map((i) => <Skeleton key={i} className="h-[30rem]" />)}</div>
          ) : (
            <PlanCards
              plans={plans.data ?? []}
              cycle={cycle}
              ctaLabel={status === 'authenticated' ? 'Choose plan' : 'Start free trial'}
              onSelect={(_, price) => navigate(status === 'authenticated' && price ? `/subscription?price=${price.id}` : '/register')}
            />
          )}
        </div>
      </main>
    </div>
  );
}

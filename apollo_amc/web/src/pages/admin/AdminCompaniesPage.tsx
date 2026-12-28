import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { Building2, Search } from 'lucide-react';
import { Badge, Card, EmptyState, Skeleton } from '@/components/ui';
import { Pagination } from '@/components/data/Pagination';
import { adminApi } from '@/services/api';
import type { ApiSuccess } from '@/types/api';
import { STATE_LABEL, STATE_TONE, type CompanyRow } from '@/types/admin';
import { cn } from '@/utils/cn';
import { date } from '@/utils/format';

const FILTERS = [
  { key: '', label: 'All' }, { key: 'active', label: 'Active' }, { key: 'trial', label: 'Trial' },
  { key: 'expiring_soon', label: 'Expiring soon' }, { key: 'expired', label: 'Expired' },
  { key: 'pending_verification', label: 'Unverified' }, { key: 'suspended', label: 'Suspended' },
];

export default function AdminCompaniesPage() {
  const [params, setParams] = useSearchParams();
  const state = params.get('state') ?? '';
  const page = Number(params.get('page') ?? 1);
  const [input, setInput] = useState(params.get('search') ?? '');
  const search = params.get('search') ?? '';

  useEffect(() => {
    const t = setTimeout(() => {
      if (input.trim() !== search) setParams((p) => { const n = new URLSearchParams(p); input.trim() ? n.set('search', input.trim()) : n.delete('search'); n.delete('page'); return n; });
    }, 300);
    return () => clearTimeout(t);
  }, [input, search, setParams]);

  const q = useQuery({
    queryKey: ['admin-companies', state, search, page],
    queryFn: async () => {
      const r = await adminApi.get<ApiSuccess<CompanyRow[]>>('/admin/companies', { params: { state: state || undefined, search: search || undefined, page, per_page: 20 } });
      return { items: r.data.data, pagination: r.data.meta.pagination! };
    },
    placeholderData: keepPreviousData,
  });

  const setFilter = (k: string) => setParams((p) => { const n = new URLSearchParams(p); k ? n.set('state', k) : n.delete('state'); n.delete('page'); return n; });

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Companies</h1>
        <p className="mt-1 text-sm text-ink-muted">Every registered company, its owner, plan and subscription state.</p>
      </div>
      <Card>
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4">
          <div className="flex flex-wrap gap-1.5">
            {FILTERS.map((f) => (
              <button key={f.key} type="button" onClick={() => setFilter(f.key)}
                className={cn('rounded-full px-3 py-1 text-xs font-semibold', state === f.key ? 'bg-primary text-white' : 'bg-background text-ink-muted hover:text-ink')}>
                {f.label}
              </button>
            ))}
          </div>
          <label className="relative">
            <span className="sr-only">Search</span>
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle" />
            <input value={input} onChange={(e) => setInput(e.target.value)} placeholder="Name, email, phone, GSTIN…" className="field-input w-64 py-2 pl-9" />
          </label>
        </div>
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead className="bg-background/60 text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
              <tr><th className="px-5 py-3">Company</th><th className="px-5 py-3">Owner</th><th className="px-5 py-3">Plan</th><th className="px-5 py-3">Status</th><th className="px-5 py-3">Valid till</th><th className="px-5 py-3">Registered</th></tr>
            </thead>
            <tbody className="divide-y divide-border">
              {q.isLoading && Array.from({ length: 5 }).map((_, i) => <tr key={i}><td colSpan={6} className="px-5 py-4"><Skeleton className="h-5 w-full" /></td></tr>)}
              {q.data?.items.map((c) => (
                <tr key={c.public_id} className="hover:bg-background/60">
                  <td className="px-5 py-3">
                    <Link to={`/admin/companies/${c.public_id}`} className="font-semibold text-primary hover:underline">{c.name}</Link>
                    <p className="text-xs text-ink-muted">{c.email}{c.is_sample && ' · demo'}</p>
                  </td>
                  <td className="px-5 py-3"><p>{c.owner?.name ?? '—'}</p><p className="text-xs text-ink-muted">{c.owner?.mobile}</p></td>
                  <td className="px-5 py-3">{c.is_trial ? 'Trial' : c.plan?.name ?? '—'}</td>
                  <td className="px-5 py-3"><Badge tone={STATE_TONE[c.state] ?? 'neutral'}>{STATE_LABEL[c.state] ?? c.state}</Badge></td>
                  <td className="px-5 py-3 tabular-nums">{date(c.paid_through)}</td>
                  <td className="px-5 py-3 tabular-nums">{date(c.created_at)}</td>
                </tr>
              ))}
            </tbody>
          </table>
          {q.data && q.data.items.length === 0 && <EmptyState icon={Building2} title="No companies found" description="Try another filter or search." />}
        </div>
        {q.data && q.data.pagination.total > 0 && (
          <Pagination meta={q.data.pagination} onPage={(p) => setParams((prev) => { const n = new URLSearchParams(prev); n.set('page', String(p)); return n; })} />
        )}
      </Card>
    </div>
  );
}

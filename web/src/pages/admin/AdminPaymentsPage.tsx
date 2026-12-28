import { useSearchParams, Link } from 'react-router-dom';
import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { CreditCard, Download } from 'lucide-react';
import { Badge, Button, Card, EmptyState, Skeleton } from '@/components/ui';
import { Pagination } from '@/components/data/Pagination';
import { adminApi } from '@/services/api';
import type { ApiSuccess } from '@/types/api';
import type { AdminPayment } from '@/types/admin';
import { cn } from '@/utils/cn';
import { downloadFile } from '@/utils/download';
import { date, label, money } from '@/utils/format';

const STATUSES = [{ key: '', label: 'All' }, { key: 'captured', label: 'Successful' }, { key: 'failed', label: 'Failed' }, { key: 'refunded', label: 'Refunded' }];

export default function AdminPaymentsPage() {
  const [params, setParams] = useSearchParams();
  const status = params.get('status') ?? '';
  const page = Number(params.get('page') ?? 1);
  const range = params.get('range') ?? '';

  const q = useQuery({
    queryKey: ['admin-payments', status, page, range, params.get('from'), params.get('to')],
    queryFn: async () => {
      const r = await adminApi.get<ApiSuccess<AdminPayment[]>>('/admin/payments', {
        params: { status: status || undefined, page, per_page: 25, range: range || undefined, from: params.get('from') || undefined, to: params.get('to') || undefined },
      });
      return { items: r.data.data, pagination: r.data.meta.pagination! };
    },
    placeholderData: keepPreviousData,
  });
  const set = (k: string, v: string) => setParams((p) => { const n = new URLSearchParams(p); v ? n.set(k, v) : n.delete(k); if (k !== 'page') n.delete('page'); return n; });

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Subscription payments</h1>
        <p className="mt-1 text-sm text-ink-muted">Payments received by Apollo Infotech for Apollo AMC subscriptions (GST-inclusive).</p>
      </div>
      <Card>
        <div className="flex flex-wrap items-center gap-1.5 border-b border-border px-5 py-4">
          {STATUSES.map((s) => (
            <button key={s.key} type="button" onClick={() => set('status', s.key)}
              className={cn('rounded-full px-3 py-1 text-xs font-semibold', status === s.key ? 'bg-primary text-white' : 'bg-background text-ink-muted hover:text-ink')}>{s.label}</button>
          ))}
          {range && <button type="button" onClick={() => setParams({})} className="ml-2 text-xs font-semibold text-secondary underline">Clear date filter</button>}
        </div>
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead className="bg-background/60 text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
              <tr><th className="px-5 py-3">Date</th><th className="px-5 py-3">Company</th><th className="px-5 py-3">Plan</th><th className="px-5 py-3">Method / ref</th><th className="px-5 py-3">Status</th><th className="px-5 py-3 text-right">GST</th><th className="px-5 py-3 text-right">Amount</th><th className="px-5 py-3" /></tr>
            </thead>
            <tbody className="divide-y divide-border">
              {q.isLoading && Array.from({ length: 5 }).map((_, i) => <tr key={i}><td colSpan={8} className="px-5 py-4"><Skeleton className="h-5 w-full" /></td></tr>)}
              {q.data?.items.map((p) => (
                <tr key={p.id}>
                  <td className="px-5 py-3 tabular-nums">{date(p.date)}</td>
                  <td className="px-5 py-3">{p.company ? <Link className="font-semibold text-primary hover:underline" to={`/admin/companies/${p.company.public_id}`}>{p.company.name}</Link> : '—'}</td>
                  <td className="px-5 py-3">{p.plan ?? '—'} {p.cycle && <span className="text-ink-muted">· {p.cycle}</span>}</td>
                  <td className="px-5 py-3"><span>{label(p.method)}</span><p className="font-mono text-xs text-ink-subtle">{p.reference}</p></td>
                  <td className="px-5 py-3"><Badge tone={p.status === 'captured' ? 'success' : p.status === 'failed' ? 'danger' : 'warning'}>{label(p.status)}</Badge>
                    {p.failure_reason && <p className="mt-0.5 text-xs text-danger">{p.failure_reason}</p>}</td>
                  <td className="px-5 py-3 text-right tabular-nums">{p.gst ? money(p.gst) : '—'}</td>
                  <td className="px-5 py-3 text-right font-semibold tabular-nums">{money(p.amount)}</td>
                  <td className="px-5 py-3 text-right">
                    {p.invoice && (
                      <Button size="sm" variant="outline" onClick={() => downloadFile(adminApi, `/admin/invoices/${p.invoice!.id}/pdf`, `${p.invoice!.invoice_no.replace(/\//g, '-')}.pdf`)}>
                        <Download className="h-3.5 w-3.5" /> Invoice
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
          {q.data && q.data.items.length === 0 && <EmptyState icon={CreditCard} title="No payments" description="Payments appear here once companies subscribe." />}
        </div>
        {q.data && q.data.pagination.total > 0 && <Pagination meta={q.data.pagination} onPage={(p) => set('page', String(p))} />}
      </Card>
    </div>
  );
}

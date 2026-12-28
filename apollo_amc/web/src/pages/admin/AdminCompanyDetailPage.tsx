import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { ArrowLeft, Download } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Badge, Button, Card, CardHeader, Skeleton, TextField } from '@/components/ui';
import { adminApi, toApiError, unwrap } from '@/services/api';
import { STATE_LABEL, STATE_TONE, type CompanyDetail } from '@/types/admin';
import { LIMIT_LABELS } from '@/types/billing';
import { downloadFile } from '@/utils/download';
import { date, label, money } from '@/utils/format';

export default function AdminCompanyDetailPage() {
  const { publicId = '' } = useParams();
  const qc = useQueryClient();
  const [action, setAction] = useState<'suspend' | 'extend' | null>(null);
  const [reason, setReason] = useState('');
  const [days, setDays] = useState('7');

  const q = useQuery({ queryKey: ['admin-company', publicId], queryFn: () => unwrap<CompanyDetail>(adminApi.get(`/admin/companies/${publicId}`)) });
  const done = async (msg: string) => {
    toast.success(msg);
    setAction(null);
    setReason('');
    await Promise.all([qc.invalidateQueries({ queryKey: ['admin-company', publicId] }), qc.invalidateQueries({ queryKey: ['admin-companies'] })]);
  };
  const mutate = useMutation({
    mutationFn: async (kind: 'suspend' | 'activate' | 'extend') => {
      const body = kind === 'suspend' ? { reason } : kind === 'extend' ? { days: Number(days), reason } : {};
      return (await adminApi.post<{ message: string }>(`/admin/companies/${publicId}/${kind}`, body)).data.message;
    },
    onSuccess: (msg) => done(msg),
    onError: (e) => toast.error(toApiError(e).message),
  });

  if (q.isLoading) return <Skeleton className="h-96" />;
  if (q.isError || !q.data) return <Alert tone="danger" title="Company not found">{q.error ? toApiError(q.error).message : ''}</Alert>;
  const c = q.data;
  const s = c.subscription;
  const addr = c.address ?? {};

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center gap-3">
          <Link to="/admin/companies" className="rounded-lg p-2 text-ink-muted hover:bg-surface" aria-label="Back"><ArrowLeft className="h-5 w-5" /></Link>
          <div>
            <h1 className="flex items-center gap-2 text-2xl font-bold tracking-tight">{c.name} <Badge tone={STATE_TONE[c.state] ?? 'neutral'}>{STATE_LABEL[c.state] ?? c.state}</Badge></h1>
            <p className="text-sm text-ink-muted">Registered {date(c.created_at)} · {c.industry_code ?? '—'}</p>
          </div>
        </div>
        <div className="flex gap-2">
          <Button variant="outline" onClick={() => setAction(action === 'extend' ? null : 'extend')}>Extend validity</Button>
          {c.status === 'suspended' ? (
            <Button variant="secondary" loading={mutate.isPending} onClick={() => mutate.mutate('activate')}>Activate</Button>
          ) : (
            <Button variant="danger" onClick={() => setAction(action === 'suspend' ? null : 'suspend')}>Suspend</Button>
          )}
        </div>
      </div>

      {c.status === 'suspended' && <Alert tone="danger" title="Suspended">{c.suspension_reason} · {date(c.suspended_at)}</Alert>}

      {action && (
        <Card className="p-5">
          <div className="grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end">
            <div className="grid gap-4 sm:grid-cols-[8rem_1fr]">
              {action === 'extend' && <TextField label="Days" type="number" min={1} max={730} value={days} onChange={(e) => setDays(e.target.value)} />}
              <TextField className={action === 'suspend' ? 'sm:col-span-2' : ''} label={action === 'suspend' ? 'Reason for suspension (all users are signed out)' : 'Reason (e.g. offline payment, goodwill)'}
                required value={reason} onChange={(e) => setReason(e.target.value)} />
            </div>
            <div className="flex gap-2">
              <Button variant="outline" onClick={() => setAction(null)}>Cancel</Button>
              <Button variant={action === 'suspend' ? 'danger' : 'primary'} disabled={reason.trim().length < 3} loading={mutate.isPending} onClick={() => mutate.mutate(action)}>
                {action === 'suspend' ? 'Suspend company' : `Extend ${days} days`}
              </Button>
            </div>
          </div>
        </Card>
      )}

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="p-5">
          <p className="text-xs font-semibold uppercase tracking-wide text-ink-subtle">Owner</p>
          <p className="mt-2 font-semibold">{c.owner?.name ?? '—'}</p>
          <p className="text-sm text-ink-muted">{c.owner?.email}</p>
          <p className="text-sm text-ink-muted">{c.owner?.mobile}</p>
          <p className="mt-4 text-xs font-semibold uppercase tracking-wide text-ink-subtle">Company</p>
          <p className="mt-1 text-sm">{[addr.line1, addr.line2, addr.city, addr.state, addr.pincode].filter(Boolean).join(', ') || '—'}</p>
          <p className="text-sm text-ink-muted">GSTIN: {c.gstin ?? 'Not provided'} · State code {c.state_code ?? '—'}</p>
          {c.website && <a href={c.website} target="_blank" rel="noreferrer" className="text-sm text-secondary hover:underline">{c.website}</a>}
        </Card>
        <Card className="p-5">
          <p className="text-xs font-semibold uppercase tracking-wide text-ink-subtle">Subscription</p>
          {s ? (
            <>
              <p className="mt-2 text-lg font-bold">{s.is_trial ? 'Free trial' : s.plan?.name} <span className="text-sm font-normal text-ink-muted">{s.cycle ? `· ${label(s.cycle)}` : ''}</span></p>
              <p className="text-sm text-ink-muted">Valid till {date(s.paid_through)} · {s.days_left} days left</p>
              <dl className="mt-3 space-y-1 text-sm">
                {Object.entries(s.limits as Record<string, number>).filter(([k]) => k in s.usage).map(([k, v]) => (
                  <div key={k} className="flex justify-between"><dt className="text-ink-muted">{LIMIT_LABELS[k] ?? k}</dt><dd className="font-semibold">{s.usage[k] ?? 0} / {v < 0 ? '∞' : v}</dd></div>
                ))}
              </dl>
            </>
          ) : <p className="mt-2 text-sm text-ink-muted">No subscription (email not verified yet).</p>}
        </Card>
        <Card className="p-5">
          <p className="text-xs font-semibold uppercase tracking-wide text-ink-subtle">Business</p>
          <dl className="mt-2 space-y-1 text-sm">
            <div className="flex justify-between"><dt className="text-ink-muted">Employees</dt><dd>{c.business.employee_count_range ?? '—'}</dd></div>
            <div className="flex justify-between"><dt className="text-ink-muted">Technicians</dt><dd>{c.business.technician_count_range ?? '—'}</dd></div>
            <div className="flex justify-between"><dt className="text-ink-muted">Approx. AMCs</dt><dd>{c.business.approx_amc_count ?? '—'}</dd></div>
            <div className="flex justify-between"><dt className="text-ink-muted">Channels</dt><dd>{(c.business.notification_channels ?? []).join(', ') || '—'}</dd></div>
          </dl>
          <p className="mt-4 text-xs font-semibold uppercase tracking-wide text-ink-subtle">Users ({c.users.length})</p>
          <ul className="mt-1 space-y-1 text-sm">
            {c.users.slice(0, 6).map((u) => <li key={u.email} className="flex justify-between gap-2"><span className="truncate">{u.name}{u.is_owner && ' (owner)'}</span><span className="text-ink-subtle">{u.status}</span></li>)}
          </ul>
        </Card>
      </div>

      <Card>
        <CardHeader title="Payments" />
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead className="bg-background/60 text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
              <tr><th className="px-5 py-3">Date</th><th className="px-5 py-3">Plan</th><th className="px-5 py-3">Reference</th><th className="px-5 py-3">Status</th><th className="px-5 py-3 text-right">Amount</th><th className="px-5 py-3" /></tr>
            </thead>
            <tbody className="divide-y divide-border">
              {c.payments.length === 0 && <tr><td colSpan={6} className="px-5 py-6 text-center text-ink-muted">No payments yet.</td></tr>}
              {c.payments.map((p) => (
                <tr key={p.id}>
                  <td className="px-5 py-3">{date(p.date)}</td>
                  <td className="px-5 py-3">{p.plan} {p.cycle && <span className="text-ink-muted">· {label(p.cycle)}</span>}</td>
                  <td className="px-5 py-3 font-mono text-xs">{p.reference}</td>
                  <td className="px-5 py-3"><Badge tone={p.status === 'captured' ? 'success' : 'danger'}>{label(p.status)}</Badge></td>
                  <td className="px-5 py-3 text-right font-semibold">{money(p.amount)}</td>
                  <td className="px-5 py-3 text-right">
                    {p.invoice && (
                      <Button size="sm" variant="outline" onClick={() => downloadFile(adminApi, `/admin/invoices/${p.invoice!.id}/pdf`, `${p.invoice!.invoice_no.replace(/\//g, '-')}.pdf`)}>
                        <Download className="h-3.5 w-3.5" /> {p.invoice.invoice_no}
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Card>
    </div>
  );
}

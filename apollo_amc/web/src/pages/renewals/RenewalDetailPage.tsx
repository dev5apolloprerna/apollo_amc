import { useEffect, useState, type ReactNode } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, FilePlus2, Phone, RefreshCcw } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader, SelectField, Skeleton, TextAreaField, TextField } from '@/components/ui';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCompanyAuth } from '@/context/AuthContext';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import { RENEWAL_STATUSES, type RenewalDetail } from '@/types/commercial';
import { date, label, money } from '@/utils/format';

const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
const plus = (days: number) => { const d = new Date(); d.setDate(d.getDate() + days); return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };

export default function RenewalDetailPage() {
  const { id } = useParams();
  const nav = useNavigate();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const canEdit = useCanWrite('renewals.edit');
  const canQuote = useCanWrite('quotations.create');
  const canRenew = useCanWrite('amc_contracts.create');
  const q = useQuery({ queryKey: ['renewal', id], queryFn: () => fetchOne<RenewalDetail>(`/renewals/${id}`) });
  const staff = useQuery({ queryKey: ['employee-options'], queryFn: () => fetchOne<{ user_id: number; name: string }[]>('/employees/options'), enabled: can('employees.view') || canEdit });
  const [form, setForm] = useState({ assigned_user_id: '', status: '', proposed_value: '', next_follow_up_date: '', lost_reason: '' });
  const [fu, setFu] = useState({ followup_date: today(), channel: 'call', outcome: '', next_followup_date: plus(7) });
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  useEffect(() => {
    const r = q.data;
    if (r) setForm({ assigned_user_id: r.assigned_user_id ? String(r.assigned_user_id) : '', status: r.status, proposed_value: r.proposed_value ? String(Number(r.proposed_value)) : '',
      next_follow_up_date: r.next_follow_up_date ?? '', lost_reason: r.lost_reason ?? '' });
  }, [q.data]);
  const refresh = () => { void q.refetch(); void qc.invalidateQueries({ queryKey: ['renewals'] }); };
  const onErr = (e: unknown) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); };

  const save = useMutation({
    mutationFn: () => send('put', `/renewals/${id}`, { assigned_user_id: form.assigned_user_id ? Number(form.assigned_user_id) : null,
      ...(form.status !== q.data?.status ? { status: form.status } : {}), proposed_value: form.proposed_value || null, next_follow_up_date: form.next_follow_up_date || null, lost_reason: form.lost_reason || null }),
    onSuccess: (r) => { toast.success(r.message); setErrors({}); refresh(); }, onError: onErr,
  });
  const addFu = useMutation({
    mutationFn: () => send('post', `/renewals/${id}/followups`, { ...fu, next_followup_date: fu.next_followup_date || null }),
    onSuccess: (r) => { toast.success(r.message); setErrors({}); setFu({ followup_date: today(), channel: 'call', outcome: '', next_followup_date: plus(7) }); refresh(); }, onError: onErr,
  });
  const quote = useMutation({
    mutationFn: () => send<{ quotation_id: number }>('post', `/renewals/${id}/quotation`),
    onSuccess: (r) => { toast.success(r.message); nav(`/quotations/${r.data.quotation_id}`); }, onError: (e) => toast.error(toApiError(e).message),
  });
  const renew = useMutation({
    mutationFn: () => send<{ contract_id: number }>('post', `/renewals/${id}/renew`),
    onSuccess: (r) => { toast.success(r.message); nav(`/amc-contracts/${r.data.contract_id}`); }, onError: (e) => toast.error(toApiError(e).message),
  });

  const r = q.data;
  if (!r) return <Skeleton className="h-96" />;
  const closed = ['renewed', 'lost', 'declined'].includes(r.status);

  return (
    <div className="space-y-6">
      <div>
        <Link to="/renewals" className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Renewals</Link>
        <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight">{r.customer_name} <StatusBadge status={r.status} /></h1>
            <p className="mt-1 text-sm text-ink-muted">Renewal of {r.contract && <Link className="text-secondary hover:underline" to={`/amc-contracts/${r.contract.id}`}>{r.contract.contract_no}</Link>} · ends {date(r.end_date)}{r.days_left != null && ` (${r.days_left < 0 ? `${-r.days_left} days ago` : `${r.days_left} days left`})`}</p>
          </div>
          {!closed && (
            <div className="flex flex-wrap gap-2">
              {r.customer?.mobile && <a href={`tel:${r.customer.mobile}`} className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-sm font-semibold"><Phone className="h-4 w-4" /> {r.customer.mobile}</a>}
              {canQuote && <Button variant="outline" loading={quote.isPending} onClick={() => quote.mutate()}><FilePlus2 className="h-4 w-4" /> {r.quotation ? `Open ${r.quotation.quotation_no}` : 'Renewal quotation'}</Button>}
              {canRenew && !r.renewed_contract_id && <Button loading={renew.isPending} onClick={() => window.confirm('Create a draft renewal contract with the same equipment and terms, starting the day after this one ends?') && renew.mutate()}><RefreshCcw className="h-4 w-4" /> Renew now</Button>}
            </div>
          )}
        </div>
      </div>
      {r.renewed_contract && <Alert tone={r.status === 'renewed' ? 'success' : 'info'}>Renewal contract <Link className="font-semibold underline" to={`/amc-contracts/${r.renewed_contract.id}`}>{r.renewed_contract.contract_no}</Link> is {label(r.renewed_contract.status).toLowerCase()}.{r.status !== 'renewed' && ' Activate it to complete the renewal.'}</Alert>}
      {r.status === 'lost' || r.status === 'declined' ? <Alert tone="danger" title={label(r.status)}>{r.lost_reason}</Alert> : null}

      <div className="grid gap-6 lg:grid-cols-3">
        <Card>
          <CardHeader title="Current contract" />
          <dl className="space-y-2 px-5 pb-5 text-sm">
            <Row l="AMC type">{r.contract?.amc_type}</Row>
            <Row l="Period">{r.contract && `${date(r.contract.start_date)} – ${date(r.contract.end_date)}`}</Row>
            <Row l="Equipment">{r.contract?.equipment_count}</Row>
            <Row l="Value (excl. GST)">{money(r.current_value)}</Row>
            <Row l="Payment">{r.contract && <StatusBadge status={r.contract.payment_status} />}</Row>
            <Row l="Quotation">{r.quotation ? <Link className="text-secondary hover:underline" to={`/quotations/${r.quotation.id}`}>{r.quotation.quotation_no} · {label(r.quotation.status)}</Link> : '—'}</Row>
          </dl>
        </Card>
        <Card className="lg:col-span-2">
          <CardHeader title="Renewal" actions={canEdit && <Button size="sm" loading={save.isPending} onClick={() => save.mutate()}>Save</Button>} />
          <fieldset disabled={!canEdit} className="grid gap-4 px-5 pb-5 sm:grid-cols-2">
            <SelectField label="Owner" placeholder="Unassigned" value={form.assigned_user_id} onChange={(e) => setForm({ ...form, assigned_user_id: e.target.value })} options={(staff.data ?? []).map((u) => ({ value: String(u.user_id), label: u.name }))} error={errors.assigned_user_id?.[0]} />
            <SelectField label="Status" value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })} options={RENEWAL_STATUSES.filter((s) => s.value !== 'renewed' || r.status === 'renewed')} error={errors.status?.[0]} />
            <TextField label="Proposed value ₹ (excl. GST)" type="number" min={0} value={form.proposed_value} onChange={(e) => setForm({ ...form, proposed_value: e.target.value })} />
            <TextField label="Next follow-up" type="date" value={form.next_follow_up_date} onChange={(e) => setForm({ ...form, next_follow_up_date: e.target.value })} />
            {['lost', 'declined'].includes(form.status) && <TextField className="sm:col-span-2" label="Reason" required value={form.lost_reason} onChange={(e) => setForm({ ...form, lost_reason: e.target.value })} error={errors.lost_reason?.[0]} />}
          </fieldset>
        </Card>
      </div>

      <Card>
        <CardHeader title="Follow-ups" />
        {canEdit && !closed && (
          <div className="grid gap-3 border-b border-border px-5 pb-5 sm:grid-cols-4">
            <TextField label="Date" type="date" max={today()} value={fu.followup_date} onChange={(e) => setFu({ ...fu, followup_date: e.target.value })} error={errors.followup_date?.[0]} />
            <SelectField label="By" value={fu.channel} onChange={(e) => setFu({ ...fu, channel: e.target.value })} options={['call', 'whatsapp', 'email', 'visit', 'other'].map((c) => ({ value: c, label: label(c) }))} />
            <TextField label="Next follow-up" type="date" value={fu.next_followup_date} onChange={(e) => setFu({ ...fu, next_followup_date: e.target.value })} />
            <div className="flex items-end"><Button block loading={addFu.isPending} disabled={fu.outcome.trim().length < 2} onClick={() => addFu.mutate()}>Add follow-up</Button></div>
            <TextAreaField className="sm:col-span-4" label="What happened?" rows={2} value={fu.outcome} onChange={(e) => setFu({ ...fu, outcome: e.target.value })} error={errors.outcome?.[0]} />
          </div>
        )}
        <ol className="space-y-3 px-5 py-4">
          {r.followups.length === 0 && <p className="text-sm text-ink-muted">No follow-ups yet.</p>}
          {r.followups.map((f) => (
            <li key={f.id} className="flex gap-3 text-sm">
              <span className="mt-1.5 h-2 w-2 flex-none rounded-full bg-secondary" />
              <div><p><b>{date(f.date)}</b> · {label(f.channel)} · {f.by ?? '—'}</p><p className="whitespace-pre-line">{f.outcome}</p>{f.next && <p className="text-xs text-ink-muted">Next: {date(f.next)}</p>}</div>
            </li>
          ))}
        </ol>
      </Card>
    </div>
  );
}

function Row({ l, children }: { l: string; children?: ReactNode }) {
  return <div className="flex justify-between gap-4"><dt className="text-ink-muted">{l}</dt><dd className="text-right font-medium">{children ?? '—'}</dd></div>;
}

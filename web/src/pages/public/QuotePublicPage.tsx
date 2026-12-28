import { useEffect, useState } from 'react';
import axios from 'axios';
import { useParams } from 'react-router-dom';
import { CheckCircle2, Download, FileText } from 'lucide-react';
import { Alert, Button, Card, FullPageLoader, TextField } from '@/components/ui';
import { env } from '@/config/env';
import { toApiError } from '@/services/api';
import type { ApiSuccess } from '@/types/api';
import { date, money } from '@/utils/format';

interface PublicQuote {
  company: { name: string; phone: string | null; email: string | null; gstin: string | null; logo_url: string | null };
  quotation_no: string; status: string; quotation_date: string; valid_until: string; customer: string | null; pricing_mode: string;
  discount: string; taxable_amount: string; cgst: string; sgst: string; igst: string; tax_amount: string; grand_total: string; terms: string | null;
  items: { description: string; quantity: string; unit: string | null; rate: string; tax_rate: string; total: string }[];
  accepted_by_name: string | null; accepted_at: string | null; can_respond: boolean;
}

const api = axios.create({ baseURL: env.apiBaseUrl, headers: { Accept: 'application/json' } });

/** Customer view of a quotation (link in the email / WhatsApp). */
export default function QuotePublicPage() {
  const { publicId } = useParams();
  const [q, setQ] = useState<PublicQuote | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [mode, setMode] = useState<'accept' | 'reject' | null>(null);
  const [f, setF] = useState({ name: '', reason: '', agree: false, website: '' });
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [done, setDone] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const load = () => api.get<ApiSuccess<PublicQuote>>(`/public/quotations/${publicId}`).then((r) => setQ(r.data.data))
    .catch((e) => setError(axios.isAxiosError(e) && e.response?.status === 404 ? 'This quotation link is not valid any more.' : toApiError(e).message));
  useEffect(() => { void load(); }, [publicId]); // eslint-disable-line react-hooks/exhaustive-deps

  const respond = async () => {
    setBusy(true);
    try {
      const r = await api.post<ApiSuccess<null>>(`/public/quotations/${publicId}/respond`, { action: mode, name: f.name || null, reason: f.reason || null, agree: f.agree, website: f.website });
      setDone(r.data.message);
      setMode(null);
      void load();
    } catch (e) {
      const a = toApiError(e);
      setErrors(a.errors);
      if (!Object.keys(a.errors).length) setError(a.message);
    } finally {
      setBusy(false);
    }
  };

  if (error && !q) return <div className="mx-auto max-w-md p-6"><Alert tone="danger">{error}</Alert></div>;
  if (!q) return <FullPageLoader />;

  return (
    <div className="min-h-screen bg-background px-4 py-6">
      <div className="mx-auto max-w-3xl space-y-4">
        <div className="flex items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            {q.company.logo_url ? <img src={q.company.logo_url} alt="" className="h-12 w-12 rounded-lg object-contain" /> : <span className="flex h-12 w-12 items-center justify-center rounded-lg bg-secondary-soft text-secondary"><FileText className="h-6 w-6" /></span>}
            <div><h1 className="text-lg font-bold">{q.company.name}</h1><p className="text-xs text-ink-muted">{[q.company.phone, q.company.email].filter(Boolean).join(' · ')}</p></div>
          </div>
          <a href={`${env.apiBaseUrl}/public/quotations/${publicId}/pdf`} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-surface px-3 py-2 text-sm font-semibold"><Download className="h-4 w-4" /> PDF</a>
        </div>

        {done && <Alert tone="success"><span className="inline-flex items-center gap-1"><CheckCircle2 className="h-4 w-4" />{done}</span></Alert>}
        {q.status === 'accepted' && !done && <Alert tone="success">Accepted by {q.accepted_by_name}{q.accepted_at ? ` on ${date(q.accepted_at)}` : ''}.</Alert>}
        {q.status === 'expired' && <Alert tone="warning">This quotation expired on {date(q.valid_until)}. Please contact {q.company.name} for a fresh one.</Alert>}
        {q.status === 'rejected' && !done && <Alert tone="info">This quotation was declined.</Alert>}

        <Card className="p-5">
          <div className="flex flex-wrap justify-between gap-2">
            <div><p className="text-xs uppercase tracking-wide text-ink-muted">Quotation for</p><p className="font-semibold">{q.customer}</p></div>
            <div className="text-right"><p className="font-bold">{q.quotation_no}</p><p className="text-xs text-ink-muted">{date(q.quotation_date)} · valid till {date(q.valid_until)}</p></div>
          </div>
          <div className="mt-4 overflow-x-auto">
            <table className="min-w-full text-sm">
              <thead className="bg-background text-xs font-semibold uppercase text-ink-muted"><tr><th className="px-2 py-2 text-left">Item</th><th className="px-2 py-2 text-right">Qty</th><th className="px-2 py-2 text-right">Rate</th><th className="px-2 py-2 text-right">GST</th><th className="px-2 py-2 text-right">Amount</th></tr></thead>
              <tbody className="divide-y divide-border">
                {q.items.map((i, n) => <tr key={n}><td className="px-2 py-2">{i.description}</td><td className="px-2 py-2 text-right">{Number(i.quantity)} {i.unit}</td><td className="px-2 py-2 text-right">{money(i.rate)}</td><td className="px-2 py-2 text-right">{Number(i.tax_rate)}%</td><td className="px-2 py-2 text-right">{money(i.total)}</td></tr>)}
              </tbody>
            </table>
          </div>
          <dl className="ml-auto mt-4 max-w-xs space-y-1 text-sm">
            <div className="flex justify-between"><dt>Taxable value</dt><dd>{money(q.taxable_amount)}</dd></div>
            <div className="flex justify-between"><dt>GST</dt><dd>{money(q.tax_amount)}</dd></div>
            <div className="flex justify-between border-t border-border pt-2 text-lg font-bold"><dt>Total</dt><dd>{money(q.grand_total)}</dd></div>
          </dl>
          {q.terms && <div className="mt-4 rounded-lg bg-background p-3 text-xs"><p className="mb-1 font-semibold">Terms</p><p className="whitespace-pre-line">{q.terms}</p></div>}
        </Card>

        {q.can_respond && !mode && (
          <div className="flex flex-wrap gap-2">
            <Button size="lg" onClick={() => setMode('accept')}><CheckCircle2 className="h-5 w-5" /> Accept quotation</Button>
            <Button size="lg" variant="outline" onClick={() => setMode('reject')}>Decline</Button>
          </div>
        )}
        {mode && (
          <Card className="space-y-4 p-5">
            {error && <Alert tone="danger">{error}</Alert>}
            {mode === 'accept' ? <>
              <TextField label="Your name" required value={f.name} onChange={(e) => setF({ ...f, name: e.target.value })} error={errors.name?.[0]} />
              <label className="flex items-start gap-2 text-sm"><input type="checkbox" className="mt-0.5 h-4 w-4 accent-secondary" checked={f.agree} onChange={(e) => setF({ ...f, agree: e.target.checked })} />
                I accept this quotation of {money(q.grand_total)} and its terms on behalf of {q.customer}.</label>
              {errors.agree && <p className="field-error">{errors.agree[0]}</p>}
            </> : <TextField label="Reason (optional)" value={f.reason} onChange={(e) => setF({ ...f, reason: e.target.value })} />}
            <input type="text" tabIndex={-1} autoComplete="off" className="hidden" aria-hidden value={f.website} onChange={(e) => setF({ ...f, website: e.target.value })} />
            <div className="flex gap-2"><Button loading={busy} onClick={() => void respond()}>{mode === 'accept' ? 'Confirm acceptance' : 'Decline quotation'}</Button><Button variant="ghost" onClick={() => setMode(null)}>Back</Button></div>
          </Card>
        )}
      </div>
    </div>
  );
}

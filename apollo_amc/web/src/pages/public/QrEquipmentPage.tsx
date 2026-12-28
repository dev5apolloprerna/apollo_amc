import { useEffect, useState } from 'react';
import axios from 'axios';
import { useParams } from 'react-router-dom';
import { CheckCircle2, Mail, Phone, ShieldCheck, ShieldOff, Wrench } from 'lucide-react';
import { Alert, Button, Card, FullPageLoader, TextAreaField, TextField } from '@/components/ui';
import { env } from '@/config/env';
import { toApiError } from '@/services/api';
import type { ApiSuccess } from '@/types/api';
import { date } from '@/utils/format';

interface QrInfo {
  company: { name: string; phone: string | null; email: string | null; logo_url: string | null };
  equipment: { asset_code: string; name: string; brand: string | null; model_no: string | null; serial_no: string | null; category: string | null };
  amc: { covered: boolean; until: string | null };
  warranty: { covered: boolean; until: string } | null;
  last_service_at: string | null;
  open_request: { complaint_no: string; status: string; reported_at: string } | null;
  accepting_requests: boolean;
}

const api = axios.create({ baseURL: env.apiBaseUrl, headers: { Accept: 'application/json' } });

/** Public page opened by scanning the equipment QR sticker. No sign-in. */
export default function QrEquipmentPage() {
  const { publicId } = useParams();
  const [info, setInfo] = useState<QrInfo | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [f, setF] = useState({ name: '', mobile: '', description: '', website: '' });
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [sending, setSending] = useState(false);
  const [done, setDone] = useState<string | null>(null);

  useEffect(() => {
    api.get<ApiSuccess<QrInfo>>(`/public/equipment/${publicId}`).then((r) => setInfo(r.data.data))
      .catch((e) => setError(axios.isAxiosError(e) && e.response?.status === 404 ? 'This QR code is not active.' : toApiError(e).message));
  }, [publicId]);

  const submit = async () => {
    setSending(true);
    try {
      const r = await api.post<ApiSuccess<{ complaint_no: string }>>(`/public/equipment/${publicId}/complaints`, f);
      setDone(r.data.message);
    } catch (e) {
      const a = toApiError(e);
      setErrors(a.errors);
      if (!Object.keys(a.errors).length) setError(a.message);
    } finally {
      setSending(false);
    }
  };

  if (error && !info) return <div className="mx-auto max-w-md p-6"><Alert tone="danger">{error}</Alert></div>;
  if (!info) return <FullPageLoader />;
  const e = info.equipment;

  return (
    <div className="min-h-screen bg-background px-4 py-6">
      <div className="mx-auto max-w-md space-y-4">
        <div className="flex items-center gap-3">
          {info.company.logo_url ? <img src={info.company.logo_url} alt="" className="h-12 w-12 rounded-lg object-contain" /> : <span className="flex h-12 w-12 items-center justify-center rounded-lg bg-secondary-soft text-secondary"><Wrench className="h-6 w-6" /></span>}
          <div>
            <p className="text-xs text-ink-muted">Serviced by</p>
            <h1 className="text-lg font-bold">{info.company.name}</h1>
          </div>
        </div>

        <Card className="p-4">
          <p className="text-xs font-semibold uppercase tracking-wide text-ink-muted">{e.category ?? 'Equipment'} · {e.asset_code}</p>
          <h2 className="text-xl font-bold">{e.name}</h2>
          <p className="text-sm text-ink-muted">{[e.brand, e.model_no].filter(Boolean).join(' ')}{e.serial_no ? ` · S/N ${e.serial_no}` : ''}</p>
          <div className="mt-3 grid gap-2 text-sm">
            <p className="flex items-center gap-2">{info.amc.covered ? <ShieldCheck className="h-4 w-4 text-success" /> : <ShieldOff className="h-4 w-4 text-ink-subtle" />}
              {info.amc.covered ? <>Under maintenance contract till <b>{date(info.amc.until)}</b></> : 'No active maintenance contract'}</p>
            {info.warranty && <p className="flex items-center gap-2">{info.warranty.covered ? <ShieldCheck className="h-4 w-4 text-success" /> : <ShieldOff className="h-4 w-4 text-ink-subtle" />}
              Warranty {info.warranty.covered ? 'till' : 'ended'} <b>{date(info.warranty.until)}</b></p>}
            {info.last_service_at && <p className="text-ink-muted">Last serviced on {date(info.last_service_at)}</p>}
          </div>
          <div className="mt-3 flex flex-wrap gap-2">
            {info.company.phone && <a href={`tel:${info.company.phone}`} className="inline-flex items-center gap-1.5 rounded-lg bg-secondary px-3 py-2 text-sm font-semibold text-white"><Phone className="h-4 w-4" /> Call {info.company.phone}</a>}
            {info.company.email && <a href={`mailto:${info.company.email}`} className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-sm font-semibold"><Mail className="h-4 w-4" /> Email</a>}
          </div>
        </Card>

        {done ? (
          <Alert tone="success" title="Request sent"><span className="inline-flex items-center gap-1"><CheckCircle2 className="h-4 w-4" />{done}</span></Alert>
        ) : info.open_request ? (
          <Alert tone="info" title="A service request is already open">Request {info.open_request.complaint_no} was raised on {date(info.open_request.reported_at)}. The team is working on it.</Alert>
        ) : info.accepting_requests ? (
          <Card className="space-y-4 p-4">
            <h3 className="font-bold">Report a problem</h3>
            {error && <Alert tone="danger">{error}</Alert>}
            <TextField label="Your name" required value={f.name} onChange={(ev) => setF({ ...f, name: ev.target.value })} error={errors.name?.[0]} />
            <TextField label="Mobile number" required inputMode="numeric" maxLength={10} value={f.mobile} onChange={(ev) => setF({ ...f, mobile: ev.target.value.replace(/\D/g, '') })} error={errors.mobile?.[0]} />
            <TextAreaField label="What is the problem?" required rows={4} value={f.description} onChange={(ev) => setF({ ...f, description: ev.target.value })} error={errors.description?.[0]} />
            <input type="text" tabIndex={-1} autoComplete="off" className="hidden" aria-hidden value={f.website} onChange={(ev) => setF({ ...f, website: ev.target.value })} />
            <Button block size="lg" loading={sending} onClick={() => void submit()}>Send service request</Button>
            <p className="text-xs text-ink-subtle">Your name and number are shared only with {info.company.name} to arrange the service.</p>
          </Card>
        ) : (
          <Alert tone="warning">Online requests are not available right now. Please call {info.company.name}.</Alert>
        )}
        <p className="text-center text-xs text-ink-subtle">Powered by {env.appName}</p>
      </div>
    </div>
  );
}

import { useEffect, useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Copy, MessageCircle, Pencil, Send } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Badge, Button, Card, CardHeader, Modal, Skeleton, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchList, fetchOne, send } from '@/services/resources';

interface WaEvent { event_key: string; label: string; audience: string; template_name: string | null; language: string | null; params: string[]; active: boolean; available: string[] }
interface WaSettings {
  plan_allows: boolean; enabled: boolean; ready: boolean; phone_number_id: string | null; business_account_id: string | null; language: string;
  display_phone: string | null; verified_name: string | null; has_token: boolean; has_app_secret: boolean; webhook_url: string; verify_token: string | null;
  usage: { sent: number; delivered: number; read: number; failed: number; total: number }; events: WaEvent[];
}

const copy = async (t: string) => { try { await navigator.clipboard.writeText(t); toast.success('Copied.'); } catch { window.prompt('Copy', t); } };

export default function WhatsAppSettingsPage() {
  const qc = useQueryClient();
  const canEdit = useCanWrite('notifications.manage');
  const q = useQuery({ queryKey: ['whatsapp'], queryFn: () => fetchOne<WaSettings>('/whatsapp') });
  const [f, setF] = useState({ enabled: false, phone_number_id: '', business_account_id: '', access_token: '', app_secret: '', language: 'en' });
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [testTo, setTestTo] = useState('');
  const [edit, setEdit] = useState<WaEvent | null>(null);
  useEffect(() => {
    const s = q.data;
    if (s) setF({ enabled: s.enabled, phone_number_id: s.phone_number_id ?? '', business_account_id: s.business_account_id ?? '', access_token: '', app_secret: '', language: s.language });
  }, [q.data]);
  const refresh = () => void qc.invalidateQueries({ queryKey: ['whatsapp'] });
  const save = useMutation({
    mutationFn: () => send('put', '/whatsapp', { ...f, access_token: f.access_token || null, app_secret: f.app_secret || null, business_account_id: f.business_account_id || null, phone_number_id: f.phone_number_id || null }),
    onSuccess: (r) => { toast.success(r.message); setErrors({}); refresh(); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  const test = useMutation({
    mutationFn: () => send('post', '/whatsapp/test', { to: testTo }),
    onSuccess: (r) => toast.success(r.message),
    onError: (e) => toast.error(toApiError(e).message),
  });

  const s = q.data;
  if (!s) return <Skeleton className="h-96" />;

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">WhatsApp</h1>
        <p className="mt-1 text-sm text-ink-muted">Send visit reminders, complaint updates, quotations and receipts on WhatsApp from your own business number (Meta WhatsApp Cloud API).</p>
      </div>
      {!s.plan_allows && <Alert tone="warning" title="Not in your plan">WhatsApp messages are part of the Business and Enterprise plans. Upgrade under Subscription & billing.</Alert>}
      {s.ready && <Alert tone="success">Connected to <b>{s.display_phone}</b>{s.verified_name ? ` (${s.verified_name})` : ''}. This month: {s.usage.total} sent, {s.usage.delivered + s.usage.read} delivered, {s.usage.failed} failed.</Alert>}

      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader title="Connection" actions={canEdit && <Button size="sm" loading={save.isPending} onClick={() => save.mutate()}>Save</Button>} />
          <fieldset disabled={!canEdit} className="space-y-4 px-5 pb-5">
            <label className="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" className="h-5 w-5 accent-secondary" checked={f.enabled} onChange={(e) => setF({ ...f, enabled: e.target.checked })} /> Send WhatsApp messages</label>
            <TextField label="Phone number ID" placeholder="e.g. 112233445566778" value={f.phone_number_id} onChange={(e) => setF({ ...f, phone_number_id: e.target.value.trim() })} error={errors.phone_number_id?.[0]} />
            <TextField label="WhatsApp Business account ID (optional)" value={f.business_account_id} onChange={(e) => setF({ ...f, business_account_id: e.target.value.trim() })} error={errors.business_account_id?.[0]} />
            <TextField label="Permanent access token" type="password" autoComplete="off" placeholder={s.has_token ? '•••••••• saved — leave blank to keep' : 'System user token from Meta Business settings'}
              value={f.access_token} onChange={(e) => setF({ ...f, access_token: e.target.value })} error={errors.access_token?.[0]} />
            <TextField label="App secret (for delivery status)" type="password" autoComplete="off" placeholder={s.has_app_secret ? '•••••••• saved — leave blank to keep' : 'Meta app → Settings → Basic → App secret'}
              value={f.app_secret} onChange={(e) => setF({ ...f, app_secret: e.target.value })} error={errors.app_secret?.[0]} />
            <TextField label="Default template language" placeholder="en, en_US, hi" value={f.language} onChange={(e) => setF({ ...f, language: e.target.value })} error={errors.language?.[0]} />
          </fieldset>
        </Card>
        <Card>
          <CardHeader title="Webhook & test" />
          <div className="space-y-4 px-5 pb-5 text-sm">
            <p className="text-ink-muted">In Meta → your app → WhatsApp → Configuration, set this callback URL and verify token, then subscribe to <b>messages</b>. It must be a public https address (not localhost).</p>
            <div><p className="field-label">Callback URL</p><div className="flex gap-2"><code className="flex-1 break-all rounded bg-background px-2 py-1.5">{s.webhook_url}</code><Button size="sm" variant="outline" aria-label="Copy URL" onClick={() => void copy(s.webhook_url)}><Copy className="h-4 w-4" /></Button></div></div>
            {s.verify_token && <div><p className="field-label">Verify token</p><div className="flex gap-2"><code className="flex-1 break-all rounded bg-background px-2 py-1.5">{s.verify_token}</code><Button size="sm" variant="outline" aria-label="Copy token" onClick={() => void copy(s.verify_token!)}><Copy className="h-4 w-4" /></Button></div></div>}
            <div className="flex items-end gap-2 border-t border-border pt-4">
              <TextField className="flex-1" label="Send a test (Meta's hello_world template) to" placeholder="98765 43210" value={testTo} onChange={(e) => setTestTo(e.target.value)} />
              <Button disabled={!s.ready || !testTo} loading={test.isPending} onClick={() => test.mutate()}><Send className="h-4 w-4" /> Test</Button>
            </div>
            {!s.ready && <p className="text-xs text-ink-muted">Save a working connection first. With Meta's test number you can only message numbers added as test recipients.</p>}
          </div>
        </Card>
      </div>

      <Card>
        <CardHeader title="Messages per event" description="WhatsApp only allows business-started messages from approved templates. Create a template in Meta (WhatsApp Manager → Message templates), then enter its exact name and the order of its {{1}}, {{2}}… values here." />
        <DataTable rows={s.events} rowKey={(e) => e.event_key}
          columns={[
            { key: 'e', header: 'Event', render: (e) => <><p className="font-semibold">{e.label}</p><Badge tone={e.audience === 'customer' ? 'teal' : 'primary'}>{e.audience === 'customer' ? 'Customer' : 'Staff'}</Badge></> },
            { key: 't', header: 'Template', render: (e) => e.template_name ? <><code>{e.template_name}</code>{e.language && <span className="ml-1 text-xs text-ink-muted">({e.language})</span>}</> : <span className="text-ink-muted">Not sent on WhatsApp</span> },
            { key: 'p', header: 'Values', render: (e) => e.params.length ? <span className="text-xs">{e.params.map((p, i) => `{{${i + 1}}} = ${p}`).join(', ')}</span> : '—' },
            { key: 'x', header: '', align: 'right', render: (e) => canEdit && <Button size="sm" variant="ghost" aria-label="Edit" onClick={() => setEdit(e)}><Pencil className="h-4 w-4" /></Button> },
          ]} />
      </Card>

      <WaLog />
      {edit && <MapModal ev={edit} onClose={() => setEdit(null)} onDone={refresh} />}
    </div>
  );
}

function MapModal({ ev, onClose, onDone }: { ev: WaEvent; onClose: () => void; onDone: () => void }) {
  const [name, setName] = useState(ev.template_name ?? '');
  const [lang, setLang] = useState(ev.language ?? '');
  const [params, setParams] = useState<string[]>(ev.params);
  const save = useMutation({
    mutationFn: (off: boolean) => send('put', `/whatsapp/templates/${ev.event_key}`, off ? { template_name: null } : { template_name: name.trim(), language: lang.trim() || null, params: params.filter(Boolean) }),
    onSuccess: (r) => { toast.success(r.message); onDone(); onClose(); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  return (
    <Modal open onClose={onClose} size="lg" title={ev.label} description="Example Meta template body: “Dear {{1}}, your complaint {{2}} has been registered.”"
      footer={<>{ev.template_name && <Button variant="ghost" onClick={() => save.mutate(true)}>Don't send on WhatsApp</Button>}<Button variant="outline" onClick={onClose}>Cancel</Button><Button disabled={!/^[a-z0-9_]+$/.test(name.trim())} loading={save.isPending} onClick={() => save.mutate(false)}>Save</Button></>}>
      <div className="space-y-4">
        <div className="grid gap-4 sm:grid-cols-2">
          <TextField label="Template name (exactly as in Meta)" placeholder="complaint_registered" value={name} onChange={(e) => setName(e.target.value.toLowerCase())} />
          <TextField label="Language (blank = default)" placeholder="en" value={lang} onChange={(e) => setLang(e.target.value)} />
        </div>
        <div>
          <p className="field-label">Values in order</p>
          <div className="space-y-2">
            {params.map((p, i) => (
              <div key={i} className="flex items-center gap-2">
                <span className="w-12 font-mono text-sm">{`{{${i + 1}}}`}</span>
                <select className="field-input flex-1" value={p} onChange={(e) => setParams(params.map((x, j) => (j === i ? e.target.value : x)))}>
                  {ev.available.map((v) => <option key={v} value={v}>{v.replace(/_/g, ' ')}</option>)}
                </select>
                <Button size="sm" variant="ghost" onClick={() => setParams(params.filter((_, j) => j !== i))}>Remove</Button>
              </div>
            ))}
          </div>
          {params.length < 10 && <Button size="sm" variant="outline" className="mt-2" onClick={() => setParams([...params, ev.available[0] ?? 'customer_name'])}><MessageCircle className="h-4 w-4" /> Add value</Button>}
        </div>
      </div>
    </Modal>
  );
}

function WaLog() {
  const [page, setPage] = useState(1);
  const q = useQuery({ queryKey: ['whatsapp-log', page], queryFn: () => fetchList<{ id: number; to: string; template: string | null; status: string; error: string | null; created_at: string }>('/whatsapp/log', { page }), placeholderData: keepPreviousData });
  return (
    <Card>
      <CardHeader title="Recent WhatsApp messages" />
      <DataTable rows={q.data?.items} loading={q.isLoading} rowKey={(l) => l.id} emptyTitle="No WhatsApp messages yet"
        columns={[
          { key: 'd', header: 'When', render: (l) => new Date(l.created_at).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' }) },
          { key: 'to', header: 'To', render: (l) => `+${l.to}` },
          { key: 't', header: 'Template', render: (l) => <code>{l.template}</code> },
          { key: 's', header: 'Status', render: (l) => <><StatusBadge status={l.status} />{l.error && <p className="mt-1 max-w-sm text-xs text-danger">{l.error}</p>}</> },
        ]} />
      {q.data && q.data.pagination.last_page > 1 && <Pagination meta={q.data.pagination} onPage={setPage} />}
    </Card>
  );
}

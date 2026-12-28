import { useEffect, useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Mail, Pencil, Bell } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Badge, Button, Card, Modal, Tabs, TextAreaField, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchList, fetchOne, send } from '@/services/resources';
import { label } from '@/utils/format';

interface EventSetting { event_key: string; label: string; audience: 'staff' | 'customer'; channels: { channel: string; enabled: boolean }[]; subject: string; body: string; customised: boolean; variables: string[] }
interface LogRow { id: number; channel: string; recipient: string; status: string; skip_reason: string | null; error: string | null; title: string | null; created_at: string; sent_at: string | null }

export default function NotificationSettingsPage() {
  const [tab, setTab] = useState<'events' | 'log'>('events');
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Notifications</h1>
        <p className="mt-1 text-sm text-ink-muted">Choose which emails and in-app alerts go out, and change their wording. WhatsApp and SMS can be connected later.</p>
      </div>
      <Card>
        <div className="px-4"><Tabs<'events' | 'log'> value={tab} onChange={setTab} tabs={[{ key: 'events', label: 'Events & templates' }, { key: 'log', label: 'Delivery log' }]} /></div>
        {tab === 'events' ? <Events /> : <Log />}
      </Card>
    </div>
  );
}

function Events() {
  const qc = useQueryClient();
  const canEdit = useCanWrite('notifications.manage');
  const q = useQuery({ queryKey: ['notification-settings'], queryFn: () => fetchOne<EventSetting[]>('/notification-settings') });
  const [edit, setEdit] = useState<EventSetting | null>(null);
  const toggle = useMutation({
    mutationFn: (p: { event_key: string; channel: string; enabled: boolean }) => send('put', '/notification-settings', { preferences: [p] }),
    onSuccess: () => void qc.invalidateQueries({ queryKey: ['notification-settings'] }),
    onError: (e) => toast.error(toApiError(e).message),
  });
  return (
    <>
      <div className="px-5 pt-4"><Alert tone="info">Emails go out from the address set in the server's mail settings (<code>MAIL_*</code> in <code>.env</code>). On a local PC with <code>MAIL_MAILER=log</code> they are written to <code>storage/logs/laravel.log</code> instead of being sent.</Alert></div>
      <DataTable rows={q.data} loading={q.isLoading} rowKey={(e) => e.event_key}
        columns={[
          { key: 'e', header: 'Event', render: (e) => <><p className="font-semibold">{e.label}</p><p className="text-xs text-ink-muted">{e.subject}</p></> },
          { key: 'a', header: 'To', render: (e) => <Badge tone={e.audience === 'customer' ? 'teal' : 'primary'}>{e.audience === 'customer' ? 'Customer' : 'Staff'}</Badge> },
          { key: 'c', header: 'Channels', render: (e) => (
            <div className="flex flex-wrap gap-3">
              {e.channels.map((c) => (
                <label key={c.channel} className="flex items-center gap-1.5 text-sm">
                  <input type="checkbox" className="h-4 w-4 accent-secondary" disabled={!canEdit} checked={c.enabled} onChange={(ev) => toggle.mutate({ event_key: e.event_key, channel: c.channel, enabled: ev.target.checked })} />
                  {c.channel === 'email' ? <Mail className="h-3.5 w-3.5" /> : <Bell className="h-3.5 w-3.5" />}{c.channel === 'in_app' ? 'In-app' : label(c.channel)}
                </label>
              ))}
            </div>
          ) },
          { key: 't', header: 'Wording', render: (e) => (e.customised ? <Badge tone="teal">Customised</Badge> : <span className="text-xs text-ink-muted">Default</span>) },
          { key: 'x', header: '', align: 'right', render: (e) => canEdit && <Button size="sm" variant="ghost" aria-label="Edit wording" onClick={() => setEdit(e)}><Pencil className="h-4 w-4" /></Button> },
        ]} />
      {edit && <TemplateModal ev={edit} onClose={() => setEdit(null)} onDone={() => void qc.invalidateQueries({ queryKey: ['notification-settings'] })} />}
    </>
  );
}

function TemplateModal({ ev, onClose, onDone }: { ev: EventSetting; onClose: () => void; onDone: () => void }) {
  const [f, setF] = useState({ subject: ev.subject, body: ev.body });
  useEffect(() => setF({ subject: ev.subject, body: ev.body }), [ev]);
  const save = useMutation({
    mutationFn: (reset: boolean) => send('put', `/notification-templates/${ev.event_key}`, { ...f, reset }),
    onSuccess: (r) => { toast.success(r.message); onDone(); onClose(); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  return (
    <Modal open onClose={onClose} size="lg" title={ev.label} description="Use {{variable}} placeholders; they are filled in when the message is sent."
      footer={<>{ev.customised && <Button variant="ghost" onClick={() => save.mutate(true)}>Reset to default</Button>}<Button variant="outline" onClick={onClose}>Cancel</Button><Button loading={save.isPending} onClick={() => save.mutate(false)}>Save</Button></>}>
      <div className="space-y-4">
        <TextField label="Subject / title" value={f.subject} onChange={(e) => setF({ ...f, subject: e.target.value })} />
        <TextAreaField label="Message" rows={6} value={f.body} onChange={(e) => setF({ ...f, body: e.target.value })} />
        <div className="flex flex-wrap gap-1.5 text-xs">{ev.variables.map((v) => <button key={v} type="button" className="rounded bg-background px-2 py-1 font-mono" onClick={() => setF({ ...f, body: `${f.body} {{${v}}}` })}>{`{{${v}}}`}</button>)}</div>
      </div>
    </Modal>
  );
}

function Log() {
  const [page, setPage] = useState(1);
  const [status, setStatus] = useState('');
  const q = useQuery({ queryKey: ['notification-logs', page, status], queryFn: () => fetchList<LogRow>('/notification-logs', { page, status }), placeholderData: keepPreviousData });
  return (
    <>
      <div className="flex gap-2 px-5 pt-4">
        <select aria-label="Status" className="field-input w-auto py-2" value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}>
          <option value="">All statuses</option>{['sent', 'delivered', 'failed', 'skipped'].map((s) => <option key={s} value={s}>{label(s)}</option>)}
        </select>
      </div>
      <DataTable rows={q.data?.items} loading={q.isLoading} rowKey={(l) => l.id} emptyTitle="Nothing sent yet"
        columns={[
          { key: 'd', header: 'When', render: (l) => new Date(l.created_at).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' }) },
          { key: 'c', header: 'Channel', render: (l) => (l.channel === 'in_app' ? 'In-app' : label(l.channel)) },
          { key: 'r', header: 'To', render: (l) => l.recipient },
          { key: 't', header: 'Message', render: (l) => l.title ?? '—' },
          { key: 's', header: 'Status', render: (l) => <><StatusBadge status={l.status} />{(l.error || l.skip_reason) && <p className="mt-1 max-w-xs truncate text-xs text-danger" title={l.error ?? l.skip_reason ?? ''}>{l.skip_reason === 'no_email' ? 'No email address' : l.error ?? l.skip_reason}</p>}</> },
        ]} />
      {q.data && q.data.pagination.last_page > 1 && <Pagination meta={q.data.pagination} onPage={setPage} />}
    </>
  );
}

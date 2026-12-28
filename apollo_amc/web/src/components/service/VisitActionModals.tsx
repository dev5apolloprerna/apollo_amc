import { useState } from 'react';
import { useMutation } from '@tanstack/react-query';
import { toast } from 'sonner';
import { Button, Modal, TextField } from '@/components/ui';
import { toApiError } from '@/services/api';
import { send } from '@/services/resources';
import { TechnicianSelect } from './TechnicianSelect';

const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);

export function AssignModal({ visitIds, date, current, onClose, onDone }: { visitIds: number[] | null; date?: string; current?: number | null; onClose: () => void; onDone: () => void }) {
  const [tech, setTech] = useState(current ? String(current) : '');
  const [note, setNote] = useState('');
  const m = useMutation({
    mutationFn: () => (visitIds!.length === 1
      ? send('post', `/service-visits/${visitIds![0]}/assign`, { technician_id: Number(tech), note: note || null })
      : send('post', '/service-visits/bulk-assign', { visit_ids: visitIds, technician_id: Number(tech) })),
    onSuccess: (r) => { toast.success(r.message); onDone(); onClose(); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  return (
    <Modal open={visitIds !== null} onClose={onClose} size="sm" title={visitIds && visitIds.length > 1 ? `Assign ${visitIds.length} visits` : 'Assign technician'}
      footer={<><Button variant="outline" onClick={onClose}>Cancel</Button><Button disabled={!tech} loading={m.isPending} onClick={() => m.mutate()}>Assign</Button></>}>
      <div className="space-y-4">
        <TechnicianSelect value={tech} onChange={setTech} date={date} required />
        {visitIds?.length === 1 && <TextField label="Note for the technician" value={note} onChange={(e) => setNote(e.target.value)} />}
      </div>
    </Modal>
  );
}

export function RescheduleModal({ visitId, date, time, onClose, onDone }: { visitId: number | null; date?: string; time?: string | null; onClose: () => void; onDone: () => void }) {
  const [f, setF] = useState({ date: date && date >= today() ? date : today(), time: time ?? '', reason: '' });
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const m = useMutation({
    mutationFn: () => send('post', `/service-visits/${visitId}/reschedule`, { scheduled_date: f.date, scheduled_time: f.time || null, reason: f.reason }),
    onSuccess: (r) => { toast.success(r.message); onDone(); onClose(); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  return (
    <Modal open={visitId !== null} onClose={onClose} size="sm" title="Reschedule visit"
      footer={<><Button variant="outline" onClick={onClose}>Cancel</Button><Button loading={m.isPending} disabled={f.reason.trim().length < 3} onClick={() => m.mutate()}>Reschedule</Button></>}>
      <div className="grid gap-4 sm:grid-cols-2">
        <TextField label="New date" type="date" min={today()} value={f.date} onChange={(e) => setF({ ...f, date: e.target.value })} error={errors.scheduled_date?.[0]} />
        <TextField label="Time" type="time" value={f.time} onChange={(e) => setF({ ...f, time: e.target.value })} />
        <TextField className="sm:col-span-2" label="Reason" required placeholder="e.g. Customer site closed" value={f.reason} onChange={(e) => setF({ ...f, reason: e.target.value })} error={errors.reason?.[0]} />
      </div>
    </Modal>
  );
}

export function ReasonModal({ open, title, confirmLabel, onClose, onConfirm, loading }: { open: boolean; title: string; confirmLabel: string; onClose: () => void; onConfirm: (reason: string) => void; loading?: boolean }) {
  const [reason, setReason] = useState('');
  return (
    <Modal open={open} onClose={onClose} size="sm" title={title}
      footer={<><Button variant="outline" onClick={onClose}>Back</Button><Button variant="danger" loading={loading} disabled={reason.trim().length < 3} onClick={() => onConfirm(reason)}>{confirmLabel}</Button></>}>
      <TextField label="Reason" required value={reason} onChange={(e) => setReason(e.target.value)} />
    </Modal>
  );
}

export { today };

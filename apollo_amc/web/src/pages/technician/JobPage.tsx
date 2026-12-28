import { useEffect, useMemo, useRef, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Camera, CheckCircle2, MapPin, Phone, Play, Plus, Trash2, X } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Badge, Button, Card, CardHeader, SelectField, Skeleton, TextAreaField, TextField } from '@/components/ui';
import { StatusBadge } from '@/components/data/StatusBadge';
import { SignaturePad } from '@/components/service/SignaturePad';
import { companyApi, toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { ApiSuccess } from '@/types/api';
import type { ChecklistQuestionDef, JobPayload } from '@/types/service';
import { cn } from '@/utils/cn';
import { compressImage, currentPosition } from '@/utils/image';
import { date, label } from '@/utils/format';

interface Answer { answer: string; is_na: boolean; remarks: string }
interface Part { part_name: string; part_code: string; quantity: string; unit: string; is_chargeable: boolean; unit_price: string }
interface Draft { answers: Record<number, Answer>; work: string; findings: string; recs: string; next: string; parts: Part[]; followUp: boolean; eqStatus: string; signer: string; designation: string; ack: string }

const OPEN = ['scheduled', 'assigned', 'customer_confirmed', 'overdue'];
const blankDraft: Draft = { answers: {}, work: '', findings: '', recs: '', next: '', parts: [], followUp: false, eqStatus: '', signer: '', designation: '', ack: 'signature' };

/** Mobile-first job screen: start → checklist → notes/parts → photos → signature → submit. */
export default function JobPage() {
  const { id } = useParams();
  const nav = useNavigate();
  const qc = useQueryClient();
  const q = useQuery({ queryKey: ['job', id], queryFn: () => fetchOne<JobPayload>(`/service-visits/${id}/job`) });
  const draftKey = `apollo-job-${id}`;
  const [d, setD] = useState<Draft>(() => { try { return { ...blankDraft, ...JSON.parse(localStorage.getItem(draftKey) ?? '{}') }; } catch { return blankDraft; } });
  const [before, setBefore] = useState<File[]>([]);
  const [after, setAfter] = useState<File[]>([]);
  const [signature, setSignature] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  useEffect(() => { try { localStorage.setItem(draftKey, JSON.stringify(d)); } catch { /* private mode */ } }, [d, draftKey]);

  const start = useMutation({
    mutationFn: async () => send('post', `/service-visits/${id}/start`, (await currentPosition()) ?? {}),
    onSuccess: (r) => { toast.success(r.message); void q.refetch(); },
    onError: (e) => toast.error(toApiError(e).message),
  });

  const submit = useMutation({
    mutationFn: async () => {
      const pos = await currentPosition();
      const answers = Object.entries(d.answers).map(([qid, a]) => ({ question_id: Number(qid), answer: a.answer === '' ? null : a.answer, is_na: a.is_na, remarks: a.remarks || null }));
      const payload = {
        work_performed: d.work, findings: d.findings || null, recommendations: d.recs || null, next_service_date: d.next || null,
        follow_up_required: d.followUp, equipment_status: d.eqStatus || null, answers,
        parts: d.parts.filter((p) => p.part_name.trim()).map((p) => ({ part_name: p.part_name, part_code: p.part_code || null, quantity: Number(p.quantity) || 1, unit: p.unit || null,
          is_chargeable: p.is_chargeable, unit_price: p.unit_price === '' ? null : Number(p.unit_price) })),
        signature: d.ack === 'signature' ? signature : null, signer_name: d.signer || null, signer_designation: d.designation || null,
        acknowledgment_method: d.ack === 'signature' && !signature ? 'none' : d.ack, ...(pos ?? {}),
      };
      const fd = new FormData();
      fd.append('payload', JSON.stringify(payload));
      before.forEach((f) => fd.append('before[]', f));
      after.forEach((f) => fd.append('after[]', f));
      return (await companyApi.post<ApiSuccess<{ report_id: number }>>(`/service-visits/${id}/report`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })).data;
    },
    onSuccess: (r) => {
      try { localStorage.removeItem(draftKey); } catch { /* ignore */ }
      toast.success(r.message);
      void qc.invalidateQueries({ queryKey: ['service-visits'] });
      void qc.invalidateQueries({ queryKey: ['tech-summary'] });
      nav(`/service-reports/${r.data.report_id}`, { replace: true });
    },
    onError: (e) => {
      const a = toApiError(e);
      setErrors(a.errors);
      toast.error(a.message);
      const first = Object.keys(a.errors)[0];
      if (first) document.getElementById(`f-${first}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    },
  });

  const questions = useMemo(() => q.data?.checklists.flatMap((c) => c.questions) ?? [], [q.data]);
  const missing = questions.filter((x) => x.is_required && x.type !== 'not_applicable' && !d.answers[x.id]?.is_na && !(d.answers[x.id]?.answer ?? '').trim()).length;

  if (!q.data) return <Skeleton className="h-96" />;
  const { visit: v, contacts, can_work: canWork } = q.data;
  const started = v.status === 'in_progress';
  const workable = canWork && (started || OPEN.includes(v.status));
  const setAns = (qid: number, patch: Partial<Answer>) => setD((p) => ({ ...p, answers: { ...p.answers, [qid]: { answer: '', is_na: false, remarks: '', ...p.answers[qid], ...patch } } }));
  const addr = v.location ? [v.location.address_line1, v.location.city, v.location.pincode].filter(Boolean).join(', ') : null;
  const mapUrl = v.location ? `https://www.google.com/maps/search/?api=1&query=${v.location.latitude && v.location.longitude ? `${v.location.latitude},${v.location.longitude}` : encodeURIComponent(addr ?? '')}` : null;
  const phone = v.location?.contact_phone || contacts[0]?.mobile || v.customer?.mobile;

  return (
    <div className="mx-auto max-w-3xl space-y-4 pb-24">
      <Link to="/technician/dashboard" className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> My jobs</Link>

      <Card className="p-4">
        <div className="flex items-start justify-between gap-3">
          <div>
            <p className="text-xs font-semibold uppercase tracking-wide text-ink-muted">{label(v.kind)} · {v.visit_no}</p>
            <h1 className="text-xl font-bold">{v.customer?.name}</h1>
            <p className="text-sm text-ink-muted">{v.location?.name}{addr ? ` — ${addr}` : ''}</p>
            <p className="mt-1 text-sm">{date(v.scheduled_date)}{v.scheduled_time ? ` · ${v.scheduled_time}` : ''}</p>
          </div>
          <StatusBadge status={v.status} />
        </div>
        <div className="mt-3 flex flex-wrap gap-2">
          {phone && <a href={`tel:${phone}`} className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-sm font-semibold"><Phone className="h-4 w-4" /> Call</a>}
          {mapUrl && <a href={mapUrl} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-sm font-semibold"><MapPin className="h-4 w-4" /> Directions</a>}
        </div>
        {v.complaint && <div className="mt-3 rounded-lg bg-warning-soft p-3 text-sm"><b>{v.complaint.complaint_no}</b> <StatusBadge status={v.complaint.priority} /><p className="mt-1">{v.complaint.description}</p></div>}
        {v.contract && <p className="mt-2 text-xs text-ink-muted">AMC {v.contract.contract_no} · spare parts {label(v.contract.parts_coverage).toLowerCase()}</p>}
      </Card>

      <Card className="p-4">
        <h2 className="mb-2 font-bold">Equipment ({v.equipment.length})</h2>
        <ul className="space-y-2 text-sm">
          {v.equipment.map((e) => <li key={e.id} className="rounded-lg border border-border px-3 py-2"><b>{e.name}</b> <span className="text-ink-muted">· {e.asset_code}{e.category ? ` · ${e.category}` : ''}{e.serial_no ? ` · S/N ${e.serial_no}` : ''}</span></li>)}
        </ul>
      </Card>

      {!canWork && <Alert tone="info">This visit is assigned to someone else.</Alert>}
      {v.report && <Alert tone="success" title="Completed">Report <Link className="font-semibold underline" to={`/service-reports/${v.report.id}`}>{v.report.report_no}</Link> was submitted.</Alert>}
      {workable && !started && (
        <Button size="lg" block loading={start.isPending} onClick={() => start.mutate()}><Play className="h-5 w-5" /> Start visit (I have arrived)</Button>
      )}

      {workable && started && (
        <>
          {q.data.checklists.map((cl) => (
            <Card key={cl.version_id}>
              <CardHeader title={cl.name} description={`${cl.questions.length} checks`} />
              <div className="divide-y divide-border">
                {cl.questions.map((x) => <QuestionRow key={x.id} q={x} a={d.answers[x.id]} onChange={(p) => setAns(x.id, p)} error={errors[`answers.${x.id}`]?.[0]} />)}
              </div>
            </Card>
          ))}

          <Card className="space-y-4 p-4">
            <h2 className="font-bold">Work done</h2>
            <div id="f-work_performed"><TextAreaField label="Work performed" required rows={4} value={d.work} onChange={(e) => setD({ ...d, work: e.target.value })} error={errors.work_performed?.[0]} /></div>
            <TextAreaField label="Findings / problem found" value={d.findings} onChange={(e) => setD({ ...d, findings: e.target.value })} />
            <TextAreaField label="Recommendations to customer" value={d.recs} onChange={(e) => setD({ ...d, recs: e.target.value })} />
            <div className="grid gap-4 sm:grid-cols-2">
              <TextField label="Next service due" type="date" value={d.next} onChange={(e) => setD({ ...d, next: e.target.value })} />
              <SelectField label="Equipment condition now" placeholder="No change" value={d.eqStatus} onChange={(e) => setD({ ...d, eqStatus: e.target.value })}
                options={[{ value: 'active', label: 'Working' }, { value: 'under_repair', label: 'Under repair' }, { value: 'inactive', label: 'Not in use' }]} />
            </div>
            <label className="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" className="h-5 w-5 accent-secondary" checked={d.followUp} onChange={(e) => setD({ ...d, followUp: e.target.checked })} /> Another visit is needed (parts pending / not fixed)</label>
          </Card>

          <Card className="p-4">
            <div className="mb-3 flex items-center justify-between"><h2 className="font-bold">Parts used</h2>
              <Button size="sm" variant="outline" onClick={() => setD({ ...d, parts: [...d.parts, { part_name: '', part_code: '', quantity: '1', unit: 'nos', is_chargeable: false, unit_price: '' }] })}><Plus className="h-4 w-4" /> Add part</Button></div>
            {d.parts.length === 0 && <p className="text-sm text-ink-muted">No parts used.</p>}
            <div className="space-y-3">
              {d.parts.map((p, i) => {
                const up = (patch: Partial<Part>) => setD({ ...d, parts: d.parts.map((x, j) => (j === i ? { ...x, ...patch } : x)) });
                return (
                  <div key={i} className="grid grid-cols-2 gap-2 rounded-lg border border-border p-3 sm:grid-cols-6">
                    <TextField className="col-span-2 sm:col-span-3" label="Part" value={p.part_name} onChange={(e) => up({ part_name: e.target.value })} error={errors[`parts.${i}.part_name`]?.[0]} />
                    <TextField label="Qty" type="number" min={0} step="any" value={p.quantity} onChange={(e) => up({ quantity: e.target.value })} />
                    <TextField label="Unit" value={p.unit} onChange={(e) => up({ unit: e.target.value })} />
                    <TextField label="Rate ₹" type="number" min={0} value={p.unit_price} onChange={(e) => up({ unit_price: e.target.value })} />
                    <label className="col-span-2 flex items-center gap-2 text-sm sm:col-span-5"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={p.is_chargeable} onChange={(e) => up({ is_chargeable: e.target.checked })} /> Chargeable to customer</label>
                    <button type="button" className="justify-self-end" aria-label="Remove part" onClick={() => setD({ ...d, parts: d.parts.filter((_, j) => j !== i) })}><Trash2 className="h-4 w-4 text-danger" /></button>
                  </div>
                );
              })}
            </div>
          </Card>

          <Card className="space-y-4 p-4" id="f-photos">
            <h2 className="font-bold">Photos <span className="text-sm font-normal text-ink-muted">(up to 10)</span></h2>
            <PhotoPicker title="Before" files={before} onChange={setBefore} max={10 - after.length} />
            <PhotoPicker title="After" files={after} onChange={setAfter} max={10 - before.length} />
            {errors.photos && <p className="field-error">{errors.photos[0]}</p>}
          </Card>

          <Card className="space-y-4 p-4" id="f-signature">
            <h2 className="font-bold">Customer acknowledgement</h2>
            <div className="flex flex-wrap gap-2">
              {[['signature', 'Signature'], ['verbal', 'Verbal OK'], ['none', 'Customer not available']].map(([k, l]) => (
                <button key={k} type="button" onClick={() => setD({ ...d, ack: k! })} className={cn('rounded-full border px-3 py-1.5 text-sm font-semibold', d.ack === k ? 'border-secondary bg-secondary text-white' : 'border-border')}>{l}</button>
              ))}
            </div>
            {d.ack !== 'none' && (
              <div className="grid gap-3 sm:grid-cols-2">
                <TextField label="Name" value={d.signer} onChange={(e) => setD({ ...d, signer: e.target.value })} error={errors.signer_name?.[0]} />
                <TextField label="Designation" value={d.designation} onChange={(e) => setD({ ...d, designation: e.target.value })} />
              </div>
            )}
            {d.ack === 'signature' && <SignaturePad onChange={setSignature} />}
            {errors.signature && <p className="field-error">{errors.signature[0]}</p>}
          </Card>

          <div className="fixed inset-x-0 bottom-0 z-20 border-t border-border bg-surface/95 p-3 backdrop-blur">
            <div className="mx-auto flex max-w-3xl items-center gap-3">
              <p className="flex-1 text-sm text-ink-muted">{missing > 0 ? `${missing} required check${missing === 1 ? '' : 's'} left` : 'Checklist complete'}</p>
              <Button size="lg" loading={submit.isPending} disabled={!d.work.trim()} onClick={() => submit.mutate()}><CheckCircle2 className="h-5 w-5" /> Complete visit</Button>
            </div>
          </div>
        </>
      )}
    </div>
  );
}

function QuestionRow({ q, a, onChange, error }: { q: ChecklistQuestionDef; a: Answer | undefined; onChange: (p: Partial<Answer>) => void; error?: string }) {
  const [showRemark, setShowRemark] = useState(Boolean(a?.remarks));
  const value = a?.answer ?? '';
  const na = a?.is_na ?? false;
  const out = q.type === 'numeric' && value !== '' && ((q.min_value != null && Number(value) < q.min_value) || (q.max_value != null && Number(value) > q.max_value));
  const bad = ['no', 'fail', 'poor'].includes(value);
  return (
    <div id={`f-answers.${q.id}`} className={cn('space-y-2 px-4 py-3', error && 'bg-danger-soft/40')}>
      <p className="text-sm font-semibold">{q.question}{q.is_required && q.type !== 'not_applicable' && <span className="ml-0.5 text-danger">*</span>}</p>
      {!na && (q.type === 'numeric' ? (
        <div className="flex items-center gap-2">
          <input type="number" inputMode="decimal" step="any" className={cn('field-input w-40', out && 'border-danger')} value={value} onChange={(e) => onChange({ answer: e.target.value })} />
          <span className="text-sm text-ink-muted">{q.unit}{q.min_value != null || q.max_value != null ? ` (normal ${q.min_value ?? '…'}–${q.max_value ?? '…'})` : ''}</span>
          {out && <Badge tone="danger">Out of range</Badge>}
        </div>
      ) : q.type === 'text' ? (
        <input className="field-input" value={value} onChange={(e) => onChange({ answer: e.target.value })} />
      ) : q.type === 'not_applicable' ? null : (
        <div className="flex flex-wrap gap-2">
          {(q.options ?? []).map((o) => (
            <button key={o} type="button" onClick={() => onChange({ answer: value === o ? '' : o })}
              className={cn('min-w-[4.5rem] rounded-lg border px-3 py-2 text-sm font-semibold capitalize',
                value === o ? (['no', 'fail', 'poor'].includes(o) ? 'border-danger bg-danger text-white' : 'border-secondary bg-secondary text-white') : 'border-border')}>
              {o}
            </button>
          ))}
        </div>
      ))}
      <div className="flex flex-wrap items-center gap-3 text-xs">
        {q.allow_na && <label className="flex items-center gap-1.5"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={na} onChange={(e) => onChange({ is_na: e.target.checked })} /> Not applicable</label>}
        {!showRemark && <button type="button" className="text-secondary" onClick={() => setShowRemark(true)}>+ remark</button>}
      </div>
      {(showRemark || bad || out) && <input className="field-input py-1.5 text-sm" placeholder={bad || out ? 'What is wrong? (recommended)' : 'Remark'} value={a?.remarks ?? ''} onChange={(e) => onChange({ remarks: e.target.value })} />}
      {error && <p className="field-error">{error}</p>}
    </div>
  );
}

function PhotoPicker({ title, files, onChange, max }: { title: string; files: File[]; onChange: (f: File[]) => void; max: number }) {
  const ref = useRef<HTMLInputElement>(null);
  const [busy, setBusy] = useState(false);
  const urls = useMemo(() => files.map((f) => URL.createObjectURL(f)), [files]);
  useEffect(() => () => urls.forEach((u) => URL.revokeObjectURL(u)), [urls]);
  return (
    <div>
      <p className="field-label">{title}</p>
      <div className="flex flex-wrap gap-2">
        {urls.map((u, i) => (
          <div key={u} className="relative h-20 w-20 overflow-hidden rounded-lg border border-border">
            <img src={u} alt={`${title} ${i + 1}`} className="h-full w-full object-cover" />
            <button type="button" aria-label="Remove photo" className="absolute right-0.5 top-0.5 rounded-full bg-ink/70 p-0.5 text-white" onClick={() => onChange(files.filter((_, j) => j !== i))}><X className="h-3.5 w-3.5" /></button>
          </div>
        ))}
        {files.length < max + files.length && max > 0 && (
          <button type="button" disabled={busy} onClick={() => ref.current?.click()} className="flex h-20 w-20 flex-col items-center justify-center rounded-lg border-2 border-dashed border-border text-xs text-ink-muted">
            <Camera className="h-5 w-5" />{busy ? '…' : 'Add'}
          </button>
        )}
      </div>
      <input ref={ref} type="file" accept="image/*" capture="environment" multiple className="hidden" onChange={async (e) => {
        const picked = Array.from(e.target.files ?? []).slice(0, Math.max(0, max));
        e.target.value = '';
        setBusy(true);
        const small = await Promise.all(picked.map((f) => compressImage(f)));
        setBusy(false);
        onChange([...files, ...small]);
      }} />
    </div>
  );
}

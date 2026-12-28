import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { ArrowDown, ArrowUp, ClipboardList, Pencil, Plus, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { Badge, Button, Card, CardHeader, Modal, SelectField, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { EquipmentCategory } from '@/types/core';
import type { ChecklistQuestionDef, ChecklistRow, ServiceType } from '@/types/service';
import { label } from '@/utils/format';

const QTYPES = [
  { value: 'yes_no', label: 'Yes / No' }, { value: 'pass_fail', label: 'Pass / Fail' }, { value: 'good_average_poor', label: 'Good / Average / Poor' },
  { value: 'numeric', label: 'Reading (number)' }, { value: 'multiple_choice', label: 'Choose from list' }, { value: 'text', label: 'Text' },
];

type Q = Omit<ChecklistQuestionDef, 'id' | 'options' | 'min_value' | 'max_value'> & { optionsText: string; min_value: string; max_value: string };
type Form = { id: number; name: string; equipment_category_id: string; service_type_id: string; is_active: boolean; is_default: boolean; questions: Q[] };
const blankQ: Q = { question: '', type: 'yes_no', is_required: true, allow_na: false, unit: '', optionsText: '', min_value: '', max_value: '' };

export default function ChecklistsPage() {
  const qc = useQueryClient();
  const canCreate = useCanWrite('checklists.create');
  const canEdit = useCanWrite('checklists.edit');
  const canDelete = useCanWrite('checklists.delete');
  const list = useQuery({ queryKey: ['checklists'], queryFn: () => fetchOne<ChecklistRow[]>('/checklists') });
  const cats = useQuery({ queryKey: ['equipment-categories'], queryFn: () => fetchOne<EquipmentCategory[]>('/equipment-categories') });
  const types = useQuery({ queryKey: ['service-types'], queryFn: () => fetchOne<ServiceType[]>('/service-types') });
  const [form, setForm] = useState<Form | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});

  const open = async (row?: ChecklistRow) => {
    setErrors({});
    if (!row) { setForm({ id: 0, name: '', equipment_category_id: '', service_type_id: '', is_active: true, is_default: true, questions: [{ ...blankQ }] }); return; }
    const d = await fetchOne<{ name: string; is_active: boolean; is_default: boolean; equipment_category_id: number | null; service_type_id: number | null; questions: ChecklistQuestionDef[] }>(`/checklists/${row.id}`);
    setForm({ id: row.id, name: d.name, equipment_category_id: d.equipment_category_id ? String(d.equipment_category_id) : '', service_type_id: d.service_type_id ? String(d.service_type_id) : '',
      is_active: d.is_active, is_default: d.is_default,
      questions: d.questions.map((x) => ({ question: x.question, type: x.type, is_required: x.is_required, allow_na: x.allow_na, unit: x.unit ?? '', optionsText: (x.options ?? []).join(', '),
        min_value: x.min_value == null ? '' : String(x.min_value), max_value: x.max_value == null ? '' : String(x.max_value) })) });
  };

  const save = useMutation({
    mutationFn: (f: Form) => {
      const body = {
        name: f.name, equipment_category_id: f.equipment_category_id ? Number(f.equipment_category_id) : null, service_type_id: f.service_type_id ? Number(f.service_type_id) : null,
        is_active: f.is_active, is_default: f.is_default,
        questions: f.questions.map((x) => ({ question: x.question, type: x.type, is_required: x.is_required, allow_na: x.allow_na, unit: x.unit || null,
          options: x.type === 'multiple_choice' ? x.optionsText.split(',').map((o) => o.trim()).filter(Boolean) : null,
          min_value: x.type === 'numeric' && x.min_value !== '' ? Number(x.min_value) : null, max_value: x.type === 'numeric' && x.max_value !== '' ? Number(x.max_value) : null })),
      };
      return f.id ? send('put', `/checklists/${f.id}`, body) : send('post', '/checklists', body);
    },
    onSuccess: (r) => { toast.success(r.message); setForm(null); void qc.invalidateQueries({ queryKey: ['checklists'] }); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  const del = useMutation({
    mutationFn: (id: number) => send('delete', `/checklists/${id}`),
    onSuccess: (r) => { toast.success(r.message); void qc.invalidateQueries({ queryKey: ['checklists'] }); },
    onError: (e) => toast.error(toApiError(e).message),
  });

  const setQ = (i: number, patch: Partial<Q>) => form && setForm({ ...form, questions: form.questions.map((x, j) => (j === i ? { ...x, ...patch } : x)) });
  const move = (i: number, dir: -1 | 1) => { if (!form) return; const a = [...form.questions]; const [it] = a.splice(i, 1); a.splice(i + dir, 0, it!); setForm({ ...form, questions: a }); };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Service checklists</h1>
          <p className="mt-1 text-sm text-ink-muted">What technicians check on each visit. The default checklist of an equipment type is used automatically.</p>
        </div>
        {canCreate && <Button onClick={() => open()}><Plus className="h-4 w-4" /> New checklist</Button>}
      </div>
      <Card>
        <DataTable rows={list.data} loading={list.isLoading} rowKey={(c) => c.id} emptyIcon={ClipboardList} emptyTitle="No checklists yet"
          columns={[
            { key: 'name', header: 'Checklist', render: (c) => <><p className="font-semibold">{c.name}</p><p className="text-xs text-ink-muted">{c.questions_count} questions · version {c.version ?? '—'}</p></> },
            { key: 'cat', header: 'Equipment type', render: (c) => <>{c.equipment_category?.name ?? 'Any'}{c.is_default && <Badge tone="teal" className="ml-1">Default</Badge>}</> },
            { key: 'type', header: 'Service type', render: (c) => c.service_type?.name ?? 'Any' },
            { key: 'active', header: 'Status', render: (c) => (c.is_active ? <Badge tone="success">Active</Badge> : <Badge>Inactive</Badge>) },
            { key: 'a', header: '', align: 'right', render: (c) => (
              <div className="flex justify-end gap-1">
                {canEdit && <Button size="sm" variant="ghost" aria-label="Edit" onClick={() => void open(c)}><Pencil className="h-4 w-4" /></Button>}
                {canDelete && <Button size="sm" variant="ghost" aria-label="Delete" onClick={() => window.confirm(`Delete ${c.name}?`) && del.mutate(c.id)}><Trash2 className="h-4 w-4 text-danger" /></Button>}
              </div>
            ) },
          ]} />
      </Card>

      <ServiceTypes types={types.data ?? []} />

      <Modal open={form !== null} onClose={() => setForm(null)} size="xl" title={form?.id ? 'Edit checklist' : 'New checklist'}
        description={form?.id ? 'Changing questions publishes a new version. Reports already submitted keep their original questions.' : undefined}
        footer={<><Button variant="outline" onClick={() => setForm(null)}>Cancel</Button><Button loading={save.isPending} onClick={() => form && save.mutate(form)}>Save</Button></>}>
        {form && (
          <div className="space-y-5">
            <div className="grid gap-4 sm:grid-cols-3">
              <TextField label="Name" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name?.[0]} />
              <SelectField label="Equipment type" placeholder="Any" value={form.equipment_category_id} onChange={(e) => setForm({ ...form, equipment_category_id: e.target.value })}
                options={(cats.data ?? []).map((c) => ({ value: String(c.id), label: c.name }))} />
              <SelectField label="Service type" placeholder="Any" value={form.service_type_id} onChange={(e) => setForm({ ...form, service_type_id: e.target.value })}
                options={(types.data ?? []).map((t) => ({ value: String(t.id), label: t.name }))} />
            </div>
            <div className="flex flex-wrap gap-5 text-sm">
              <label className="flex items-center gap-2"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} /> Active</label>
              {form.equipment_category_id && <label className="flex items-center gap-2"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={form.is_default} onChange={(e) => setForm({ ...form, is_default: e.target.checked })} /> Default for this equipment type</label>}
            </div>
            <div>
              <div className="mb-2 flex items-center justify-between">
                <h3 className="text-sm font-bold">Questions ({form.questions.length})</h3>
                <Button size="sm" variant="outline" onClick={() => setForm({ ...form, questions: [...form.questions, { ...blankQ }] })}><Plus className="h-4 w-4" /> Add question</Button>
              </div>
              {errors.questions && <p className="field-error mb-2">{errors.questions[0]}</p>}
              <div className="space-y-2">
                {form.questions.map((x, i) => (
                  <div key={i} className="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-[2rem_3fr_1.4fr_auto]">
                    <span className="pt-8 text-sm font-semibold text-ink-muted">{i + 1}.</span>
                    <TextField label="Question" value={x.question} onChange={(e) => setQ(i, { question: e.target.value })} error={errors[`questions.${i}.question`]?.[0]} />
                    <SelectField label="Answer type" value={x.type} onChange={(e) => setQ(i, { type: e.target.value as Q['type'] })} options={QTYPES} />
                    <div className="flex items-end gap-1 pb-1.5">
                      <button type="button" disabled={i === 0} onClick={() => move(i, -1)} aria-label="Move up" className="disabled:opacity-30"><ArrowUp className="h-4 w-4" /></button>
                      <button type="button" disabled={i === form.questions.length - 1} onClick={() => move(i, 1)} aria-label="Move down" className="disabled:opacity-30"><ArrowDown className="h-4 w-4" /></button>
                      <button type="button" onClick={() => setForm({ ...form, questions: form.questions.filter((_, j) => j !== i) })} aria-label="Remove"><Trash2 className="h-4 w-4 text-danger" /></button>
                    </div>
                    <div className="flex flex-wrap items-end gap-3 sm:col-span-3 sm:col-start-2">
                      {x.type === 'numeric' && <>
                        <TextField className="w-24" label="Unit" placeholder="psi" value={x.unit ?? ''} onChange={(e) => setQ(i, { unit: e.target.value })} />
                        <TextField className="w-28" label="Normal min" type="number" value={x.min_value} onChange={(e) => setQ(i, { min_value: e.target.value })} />
                        <TextField className="w-28" label="Normal max" type="number" value={x.max_value} onChange={(e) => setQ(i, { max_value: e.target.value })} />
                      </>}
                      {x.type === 'multiple_choice' && <TextField className="min-w-[16rem] flex-1" label="Choices (comma separated)" value={x.optionsText} onChange={(e) => setQ(i, { optionsText: e.target.value })} error={errors[`questions.${i}.options`]?.[0]} />}
                      <label className="flex items-center gap-1.5 pb-2 text-xs"><input type="checkbox" className="accent-secondary" checked={x.is_required} onChange={(e) => setQ(i, { is_required: e.target.checked })} /> Required</label>
                      <label className="flex items-center gap-1.5 pb-2 text-xs"><input type="checkbox" className="accent-secondary" checked={x.allow_na} onChange={(e) => setQ(i, { allow_na: e.target.checked })} /> Allow N/A</label>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          </div>
        )}
      </Modal>
    </div>
  );
}

const KINDS = ['preventive', 'breakdown', 'installation', 'inspection', 'other'].map((k) => ({ value: k, label: label(k) }));

function ServiceTypes({ types }: { types: ServiceType[] }) {
  const qc = useQueryClient();
  const canManage = useCanWrite('checklists.manage');
  const [form, setForm] = useState<{ id: number; name: string; code: string; kind: string; default_duration_minutes: string; is_active: boolean } | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const save = useMutation({
    mutationFn: () => {
      const body = { name: form!.name, code: form!.code, kind: form!.kind, default_duration_minutes: form!.default_duration_minutes ? Number(form!.default_duration_minutes) : null, is_active: form!.is_active };
      return form!.id ? send('put', `/service-types/${form!.id}`, body) : send('post', '/service-types', body);
    },
    onSuccess: (r) => { toast.success(r.message); setForm(null); void qc.invalidateQueries({ queryKey: ['service-types'] }); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  return (
    <Card>
      <CardHeader title="Service types" description="Used to label visits and pick the right checklist."
        actions={canManage && <Button size="sm" variant="outline" onClick={() => { setErrors({}); setForm({ id: 0, name: '', code: '', kind: 'preventive', default_duration_minutes: '', is_active: true }); }}><Plus className="h-4 w-4" /> Add</Button>} />
      <DataTable rows={types} rowKey={(t) => t.id} emptyTitle="No service types"
        columns={[
          { key: 'n', header: 'Name', render: (t) => <><p className="font-semibold">{t.name}</p><p className="text-xs text-ink-muted">{t.code}</p></> },
          { key: 'k', header: 'Kind', render: (t) => label(t.kind) },
          { key: 'd', header: 'Usual duration', render: (t) => (t.default_duration_minutes ? `${t.default_duration_minutes} min` : '—') },
          { key: 's', header: 'Status', render: (t) => (t.is_active ? <Badge tone="success">Active</Badge> : <Badge>Inactive</Badge>) },
          { key: 'a', header: '', align: 'right', render: (t) => canManage && <Button size="sm" variant="ghost" aria-label="Edit" onClick={() => { setErrors({}); setForm({ ...t, default_duration_minutes: t.default_duration_minutes ? String(t.default_duration_minutes) : '' }); }}><Pencil className="h-4 w-4" /></Button> },
        ]} />
      <Modal open={form !== null} onClose={() => setForm(null)} size="sm" title={form?.id ? 'Edit service type' : 'Add service type'}
        footer={<><Button variant="outline" onClick={() => setForm(null)}>Cancel</Button><Button loading={save.isPending} onClick={() => save.mutate()}>Save</Button></>}>
        {form && (
          <div className="grid gap-4">
            <TextField label="Name" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name?.[0]} />
            <TextField label="Code" required value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value.toUpperCase() })} error={errors.code?.[0]} />
            <SelectField label="Kind" value={form.kind} onChange={(e) => setForm({ ...form, kind: e.target.value })} options={KINDS} />
            <TextField label="Usual duration (minutes)" type="number" value={form.default_duration_minutes} onChange={(e) => setForm({ ...form, default_duration_minutes: e.target.value })} />
            <label className="flex items-center gap-2 text-sm"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} /> Active</label>
          </div>
        )}
      </Modal>
    </Card>
  );
}

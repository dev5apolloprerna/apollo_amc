import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { ArrowDown, ArrowUp, Boxes, Pencil, Plus, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { Badge, Button, Card, Modal, SelectField, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { CustomField, EquipmentCategory } from '@/types/core';

const FIELD_TYPES = [
  { value: 'text', label: 'Text' }, { value: 'number', label: 'Number' }, { value: 'date', label: 'Date' },
  { value: 'select', label: 'Drop-down' }, { value: 'boolean', label: 'Yes / No' }, { value: 'textarea', label: 'Long text' },
];

type Form = { id: number; name: string; code: string; description: string; status: 'active' | 'inactive'; fields: (CustomField & { optionsText: string })[] };
const blank: Form = { id: 0, name: '', code: '', description: '', status: 'active', fields: [] };

export default function EquipmentTypesPage() {
  const qc = useQueryClient();
  const canManage = useCanWrite('equipment.manage');
  const q = useQuery({ queryKey: ['equipment-categories'], queryFn: () => fetchOne<EquipmentCategory[]>('/equipment-categories') });
  const [form, setForm] = useState<Form | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});

  const save = useMutation({
    mutationFn: (f: Form) => {
      const body = {
        name: f.name, code: f.code || null, description: f.description || null, status: f.status,
        fields: f.fields.map((x) => ({
          label: x.label, field_key: x.field_key || null, field_type: x.field_type, unit: x.unit || null, is_required: x.is_required,
          options: x.field_type === 'select' ? x.optionsText.split(',').map((o) => o.trim()).filter(Boolean) : null,
        })),
      };
      return f.id ? send('put', `/equipment-categories/${f.id}`, body) : send('post', '/equipment-categories', body);
    },
    onSuccess: (r) => { toast.success(r.message); setForm(null); setErrors({}); void qc.invalidateQueries({ queryKey: ['equipment-categories'] }); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  const del = useMutation({
    mutationFn: (id: number) => send('delete', `/equipment-categories/${id}`),
    onSuccess: (r) => { toast.success(r.message); void qc.invalidateQueries({ queryKey: ['equipment-categories'] }); },
    onError: (e) => toast.error(toApiError(e).message),
  });

  const open = (c?: EquipmentCategory) => {
    setErrors({});
    setForm(c ? { id: c.id, name: c.name, code: c.code ?? '', description: c.description ?? '', status: c.status, fields: c.fields.map((f) => ({ ...f, optionsText: (f.options ?? []).join(', ') })) } : { ...blank, fields: [] });
  };
  const setField = (i: number, patch: Partial<Form['fields'][number]>) => form && setForm({ ...form, fields: form.fields.map((x, j) => (j === i ? { ...x, ...patch } : x)) });
  const move = (i: number, d: -1 | 1) => {
    if (!form) return;
    const arr = [...form.fields];
    const [it] = arr.splice(i, 1);
    arr.splice(i + d, 0, it);
    setForm({ ...form, fields: arr });
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Equipment types</h1>
          <p className="mt-1 text-sm text-ink-muted">Group equipment (AC, DG set, CCTV…) and choose the extra details to record for each type, like tonnage or kVA.</p>
        </div>
        {canManage && <Button onClick={() => open()}><Plus className="h-4 w-4" /> Add type</Button>}
      </div>
      <Card>
        <DataTable rows={q.data} loading={q.isLoading} rowKey={(c) => c.id} emptyIcon={Boxes} emptyTitle="No equipment types yet"
          columns={[
            { key: 'name', header: 'Type', render: (c) => <><p className="font-semibold">{c.name}</p>{c.code && <p className="text-xs text-ink-muted">{c.code}</p>}</> },
            { key: 'fields', header: 'Custom fields', render: (c) => c.fields.length ? <div className="flex flex-wrap gap-1">{c.fields.map((f) => <Badge key={f.field_key} tone={f.is_required ? 'teal' : 'neutral'}>{f.label}{f.unit ? ` (${f.unit})` : ''}</Badge>)}</div> : <span className="text-ink-subtle">None</span> },
            { key: 'count', header: 'Equipment', align: 'right', render: (c) => c.equipment_count },
            { key: 'status', header: 'Status', render: (c) => <StatusBadge status={c.status} /> },
            { key: 'a', header: '', align: 'right', render: (c) => canManage && (
              <div className="flex justify-end gap-1">
                <Button size="sm" variant="ghost" aria-label="Edit" onClick={() => open(c)}><Pencil className="h-4 w-4" /></Button>
                <Button size="sm" variant="ghost" aria-label="Delete" onClick={() => window.confirm(`Delete ${c.name}?`) && del.mutate(c.id)}><Trash2 className="h-4 w-4 text-danger" /></Button>
              </div>
            ) },
          ]} />
      </Card>

      <Modal open={form !== null} onClose={() => setForm(null)} size="lg" title={form?.id ? 'Edit equipment type' : 'Add equipment type'}
        footer={<><Button variant="outline" onClick={() => setForm(null)}>Cancel</Button><Button loading={save.isPending} onClick={() => form && save.mutate(form)}>Save</Button></>}>
        {form && (
          <div className="space-y-5">
            <div className="grid gap-4 sm:grid-cols-3">
              <TextField label="Name" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name?.[0]} />
              <TextField label="Code" value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value })} />
              <SelectField label="Status" value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value as 'active' })} options={[{ value: 'active', label: 'Active' }, { value: 'inactive', label: 'Inactive' }]} />
              <TextField className="sm:col-span-3" label="Description" value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} />
            </div>
            <div>
              <div className="mb-2 flex items-center justify-between">
                <h3 className="text-sm font-bold">Custom fields</h3>
                <Button size="sm" variant="outline" onClick={() => setForm({ ...form, fields: [...form.fields, { label: '', field_key: '', field_type: 'text', options: null, unit: '', is_required: false, optionsText: '' }] })}><Plus className="h-4 w-4" /> Add field</Button>
              </div>
              {form.fields.length === 0 && <p className="text-sm text-ink-muted">No custom fields. Name, brand, model and serial number are always available.</p>}
              <div className="space-y-2">
                {form.fields.map((f, i) => (
                  <div key={f.id ?? `n${i}`} className="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-[2fr_1fr_1fr_auto]">
                    <TextField label="Label" value={f.label} onChange={(e) => setField(i, { label: e.target.value })} error={errors[`fields.${i}.label`]?.[0]} />
                    <SelectField label="Type" value={f.field_type} onChange={(e) => setField(i, { field_type: e.target.value as CustomField['field_type'] })} options={FIELD_TYPES} />
                    <TextField label="Unit" placeholder="kVA, TR…" value={f.unit ?? ''} onChange={(e) => setField(i, { unit: e.target.value })} />
                    <div className="flex items-end gap-1 pb-1.5">
                      <label className="mr-2 flex items-center gap-1.5 text-xs"><input type="checkbox" className="accent-secondary" checked={f.is_required} onChange={(e) => setField(i, { is_required: e.target.checked })} /> Required</label>
                      <button type="button" disabled={i === 0} onClick={() => move(i, -1)} aria-label="Move up" className="disabled:opacity-30"><ArrowUp className="h-4 w-4" /></button>
                      <button type="button" disabled={i === form.fields.length - 1} onClick={() => move(i, 1)} aria-label="Move down" className="disabled:opacity-30"><ArrowDown className="h-4 w-4" /></button>
                      <button type="button" onClick={() => setForm({ ...form, fields: form.fields.filter((_, j) => j !== i) })} aria-label="Remove"><Trash2 className="h-4 w-4 text-danger" /></button>
                    </div>
                    {f.field_type === 'select' && <TextField className="sm:col-span-4" label="Choices (comma separated)" value={f.optionsText} onChange={(e) => setField(i, { optionsText: e.target.value })} error={errors[`fields.${i}.options`]?.[0]} />}
                  </div>
                ))}
              </div>
              {form.id > 0 && <p className="mt-2 text-xs text-ink-subtle">Removing a field hides it; values already saved on equipment are kept.</p>}
            </div>
          </div>
        )}
      </Modal>
    </div>
  );
}

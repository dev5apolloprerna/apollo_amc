import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Pencil, Plus, Tags, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { Badge, Button, Card, Modal, SelectField, TextAreaField, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { AmcType } from '@/types/core';
import { label } from '@/utils/format';

const CATEGORIES = ['comprehensive', 'non_comprehensive', 'preventive', 'on_call', 'custom'].map((c) => ({ value: c, label: label(c) }));
const blank = { id: 0, name: '', code: '', category: 'comprehensive', parts_included: true, description: '', is_active: true };

export default function AmcTypesPage() {
  const qc = useQueryClient();
  const canManage = useCanWrite('amc_contracts.manage');
  const q = useQuery({ queryKey: ['amc-types'], queryFn: () => fetchOne<AmcType[]>('/amc-types') });
  const [form, setForm] = useState<typeof blank | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const save = useMutation({
    mutationFn: (f: typeof blank) => {
      const body = { ...f, description: f.description || null };
      return f.id ? send('put', `/amc-types/${f.id}`, body) : send('post', '/amc-types', body);
    },
    onSuccess: (r) => { toast.success(r.message); setForm(null); setErrors({}); void qc.invalidateQueries({ queryKey: ['amc-types'] }); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  const del = useMutation({
    mutationFn: (id: number) => send('delete', `/amc-types/${id}`),
    onSuccess: (r) => { toast.success(r.message); void qc.invalidateQueries({ queryKey: ['amc-types'] }); },
    onError: (e) => toast.error(toApiError(e).message),
  });

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">AMC types</h1>
          <p className="mt-1 text-sm text-ink-muted">The kinds of maintenance contracts you sell, e.g. comprehensive (with parts) or non-comprehensive.</p>
        </div>
        {canManage && <Button onClick={() => { setErrors({}); setForm({ ...blank }); }}><Plus className="h-4 w-4" /> Add AMC type</Button>}
      </div>
      <Card>
        <DataTable rows={q.data} loading={q.isLoading} rowKey={(t) => t.id} emptyIcon={Tags} emptyTitle="No AMC types"
          columns={[
            { key: 'name', header: 'Name', render: (t) => <><p className="font-semibold">{t.name}</p><p className="text-xs text-ink-muted">{t.code}</p></> },
            { key: 'cat', header: 'Category', render: (t) => label(t.category) },
            { key: 'parts', header: 'Parts', render: (t) => (t.parts_included ? <Badge tone="success">Included</Badge> : <Badge>Excluded</Badge>) },
            { key: 'desc', header: 'Description', render: (t) => <span className="text-ink-muted">{t.description ?? '—'}</span> },
            { key: 'active', header: 'Status', render: (t) => (t.is_active ? <Badge tone="success">Active</Badge> : <Badge>Inactive</Badge>) },
            { key: 'a', header: '', align: 'right', render: (t) => canManage && (
              <div className="flex justify-end gap-1">
                <Button size="sm" variant="ghost" aria-label="Edit" onClick={() => { setErrors({}); setForm({ ...t, description: t.description ?? '' }); }}><Pencil className="h-4 w-4" /></Button>
                <Button size="sm" variant="ghost" aria-label="Delete" onClick={() => window.confirm(`Delete ${t.name}?`) && del.mutate(t.id)}><Trash2 className="h-4 w-4 text-danger" /></Button>
              </div>
            ) },
          ]} />
      </Card>
      <Modal open={form !== null} onClose={() => setForm(null)} title={form?.id ? 'Edit AMC type' : 'Add AMC type'}
        footer={<><Button variant="outline" onClick={() => setForm(null)}>Cancel</Button><Button loading={save.isPending} onClick={() => form && save.mutate(form)}>Save</Button></>}>
        {form && (
          <div className="grid gap-4 sm:grid-cols-2">
            <TextField label="Name" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name?.[0]} />
            <TextField label="Code" required value={form.code} placeholder="CAMC" onChange={(e) => setForm({ ...form, code: e.target.value.toUpperCase() })} error={errors.code?.[0]} />
            <SelectField label="Category" value={form.category} onChange={(e) => setForm({ ...form, category: e.target.value })} options={CATEGORIES} />
            <div className="flex flex-col justify-end gap-2 pb-1 text-sm">
              <label className="flex items-center gap-2"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={form.parts_included} onChange={(e) => setForm({ ...form, parts_included: e.target.checked })} /> Spare parts included</label>
              <label className="flex items-center gap-2"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} /> Active</label>
            </div>
            <TextAreaField className="sm:col-span-2" label="Description" value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} />
          </div>
        )}
      </Modal>
    </div>
  );
}

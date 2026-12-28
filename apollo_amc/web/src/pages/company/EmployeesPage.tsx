import { useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { KeyRound, Pencil, Plus, UserCheck, UserX, Users } from 'lucide-react';
import { toast } from 'sonner';
import { Badge, Button, Card, Modal, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useListParams } from '@/hooks/useListParams';
import { useCanWrite } from '@/hooks/useWritable';
import { useCompanyAuth } from '@/context/AuthContext';
import { toApiError } from '@/services/api';
import { fetchList, fetchOne, send } from '@/services/resources';
import type { Branch, Employee } from '@/types/core';
import type { Role } from '@/types/rbac';
import { date } from '@/utils/format';

interface FormState {
  id: number | null;
  name: string;
  email: string;
  mobile: string;
  password: string;
  designation: string;
  employee_code: string;
  role_ids: number[];
  branch_ids: number[] | null;
  is_owner: boolean;
}

const empty: FormState = { id: null, name: '', email: '', mobile: '', password: '', designation: '', employee_code: '', role_ids: [], branch_ids: null, is_owner: false };

export default function EmployeesPage() {
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const lp = useListParams({ status: 'active' });
  const canCreate = useCanWrite('employees.create');
  const canEdit = useCanWrite('employees.edit');
  const canManage = can('employees.manage');
  const [form, setForm] = useState<FormState | null>(null);
  const [pwFor, setPwFor] = useState<Employee | null>(null);
  const [pw, setPw] = useState({ password: '', password_confirmation: '' });
  const [errors, setErrors] = useState<Record<string, string[]>>({});

  const list = useQuery({
    queryKey: ['employees', lp.params],
    queryFn: () => fetchList<Employee>('/employees', { ...lp.params, page: lp.page }),
    placeholderData: keepPreviousData,
  });
  const roles = useQuery({ queryKey: ['roles-all'], queryFn: async () => (await fetchList<Role>('/roles', { per_page: 100 })).items, enabled: can('roles.view') || canCreate });
  const branches = useQuery({ queryKey: ['branches'], queryFn: () => fetchOne<Branch[]>('/branches'), enabled: can('branches.view') });

  const refresh = () => qc.invalidateQueries({ queryKey: ['employees'] });
  const onErr = (e: unknown) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); };

  const save = useMutation({
    mutationFn: (f: FormState) => {
      const body = {
        name: f.name, mobile: f.mobile || null, designation: f.designation || null, employee_code: f.employee_code || null,
        role_ids: f.role_ids, branch_ids: f.branch_ids && f.branch_ids.length ? f.branch_ids : null,
      };
      return f.id ? send('put', `/employees/${f.id}`, body) : send('post', '/employees', { ...body, email: f.email, password: f.password || null });
    },
    onSuccess: (r) => { toast.success(r.message); setForm(null); setErrors({}); void refresh(); },
    onError: onErr,
  });
  const status = useMutation({
    mutationFn: ({ id, action }: { id: number; action: 'activate' | 'deactivate' }) => send('post', `/employees/${id}/${action}`),
    onSuccess: (r) => { toast.success(r.message); void refresh(); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  const resetPw = useMutation({
    mutationFn: () => send('post', `/employees/${pwFor?.id}/reset-password`, pw),
    onSuccess: (r) => { toast.success(r.message); setPwFor(null); setErrors({}); },
    onError: onErr,
  });

  const edit = (e: Employee) => {
    setErrors({});
    setForm({ id: e.id, name: e.name, email: e.email, mobile: e.mobile ?? '', password: '', designation: e.designation ?? '', employee_code: e.employee_code ?? '',
      role_ids: e.roles.map((r) => r.id), branch_ids: e.branch_ids, is_owner: e.is_owner });
  };
  const toggle = (arr: number[], id: number) => (arr.includes(id) ? arr.filter((x) => x !== id) : [...arr, id]);

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Employees</h1>
          <p className="mt-1 text-sm text-ink-muted">Office staff, service managers and technicians. Each person signs in with their own email.</p>
        </div>
        {canCreate && <Button onClick={() => { setErrors({}); setForm({ ...empty }); }}><Plus className="h-4 w-4" /> Add employee</Button>}
      </div>
      <Card>
        <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Name, email, mobile, code…"
          filters={<>
            <FilterSelect label="Status" value={lp.get('status')} onChange={(v) => lp.set('status', v)} options={[{ value: 'active', label: 'Active' }, { value: 'disabled', label: 'Deactivated' }]} />
            <FilterSelect label="Role" value={lp.get('role')} onChange={(v) => lp.set('role', v)} options={(roles.data ?? []).map((r) => ({ value: r.slug, label: r.name }))} />
          </>} />
        <DataTable rows={list.data?.items} loading={list.isLoading} rowKey={(e) => e.id} emptyIcon={Users} emptyTitle="No employees found"
          columns={[
            { key: 'name', header: 'Employee', render: (e) => <><p className="font-semibold">{e.name} {e.is_owner && <Badge tone="primary" className="ml-1">Owner</Badge>} {e.is_me && <Badge className="ml-1">You</Badge>}</p><p className="text-xs text-ink-muted">{e.email}{e.mobile ? ` · ${e.mobile}` : ''}</p></> },
            { key: 'roles', header: 'Roles', render: (e) => <div className="flex flex-wrap gap-1">{e.roles.map((r) => <Badge key={r.id} tone="teal">{r.name}</Badge>)}</div> },
            { key: 'designation', header: 'Designation', render: (e) => <>{e.designation ?? '—'}{e.employee_code && <p className="text-xs text-ink-muted">{e.employee_code}</p>}</> },
            { key: 'branches', header: 'Branches', render: (e) => (e.branch_ids?.length ? (branches.data ?? []).filter((b) => e.branch_ids!.includes(b.id)).map((b) => b.code).join(', ') : 'All') },
            { key: 'login', header: 'Last sign-in', render: (e) => date(e.last_login_at) },
            { key: 'status', header: 'Status', render: (e) => <StatusBadge status={e.status} /> },
            { key: 'actions', header: '', align: 'right', render: (e) => (
              <div className="flex justify-end gap-1">
                {canEdit && !e.is_me && <Button size="sm" variant="ghost" aria-label="Edit" onClick={() => edit(e)}><Pencil className="h-4 w-4" /></Button>}
                {canManage && !e.is_owner && !e.is_me && (e.status === 'active'
                  ? <Button size="sm" variant="ghost" aria-label="Deactivate" title="Deactivate" onClick={() => window.confirm(`Deactivate ${e.name}? They will be signed out.`) && status.mutate({ id: e.id, action: 'deactivate' })}><UserX className="h-4 w-4 text-danger" /></Button>
                  : <Button size="sm" variant="ghost" aria-label="Activate" title="Activate" onClick={() => status.mutate({ id: e.id, action: 'activate' })}><UserCheck className="h-4 w-4 text-success" /></Button>)}
                {canManage && !e.is_me && <Button size="sm" variant="ghost" aria-label="Reset password" title="Set password" onClick={() => { setErrors({}); setPw({ password: '', password_confirmation: '' }); setPwFor(e); }}><KeyRound className="h-4 w-4" /></Button>}
              </div>
            ) },
          ]} />
        {list.data && list.data.pagination.total > 0 && <Pagination meta={list.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
      </Card>

      <Modal open={form !== null} onClose={() => setForm(null)} size="lg" title={form?.id ? 'Edit employee' : 'Add employee'}
        description={form?.id ? undefined : 'If this email already has an Apollo AMC account (another company), they keep their own password.'}
        footer={<><Button variant="outline" onClick={() => setForm(null)}>Cancel</Button><Button loading={save.isPending} onClick={() => form && save.mutate(form)}>Save</Button></>}>
        {form && (
          <div className="space-y-5">
            <div className="grid gap-4 sm:grid-cols-2">
              <TextField label="Full name" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name?.[0]} />
              <TextField label="Email (sign-in)" type="email" required={!form.id} disabled={Boolean(form.id)} value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} error={errors.email?.[0]} />
              <TextField label="Mobile" maxLength={10} value={form.mobile} onChange={(e) => setForm({ ...form, mobile: e.target.value })} error={errors.mobile?.[0]} />
              {!form.id && <TextField label="Temporary password" type="password" hint="8+ characters with upper, lower case and a number. Share it with the employee." value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} error={errors.password?.[0]} />}
              <TextField label="Designation" value={form.designation} onChange={(e) => setForm({ ...form, designation: e.target.value })} />
              <TextField label="Employee code" value={form.employee_code} onChange={(e) => setForm({ ...form, employee_code: e.target.value })} />
            </div>
            <fieldset>
              <legend className="field-label">Roles <span className="text-danger">*</span></legend>
              <div className="grid gap-2 sm:grid-cols-2">
                {(roles.data ?? []).map((r) => (
                  <label key={r.id} className="flex items-start gap-2 rounded-lg border border-border p-2.5 text-sm hover:bg-background">
                    <input type="checkbox" className="mt-0.5 h-4 w-4 accent-secondary" checked={form.role_ids.includes(r.id)}
                      disabled={form.is_owner && r.slug === 'company_admin'} onChange={() => setForm({ ...form, role_ids: toggle(form.role_ids, r.id) })} />
                    <span><b>{r.name}</b>{r.description && <span className="block text-xs text-ink-muted">{r.description}</span>}</span>
                  </label>
                ))}
              </div>
              {errors.role_ids && <p className="field-error">{errors.role_ids[0]}</p>}
            </fieldset>
            {(branches.data ?? []).length > 0 && (
              <fieldset>
                <legend className="field-label">Branch access</legend>
                <label className="mb-2 flex items-center gap-2 text-sm">
                  <input type="checkbox" className="h-4 w-4 accent-secondary" checked={form.branch_ids === null}
                    onChange={(e) => setForm({ ...form, branch_ids: e.target.checked ? null : [] })} /> All branches
                </label>
                {form.branch_ids !== null && (
                  <div className="flex flex-wrap gap-3 pl-6 text-sm">
                    {(branches.data ?? []).map((b) => (
                      <label key={b.id} className="flex items-center gap-2">
                        <input type="checkbox" className="h-4 w-4 accent-secondary" checked={form.branch_ids!.includes(b.id)}
                          onChange={() => setForm({ ...form, branch_ids: toggle(form.branch_ids ?? [], b.id) })} /> {b.name}
                      </label>
                    ))}
                  </div>
                )}
              </fieldset>
            )}
          </div>
        )}
      </Modal>

      <Modal open={pwFor !== null} onClose={() => setPwFor(null)} size="sm" title={`Set password for ${pwFor?.name ?? ''}`}
        description="They will be signed out of all devices."
        footer={<><Button variant="outline" onClick={() => setPwFor(null)}>Cancel</Button><Button loading={resetPw.isPending} onClick={() => resetPw.mutate()}>Set password</Button></>}>
        <div className="space-y-4">
          <TextField label="New password" type="password" value={pw.password} onChange={(e) => setPw({ ...pw, password: e.target.value })} error={errors.password?.[0]} />
          <TextField label="Confirm password" type="password" value={pw.password_confirmation} onChange={(e) => setPw({ ...pw, password_confirmation: e.target.value })} />
        </div>
      </Modal>
    </div>
  );
}

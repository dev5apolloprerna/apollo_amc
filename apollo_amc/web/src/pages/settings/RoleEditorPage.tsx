import { useEffect, useMemo, useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Lock, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader, Skeleton, TextField } from '@/components/ui';
import { useCompanyAuth } from '@/context/AuthContext';
import { useDeleteRole, usePermissionCatalogue, useRole, useSaveRole } from '@/hooks/useRoles';
import { handleFormError } from '@/utils/forms';
import { cn } from '@/utils/cn';

const ACTION_ORDER = ['view', 'create', 'edit', 'delete', 'assign', 'approve', 'export', 'print', 'manage'];
const ACTION_LABEL: Record<string, string> = { view_financials: 'View financials', financial: 'Financial reports' };

const schema = z.object({
  name: z.string().trim().min(2, 'Name must be at least 2 characters.').max(80),
  description: z.string().trim().max(255).optional(),
});
type Values = z.infer<typeof schema>;

export default function RoleEditorPage() {
  const params = useParams();
  const id = params.id ? Number(params.id) : null;
  const navigate = useNavigate();
  const { can } = useCompanyAuth();

  const role = useRole(id);
  const catalogue = usePermissionCatalogue();
  const save = useSaveRole();
  const remove = useDeleteRole();

  const [selected, setSelected] = useState<Set<string>>(new Set());
  const [permError, setPermError] = useState<string | null>(null);
  const [confirmDelete, setConfirmDelete] = useState(false);
  const form = useForm<Values>({ resolver: zodResolver(schema), defaultValues: { name: '', description: '' } });

  useEffect(() => {
    if (role.data) {
      form.reset({ name: role.data.name, description: role.data.description ?? '' });
      setSelected(new Set(role.data.permissions ?? []));
    }
  }, [role.data, form]);

  const readOnly = id !== null ? !role.data?.editable || !can('roles.edit') : !can('roles.create');
  const nameLocked = readOnly || !!role.data?.is_system;

  const columns = useMemo(() => {
    const extra = new Set<string>();
    catalogue.data?.forEach((g) => g.permissions.forEach((p) => !ACTION_ORDER.includes(p.action) && extra.add(p.action)));
    return [...ACTION_ORDER, ...extra];
  }, [catalogue.data]);

  const toggle = (key: string) =>
    setSelected((prev) => {
      const next = new Set(prev);
      if (next.has(key)) next.delete(key);
      else next.add(key);
      return next;
    });

  const toggleRow = (keys: string[], on: boolean) =>
    setSelected((prev) => {
      const next = new Set(prev);
      keys.forEach((k) => (on ? next.add(k) : next.delete(k)));
      return next;
    });

  const onSubmit = form.handleSubmit(async (values) => {
    setPermError(null);
    if (selected.size === 0) {
      setPermError('Select at least one permission.');
      return;
    }
    try {
      const res = await save.mutateAsync({
        id,
        input: { ...(nameLocked ? {} : { name: values.name }), description: values.description || null, permissions: [...selected] },
      });
      toast.success(res.message);
      navigate('/settings/roles');
    } catch (e) {
      handleFormError(e, form.setError, ['name', 'description']);
    }
  });

  if (id !== null && role.isError) {
    return <Alert tone="danger" title="Role not found">It may have been deleted, or you may not have access.</Alert>;
  }

  return (
    <form onSubmit={onSubmit} noValidate className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center gap-3">
          <Link to="/settings/roles" className="rounded-lg p-2 text-ink-muted hover:bg-surface hover:text-ink" aria-label="Back to roles">
            <ArrowLeft className="h-5 w-5" />
          </Link>
          <div>
            <h1 className="text-2xl font-bold tracking-tight">{id ? role.data?.name ?? 'Role' : 'New role'}</h1>
            {readOnly && <p className="mt-0.5 flex items-center gap-1 text-sm text-ink-muted"><Lock className="h-3.5 w-3.5" /> Read only</p>}
          </div>
        </div>
        <div className="flex items-center gap-2">
          {id && role.data && !role.data.is_system && can('roles.delete') && (
            confirmDelete ? (
              <>
                <span className="text-sm text-ink-muted">Delete this role?</span>
                <Button variant="outline" onClick={() => setConfirmDelete(false)}>Cancel</Button>
                <Button
                  variant="danger"
                  loading={remove.isPending}
                  onClick={async () => {
                    try {
                      await remove.mutateAsync(id);
                      toast.success('Role deleted.');
                      navigate('/settings/roles');
                    } catch (e) {
                      handleFormError(e);
                      setConfirmDelete(false);
                    }
                  }}
                >
                  Confirm delete
                </Button>
              </>
            ) : (
              <Button variant="outline" onClick={() => setConfirmDelete(true)}><Trash2 className="h-4 w-4" /> Delete</Button>
            )
          )}
          {!readOnly && <Button type="submit" loading={save.isPending}>Save role</Button>}
        </div>
      </div>

      <Card className="p-5">
        {id && role.isLoading ? (
          <div className="grid gap-5 sm:grid-cols-2"><Skeleton className="h-16" /><Skeleton className="h-16" /></div>
        ) : (
          <div className="grid gap-5 sm:grid-cols-2">
            <TextField label="Role name" required disabled={nameLocked} error={form.formState.errors.name?.message} {...form.register('name')} />
            <TextField label="Description" disabled={readOnly} error={form.formState.errors.description?.message} {...form.register('description')} />
          </div>
        )}
      </Card>

      <Card>
        <CardHeader title="Permissions" description={`${selected.size} selected. Users get the combined permissions of all their roles.`} />
        {permError && <div className="px-5 pt-4"><Alert tone="danger">{permError}</Alert></div>}
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead className="bg-background/60 text-xs font-semibold uppercase tracking-wide text-ink-muted">
              <tr>
                <th className="sticky left-0 bg-background px-5 py-3 text-left">Module</th>
                {columns.map((c) => <th key={c} className="px-3 py-3 text-center">{ACTION_LABEL[c] ?? c}</th>)}
                {!readOnly && <th className="px-3 py-3 text-center">All</th>}
              </tr>
            </thead>
            <tbody className="divide-y divide-border">
              {catalogue.isLoading &&
                Array.from({ length: 6 }).map((_, i) => (
                  <tr key={i}><td className="px-5 py-3" colSpan={columns.length + 2}><Skeleton className="h-5 w-full" /></td></tr>
                ))}
              {catalogue.data?.map((g) => {
                const keys = g.permissions.map((p) => p.key);
                const all = keys.every((k) => selected.has(k));
                return (
                  <tr key={g.module} className="hover:bg-background/50">
                    <th scope="row" className="sticky left-0 bg-surface px-5 py-3 text-left font-medium text-ink">{g.label}</th>
                    {columns.map((action) => {
                      const p = g.permissions.find((x) => x.action === action);
                      return (
                        <td key={action} className="px-3 py-3 text-center">
                          {p ? (
                            <input
                              type="checkbox"
                              aria-label={`${g.label}: ${action}`}
                              className={cn('h-4 w-4 rounded border-border accent-secondary', readOnly && 'cursor-not-allowed')}
                              checked={selected.has(p.key)}
                              disabled={readOnly}
                              onChange={() => toggle(p.key)}
                            />
                          ) : (
                            <span className="text-ink-subtle" aria-hidden>—</span>
                          )}
                        </td>
                      );
                    })}
                    {!readOnly && (
                      <td className="px-3 py-3 text-center">
                        <input type="checkbox" aria-label={`All ${g.label} permissions`} className="h-4 w-4 accent-primary"
                          checked={all} onChange={() => toggleRow(keys, !all)} />
                      </td>
                    )}
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      </Card>
    </form>
  );
}

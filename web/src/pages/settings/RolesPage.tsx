import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Lock, Plus, Search, ShieldCheck } from 'lucide-react';
import { Badge, Button, Card, CardHeader, EmptyState, Skeleton } from '@/components/ui';
import { Pagination } from '@/components/data/Pagination';
import { Can } from '@/components/routing/guards';
import { useRoleList } from '@/hooks/useRoles';

export default function RolesPage() {
  const [page, setPage] = useState(1);
  const [input, setInput] = useState('');
  const [search, setSearch] = useState('');

  useEffect(() => {
    const t = setTimeout(() => {
      setSearch(input.trim());
      setPage(1);
    }, 300);
    return () => clearTimeout(t);
  }, [input]);

  const { data, isLoading, isError, refetch } = useRoleList(page, search);

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Roles & permissions</h1>
          <p className="mt-1 text-sm text-ink-muted">Control what each team member can see and do. System roles can be reviewed; custom roles can be tailored.</p>
        </div>
        <Can permission="roles.create">
          <Link to="/settings/roles/new"><Button><Plus className="h-4 w-4" /> New role</Button></Link>
        </Can>
      </div>

      <Card>
        <CardHeader
          title="All roles"
          actions={
            <label className="relative block">
              <span className="sr-only">Search roles</span>
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle" />
              <input value={input} onChange={(e) => setInput(e.target.value)} placeholder="Search roles…" className="field-input w-56 py-2 pl-9" />
            </label>
          }
        />
        {isError ? (
          <div className="p-6 text-sm">
            Could not load roles. <button className="font-semibold text-secondary underline" onClick={() => refetch()}>Retry</button>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="min-w-full text-sm">
              <thead className="sticky top-0 bg-background/60 text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
                <tr>
                  <th className="px-5 py-3">Role</th>
                  <th className="px-5 py-3">Type</th>
                  <th className="px-5 py-3">Members</th>
                  <th className="px-5 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border">
                {isLoading &&
                  Array.from({ length: 4 }).map((_, i) => (
                    <tr key={i}>
                      <td className="px-5 py-4"><Skeleton className="h-4 w-48" /></td>
                      <td className="px-5 py-4"><Skeleton className="h-4 w-16" /></td>
                      <td className="px-5 py-4"><Skeleton className="h-4 w-8" /></td>
                      <td className="px-5 py-4" />
                    </tr>
                  ))}
                {data?.items.map((r) => (
                  <tr key={r.id} className="hover:bg-background/60">
                    <td className="px-5 py-4">
                      <p className="font-semibold text-ink">{r.name}</p>
                      {r.description && <p className="mt-0.5 text-xs text-ink-muted">{r.description}</p>}
                    </td>
                    <td className="px-5 py-4">{r.is_system ? <Badge tone="primary">System</Badge> : <Badge tone="teal">Custom</Badge>}</td>
                    <td className="px-5 py-4 tabular-nums">{r.members_count ?? 0}</td>
                    <td className="px-5 py-4 text-right">
                      <Link to={`/settings/roles/${r.id}`} className="inline-flex items-center gap-1 font-semibold text-secondary hover:underline">
                        {!r.editable && <Lock className="h-3.5 w-3.5" />} {r.editable ? 'Edit' : 'View'}
                      </Link>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
            {data && data.items.length === 0 && (
              <EmptyState icon={ShieldCheck} title="No roles match your search" description="Try a different name." />
            )}
          </div>
        )}
        {data && data.pagination.total > 0 && <Pagination meta={data.pagination} onPage={setPage} />}
      </Card>
    </div>
  );
}

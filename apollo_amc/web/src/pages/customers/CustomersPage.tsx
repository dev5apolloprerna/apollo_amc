import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { Plus, Upload, UsersRound } from 'lucide-react';
import { Badge, Button, Card } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCompanyAuth } from '@/context/AuthContext';
import { useListParams } from '@/hooks/useListParams';
import { useCanWrite } from '@/hooks/useWritable';
import { fetchList, fetchOne } from '@/services/resources';
import type { Branch, CustomerRow } from '@/types/core';

export default function CustomersPage() {
  const nav = useNavigate();
  const { can } = useCompanyAuth();
  const lp = useListParams();
  const canCreate = useCanWrite('customers.create');
  const list = useQuery({ queryKey: ['customers', lp.params], queryFn: () => fetchList<CustomerRow>('/customers', { ...lp.params, page: lp.page }), placeholderData: keepPreviousData });
  const branches = useQuery({ queryKey: ['branches'], queryFn: () => fetchOne<Branch[]>('/branches'), enabled: can('branches.view') });

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Customers</h1>
          <p className="mt-1 text-sm text-ink-muted">Everyone you maintain equipment for, with their sites and contacts.</p>
        </div>
        <div className="flex gap-2">
          {can('imports.create') && <Button variant="outline" onClick={() => nav('/imports?type=customers')}><Upload className="h-4 w-4" /> Import</Button>}
          {canCreate && <Button onClick={() => nav('/customers/new')}><Plus className="h-4 w-4" /> Add customer</Button>}
        </div>
      </div>
      <Card>
        <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Name, code, mobile, email, GSTIN…"
          filters={<>
            <FilterSelect label="Status" value={lp.get('status')} onChange={(v) => lp.set('status', v)} options={[{ value: 'active', label: 'Active' }, { value: 'inactive', label: 'Inactive' }, { value: 'archived', label: 'Archived' }]} />
            <FilterSelect label="Type" value={lp.get('type')} onChange={(v) => lp.set('type', v)} options={[{ value: 'business', label: 'Business' }, { value: 'individual', label: 'Individual' }]} />
            {(branches.data ?? []).length > 0 && <FilterSelect label="Branch" value={lp.get('branch_id')} onChange={(v) => lp.set('branch_id', v)} options={(branches.data ?? []).map((b) => ({ value: String(b.id), label: b.name }))} />}
          </>} />
        <DataTable rows={list.data?.items} loading={list.isLoading} rowKey={(c) => c.id} onRowClick={(c) => nav(`/customers/${c.id}`)}
          emptyIcon={UsersRound} emptyTitle="No customers found" emptyText="Add your first customer or import them from Excel."
          columns={[
            { key: 'name', header: 'Customer', render: (c) => <><p className="font-semibold">{c.name}</p><p className="text-xs text-ink-muted">{c.customer_code}{c.company_name && c.company_name !== c.name ? ` · ${c.company_name}` : ''}</p></> },
            { key: 'contact', header: 'Contact', render: (c) => <>{c.mobile}{c.email && <p className="text-xs text-ink-muted">{c.email}</p>}</> },
            { key: 'city', header: 'City', render: (c) => c.city ?? '—' },
            { key: 'type', header: 'Type', render: (c) => <Badge>{c.type === 'business' ? 'Business' : 'Individual'}</Badge> },
            { key: 'equipment', header: 'Equipment', align: 'right', render: (c) => c.equipment_count ?? 0 },
            { key: 'amc', header: 'Active AMCs', align: 'right', render: (c) => c.active_contracts_count ?? 0 },
            { key: 'status', header: 'Status', render: (c) => <StatusBadge status={c.status} /> },
          ]} />
        {list.data && list.data.pagination.total > 0 && <Pagination meta={list.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
      </Card>
    </div>
  );
}

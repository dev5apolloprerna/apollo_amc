import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { FileSignature, Plus, Upload } from 'lucide-react';
import { Button, Card } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCompanyAuth } from '@/context/AuthContext';
import { useListParams } from '@/hooks/useListParams';
import { useCanWrite } from '@/hooks/useWritable';
import { fetchList, fetchOne } from '@/services/resources';
import type { AmcType, ContractRow } from '@/types/core';
import { date, money } from '@/utils/format';

export default function AmcContractsPage() {
  const nav = useNavigate();
  const { can } = useCompanyAuth();
  const lp = useListParams({ sort: '-id' });
  const canCreate = useCanWrite('amc_contracts.create');
  const list = useQuery({ queryKey: ['amc-contracts', lp.params], queryFn: () => fetchList<ContractRow>('/amc-contracts', { ...lp.params, page: lp.page }), placeholderData: keepPreviousData });
  const types = useQuery({ queryKey: ['amc-types'], queryFn: () => fetchOne<AmcType[]>('/amc-types') });

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">AMC contracts</h1>
          <p className="mt-1 text-sm text-ink-muted">New contracts start as drafts. Activate a contract once the customer has agreed.</p>
        </div>
        <div className="flex gap-2">
          {can('imports.create') && <Button variant="outline" onClick={() => nav('/imports?type=amc_contracts')}><Upload className="h-4 w-4" /> Import</Button>}
          {canCreate && <Button onClick={() => nav('/amc-contracts/new')}><Plus className="h-4 w-4" /> New contract</Button>}
        </div>
      </div>
      <Card>
        <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Contract no. or customer…"
          filters={<>
            <FilterSelect label="Status" value={lp.get('status')} onChange={(v) => lp.set('status', v)} options={[
              { value: 'current', label: 'Active + expiring' }, { value: 'draft', label: 'Draft' }, { value: 'active', label: 'Active' }, { value: 'expiring_soon', label: 'Expiring soon' },
              { value: 'expired', label: 'Expired' }, { value: 'suspended', label: 'Suspended' }, { value: 'cancelled', label: 'Cancelled' }, { value: 'renewed', label: 'Renewed' }]} />
            <FilterSelect label="Ending" value={lp.get('expiring_within')} onChange={(v) => lp.set('expiring_within', v)} options={[{ value: '30', label: 'Within 30 days' }, { value: '60', label: 'Within 60 days' }, { value: '90', label: 'Within 90 days' }]} />
            <FilterSelect label="AMC type" value={lp.get('amc_type_id')} onChange={(v) => lp.set('amc_type_id', v)} options={(types.data ?? []).map((t) => ({ value: String(t.id), label: t.name }))} />
            <select aria-label="Sort" value={lp.get('sort')} onChange={(e) => lp.set('sort', e.target.value)} className="field-input w-auto py-2">
              <option value="-id">Newest first</option><option value="end">Ending soonest</option><option value="-value">Highest value</option>
            </select>
          </>} />
        <DataTable rows={list.data?.items} loading={list.isLoading} rowKey={(r) => r.id} onRowClick={(r) => nav(`/amc-contracts/${r.id}`)}
          emptyIcon={FileSignature} emptyTitle="No contracts found" emptyText="Create a contract for a customer's equipment."
          columns={[
            { key: 'no', header: 'Contract', render: (r) => <><p className="font-semibold">{r.contract_no}</p><p className="text-xs text-ink-muted">{r.amc_type?.name}</p></> },
            { key: 'customer', header: 'Customer', render: (r) => <>{r.customer?.name}<p className="text-xs text-ink-muted">{r.customer?.customer_code}</p></> },
            { key: 'period', header: 'Period', render: (r) => <>{date(r.start_date)} – {date(r.end_date)}<p className="text-xs text-ink-muted">{r.duration_months} months</p></> },
            { key: 'eq', header: 'Equipment', align: 'right', render: (r) => r.equipment_count ?? 0 },
            { key: 'total', header: 'Total', align: 'right', render: (r) => money(r.total_amount) },
            { key: 'mgr', header: 'Manager', render: (r) => r.service_manager?.name ?? '—' },
            { key: 'status', header: 'Status', render: (r) => <StatusBadge status={r.status} /> },
          ]} />
        {list.data && list.data.pagination.total > 0 && <Pagination meta={list.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
      </Card>
    </div>
  );
}

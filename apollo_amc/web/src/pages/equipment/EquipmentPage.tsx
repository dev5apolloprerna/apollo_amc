import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { Plus, Upload, Wrench } from 'lucide-react';
import { Button, Card } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCompanyAuth } from '@/context/AuthContext';
import { useListParams } from '@/hooks/useListParams';
import { useCanWrite } from '@/hooks/useWritable';
import { fetchList, fetchOne } from '@/services/resources';
import type { EquipmentCategory, EquipmentRow } from '@/types/core';
import { date } from '@/utils/format';

export default function EquipmentPage() {
  const nav = useNavigate();
  const { can } = useCompanyAuth();
  const lp = useListParams();
  const canCreate = useCanWrite('equipment.create');
  const list = useQuery({ queryKey: ['equipment', lp.params], queryFn: () => fetchList<EquipmentRow>('/equipment', { ...lp.params, page: lp.page }), placeholderData: keepPreviousData });
  const cats = useQuery({ queryKey: ['equipment-categories'], queryFn: () => fetchOne<EquipmentCategory[]>('/equipment-categories') });

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Equipment</h1>
          <p className="mt-1 text-sm text-ink-muted">Every machine you service, with its warranty and AMC coverage.</p>
        </div>
        <div className="flex gap-2">
          {can('imports.create') && <Button variant="outline" onClick={() => nav('/imports?type=equipment')}><Upload className="h-4 w-4" /> Import</Button>}
          {canCreate && <Button onClick={() => nav('/equipment/new')}><Plus className="h-4 w-4" /> Add equipment</Button>}
        </div>
      </div>
      <Card>
        <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Asset code, name, serial, customer…"
          filters={<>
            <FilterSelect label="Type" value={lp.get('category_id')} onChange={(v) => lp.set('category_id', v)} options={(cats.data ?? []).map((c) => ({ value: String(c.id), label: c.name }))} />
            <FilterSelect label="Warranty" value={lp.get('warranty')} onChange={(v) => lp.set('warranty', v)} options={[{ value: 'active', label: 'In warranty' }, { value: 'expiring', label: 'Expiring in 30 days' }, { value: 'expired', label: 'Expired' }, { value: 'none', label: 'No warranty' }]} />
            <FilterSelect label="AMC" value={lp.get('amc')} onChange={(v) => lp.set('amc', v)} options={[{ value: 'covered', label: 'Under AMC' }, { value: 'not_covered', label: 'Not under AMC' }]} />
            <FilterSelect label="Status" value={lp.get('status')} onChange={(v) => lp.set('status', v)} options={[{ value: 'active', label: 'Active' }, { value: 'under_repair', label: 'Under repair' }, { value: 'inactive', label: 'Inactive' }, { value: 'scrapped', label: 'Scrapped' }]} />
          </>} />
        <DataTable rows={list.data?.items} loading={list.isLoading} rowKey={(e) => e.id} onRowClick={(e) => nav(`/equipment/${e.id}`)}
          emptyIcon={Wrench} emptyTitle="No equipment found" emptyText="Register equipment against a customer, or import it from Excel."
          columns={[
            { key: 'name', header: 'Equipment', render: (e) => <><p className="font-semibold">{e.name}</p><p className="text-xs text-ink-muted">{e.asset_code}{e.brand ? ` · ${e.brand}` : ''}{e.model_no ? ` ${e.model_no}` : ''}</p></> },
            { key: 'serial', header: 'Serial no.', render: (e) => e.serial_no ?? '—' },
            { key: 'customer', header: 'Customer', render: (e) => <>{e.customer?.name}<p className="text-xs text-ink-muted">{e.location_name}</p></> },
            { key: 'cat', header: 'Type', render: (e) => e.category?.name ?? '—' },
            { key: 'warranty', header: 'Warranty', render: (e) => <>{e.warranty_status ? <StatusBadge status={e.warranty_status} /> : '—'}{e.warranty_expiry && <p className="text-xs text-ink-muted">till {date(e.warranty_expiry)}</p>}</> },
            { key: 'status', header: 'Status', render: (e) => <StatusBadge status={e.status} /> },
          ]} />
        {list.data && list.data.pagination.total > 0 && <Pagination meta={list.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
      </Card>
    </div>
  );
}

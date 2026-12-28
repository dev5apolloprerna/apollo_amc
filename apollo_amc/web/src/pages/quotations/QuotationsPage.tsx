import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { FileText, Plus } from 'lucide-react';
import { Button, Card } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useListParams } from '@/hooks/useListParams';
import { useCanWrite } from '@/hooks/useWritable';
import { fetchList } from '@/services/resources';
import { QUOTATION_TYPES, type QuotationRow } from '@/types/commercial';
import { date, label, money } from '@/utils/format';

export default function QuotationsPage() {
  const nav = useNavigate();
  const lp = useListParams();
  const canCreate = useCanWrite('quotations.create');
  const list = useQuery({ queryKey: ['quotations', lp.params, lp.page], queryFn: () => fetchList<QuotationRow>('/quotations', { ...lp.params, page: lp.page }), placeholderData: keepPreviousData });
  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Quotations</h1>
          <p className="mt-1 text-sm text-ink-muted">GST quotations for new AMCs, renewals, repairs and parts. Customers can accept online.</p>
        </div>
        {canCreate && <Button onClick={() => nav('/quotations/new')}><Plus className="h-4 w-4" /> New quotation</Button>}
      </div>
      <Card>
        <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Quotation no. or customer…"
          filters={<>
            <FilterSelect label="Status" value={lp.get('status')} onChange={(v) => lp.set('status', v)} options={[{ value: 'open', label: 'Open' },
              ...['draft', 'sent', 'viewed', 'accepted', 'rejected', 'expired', 'converted'].map((s) => ({ value: s, label: label(s) }))]} />
            <FilterSelect label="Type" value={lp.get('type')} onChange={(v) => lp.set('type', v)} options={QUOTATION_TYPES} />
          </>} />
        <DataTable rows={list.data?.items} loading={list.isLoading} rowKey={(q) => q.id} onRowClick={(q) => nav(`/quotations/${q.id}`)} emptyIcon={FileText} emptyTitle="No quotations yet"
          columns={[
            { key: 'no', header: 'Quotation', render: (q) => <><p className="font-semibold">{q.quotation_no}</p><p className="text-xs text-ink-muted">{QUOTATION_TYPES.find((t) => t.value === q.type)?.label}</p></> },
            { key: 'customer', header: 'Customer', render: (q) => <>{q.customer_name}<p className="text-xs text-ink-muted">{q.customer_code}</p></> },
            { key: 'date', header: 'Date', render: (q) => <>{date(q.quotation_date)}<p className="text-xs text-ink-muted">valid till {date(q.valid_until)}</p></> },
            { key: 'total', header: 'Total', align: 'right', render: (q) => <span className="font-semibold">{money(q.grand_total)}</span> },
            { key: 'status', header: 'Status', render: (q) => <StatusBadge status={q.status} /> },
          ]} />
        {list.data && list.data.pagination.total > 0 && <Pagination meta={list.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
      </Card>
    </div>
  );
}

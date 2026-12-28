import { useState } from 'react';
import { keepPreviousData, useQuery, useQueryClient } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { IndianRupee, Plus, Receipt } from 'lucide-react';
import { Badge, Button, Card } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { RecordPaymentModal } from '@/components/commercial/RecordPaymentModal';
import { useListParams } from '@/hooks/useListParams';
import { useCanWrite } from '@/hooks/useWritable';
import { fetchList } from '@/services/resources';
import type { InvoiceRow } from '@/types/commercial';
import { date, money } from '@/utils/format';

export default function InvoicesPage() {
  const nav = useNavigate();
  const qc = useQueryClient();
  const lp = useListParams();
  const canCreate = useCanWrite('customer_payments.create');
  const [pay, setPay] = useState(false);
  const list = useQuery({ queryKey: ['invoices', lp.params, lp.page], queryFn: () => fetchList<InvoiceRow>('/invoices', { ...lp.params, page: lp.page }), placeholderData: keepPreviousData });
  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Invoices</h1>
          <p className="mt-1 text-sm text-ink-muted">GST tax invoices to customers, with what has been paid and what is still due.</p>
        </div>
        {canCreate && <div className="flex gap-2"><Button variant="outline" onClick={() => setPay(true)}><IndianRupee className="h-4 w-4" /> Record payment</Button><Button onClick={() => nav('/invoices/new')}><Plus className="h-4 w-4" /> New invoice</Button></div>}
      </div>
      <Card>
        <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Invoice no. or customer…"
          filters={<FilterSelect label="Status" value={lp.get('status')} onChange={(v) => lp.set('status', v)} options={[
            { value: 'unpaid', label: 'Unpaid / part paid' }, { value: 'overdue', label: 'Overdue' }, { value: 'paid', label: 'Paid' }, { value: 'cancelled', label: 'Cancelled' }]} />} />
        <DataTable rows={list.data?.items} loading={list.isLoading} rowKey={(i) => i.id} onRowClick={(i) => nav(`/invoices/${i.id}`)} emptyIcon={Receipt} emptyTitle="No invoices yet"
          emptyText="Raise one from an AMC contract, an accepted quotation, or create it here."
          columns={[
            { key: 'no', header: 'Invoice', render: (i) => <><p className="font-semibold">{i.invoice_no}</p><p className="text-xs text-ink-muted">{i.contract_no ?? ''}</p></> },
            { key: 'customer', header: 'Customer', render: (i) => <>{i.customer_name}<p className="text-xs text-ink-muted">{i.customer_code}</p></> },
            { key: 'date', header: 'Date', render: (i) => <>{date(i.invoice_date)}{i.due_date && <p className={i.overdue ? 'text-xs font-semibold text-danger' : 'text-xs text-ink-muted'}>due {date(i.due_date)}</p>}</> },
            { key: 'total', header: 'Total', align: 'right', render: (i) => money(i.total_amount) },
            { key: 'bal', header: 'Balance', align: 'right', render: (i) => <span className={Number(i.balance) > 0 ? 'font-semibold' : 'text-ink-muted'}>{money(i.balance)}</span> },
            { key: 'status', header: 'Status', render: (i) => <div className="flex gap-1"><StatusBadge status={i.status} />{i.overdue && <Badge tone="danger">Overdue</Badge>}</div> },
          ]} />
        {list.data && list.data.pagination.total > 0 && <Pagination meta={list.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
      </Card>
      {pay && <RecordPaymentModal onClose={() => setPay(false)} onDone={() => { void qc.invalidateQueries({ queryKey: ['invoices'] }); void qc.invalidateQueries({ queryKey: ['payments'] }); }} />}
    </div>
  );
}

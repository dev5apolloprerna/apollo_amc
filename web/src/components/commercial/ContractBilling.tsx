import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { RefreshCcw, Receipt } from 'lucide-react';
import { toast } from 'sonner';
import { Button, Card, CardHeader } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCompanyAuth } from '@/context/AuthContext';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchList, send } from '@/services/resources';
import type { InvoiceRow } from '@/types/commercial';
import { date, money } from '@/utils/format';

/** Invoices of an AMC contract + "Raise invoice" and "Start renewal". */
export function ContractBilling({ contractId, status }: { contractId: number; status: string }) {
  const nav = useNavigate();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const canInvoice = useCanWrite('customer_payments.create');
  const canRenew = useCanWrite('renewals.create');
  const live = !['draft', 'cancelled'].includes(status);
  const q = useQuery({ queryKey: ['invoices', { amc_contract_id: contractId }], queryFn: () => fetchList<InvoiceRow>('/invoices', { amc_contract_id: contractId, per_page: 20 }), enabled: can('customer_payments.view') });
  const invoice = useMutation({
    mutationFn: (force: boolean) => send<{ id: number }>('post', `/amc-contracts/${contractId}/invoice`, { force }),
    onSuccess: (r) => { toast.success(r.message); void qc.invalidateQueries({ queryKey: ['invoices'] }); nav(`/invoices/${r.data.id}`); },
    onError: (e, force) => {
      const a = toApiError(e);
      if (a.status === 409 && !force && window.confirm(`${a.message}\n\nRaise another invoice anyway?`)) invoice.mutate(true);
      else toast.error(a.message);
    },
  });
  const renewal = useMutation({
    mutationFn: () => send<{ id: number }>('post', `/amc-contracts/${contractId}/renewal`),
    onSuccess: (r) => nav(`/renewals/${r.data.id}`),
    onError: (e) => toast.error(toApiError(e).message),
  });
  if (!can('customer_payments.view') && !canRenew) return null;
  return (
    <Card>
      <CardHeader title="Billing & renewal" actions={<div className="flex gap-2">
        {canRenew && ['active', 'expiring_soon', 'expired'].includes(status) && <Button size="sm" variant="outline" loading={renewal.isPending} onClick={() => renewal.mutate()}><RefreshCcw className="h-4 w-4" /> Renewal</Button>}
        {canInvoice && live && <Button size="sm" loading={invoice.isPending} onClick={() => invoice.mutate(false)}><Receipt className="h-4 w-4" /> Raise invoice</Button>}
      </div>} />
      {can('customer_payments.view') && (
        <DataTable rows={q.data?.items} loading={q.isLoading} rowKey={(i) => i.id} onRowClick={(i) => nav(`/invoices/${i.id}`)} emptyTitle="No invoices yet"
          columns={[
            { key: 'n', header: 'Invoice', render: (i) => <span className="font-semibold">{i.invoice_no}</span> },
            { key: 'd', header: 'Date', render: (i) => date(i.invoice_date) },
            { key: 't', header: 'Total', align: 'right', render: (i) => money(i.total_amount) },
            { key: 'b', header: 'Balance', align: 'right', render: (i) => money(i.balance) },
            { key: 's', header: 'Status', render: (i) => <StatusBadge status={i.status} /> },
          ]} />
      )}
    </Card>
  );
}

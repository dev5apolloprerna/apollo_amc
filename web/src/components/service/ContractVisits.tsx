import { useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { CalendarPlus, Wrench } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader, Modal, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchList, send } from '@/services/resources';
import type { VisitRow } from '@/types/service';
import { date } from '@/utils/format';
import { TechnicianSelect } from './TechnicianSelect';

/** Visits of one AMC contract + the "plan visits" action. */
export function ContractVisits({ contractId, status, preventive, start, end }: { contractId: number; status: string; preventive: number; start: string; end: string }) {
  const nav = useNavigate();
  const qc = useQueryClient();
  const canPlan = useCanWrite('service_visits.create');
  const [page, setPage] = useState(1);
  const [open, setOpen] = useState(false);
  const [f, setF] = useState({ first_visit_date: '', technician_id: '', visits_count: String(preventive || ''), replace: false });
  const q = useQuery({ queryKey: ['service-visits', { amc_contract_id: contractId, page }], queryFn: () => fetchList<VisitRow>('/service-visits', { amc_contract_id: contractId, page, sort: 'date' }), placeholderData: keepPreviousData });
  const total = q.data?.pagination.total ?? 0;
  const plan = useMutation({
    mutationFn: () => send('post', `/amc-contracts/${contractId}/plan-visits`, {
      first_visit_date: f.first_visit_date || null, technician_id: f.technician_id ? Number(f.technician_id) : null,
      visits_count: f.visits_count ? Number(f.visits_count) : null, replace: total > 0 ? true : f.replace,
    }),
    onSuccess: (r) => { toast.success(r.message); setOpen(false); void qc.invalidateQueries({ queryKey: ['service-visits'] }); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  const running = ['active', 'expiring_soon'].includes(status);

  return (
    <Card>
      <CardHeader title="Service visits" description={total ? `${total} visit(s)` : running ? 'No visits planned yet.' : 'Visits are planned when the contract is activated.'}
        actions={canPlan && running && <Button size="sm" variant="outline" onClick={() => setOpen(true)}><CalendarPlus className="h-4 w-4" /> {total ? 'Re-plan visits' : 'Plan visits'}</Button>} />
      <DataTable rows={q.data?.items} loading={q.isLoading} rowKey={(v) => v.id} onRowClick={(v) => nav(`/visits/${v.id}`)} emptyIcon={Wrench} emptyTitle="No visits"
        columns={[
          { key: 'seq', header: '#', render: (v) => v.sequence_no ?? '—' },
          { key: 'date', header: 'Date', render: (v) => date(v.scheduled_date) },
          { key: 'no', header: 'Visit', render: (v) => <span className="font-semibold">{v.visit_no}</span> },
          { key: 'kind', header: 'Type', render: (v) => <StatusBadge status={v.kind === 'breakdown' ? 'high' : 'scheduled'} /> },
          { key: 'tech', header: 'Technician', render: (v) => v.technician_name ?? '—' },
          { key: 'status', header: 'Status', render: (v) => <StatusBadge status={v.status} /> },
        ]} />
      {q.data && q.data.pagination.last_page > 1 && <Pagination meta={q.data.pagination} onPage={setPage} />}
      <Modal open={open} onClose={() => setOpen(false)} title={total ? 'Re-plan visits' : 'Plan visits'}
        footer={<><Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button><Button loading={plan.isPending} onClick={() => plan.mutate()}>{total ? 'Re-plan' : 'Plan'}</Button></>}>
        <div className="grid gap-4 sm:grid-cols-2">
          {total > 0 && <div className="sm:col-span-2"><Alert tone="warning">Open visits from today onwards (without a report) will be replaced. Completed and past visits are kept.</Alert></div>}
          <TextField label="First visit on" type="date" min={start} max={end} hint="Leave blank to spread evenly" value={f.first_visit_date} onChange={(e) => setF({ ...f, first_visit_date: e.target.value })} />
          <TextField label="Number of visits" type="number" min={1} value={f.visits_count} onChange={(e) => setF({ ...f, visits_count: e.target.value })} />
          <div className="sm:col-span-2"><TechnicianSelect value={f.technician_id} onChange={(v) => setF({ ...f, technician_id: v })} label="Default technician" placeholder="Assign later" /></div>
          <p className="text-xs text-ink-muted sm:col-span-2">Dates follow the contract’s service frequency. Visits falling on Sunday move to Monday.</p>
        </div>
      </Modal>
    </Card>
  );
}

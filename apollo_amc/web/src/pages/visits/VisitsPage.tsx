import { useMemo, useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { CalendarDays, ChevronLeft, ChevronRight, List, Plus, UserPlus, Wrench } from 'lucide-react';
import { toast } from 'sonner';
import { Badge, Button, Card, Modal, SelectField, TextField } from '@/components/ui';
import { CustomerPicker, type CustomerOption } from '@/components/data/CustomerPicker';
import { DataTable } from '@/components/data/DataTable';
import { FilterSelect, ListToolbar } from '@/components/data/ListToolbar';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { AssignModal, today } from '@/components/service/VisitActionModals';
import { TechnicianSelect } from '@/components/service/TechnicianSelect';
import { useCompanyAuth } from '@/context/AuthContext';
import { useListParams } from '@/hooks/useListParams';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchList, fetchOne, send } from '@/services/resources';
import type { EquipmentRow } from '@/types/core';
import { VISIT_KINDS, type CalendarVisit, type Technician, type VisitRow } from '@/types/service';
import { cn } from '@/utils/cn';
import { date, label } from '@/utils/format';

const STATUS_OPTIONS = ['open', 'scheduled', 'assigned', 'customer_confirmed', 'in_progress', 'overdue', 'on_hold', 'completed', 'cancelled']
  .map((s) => ({ value: s, label: s === 'open' ? 'Open (not done)' : label(s) }));

export default function VisitsPage() {
  const nav = useNavigate();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const lp = useListParams({ status: 'open', view: 'list' });
  const canAssign = useCanWrite('service_visits.assign');
  const canCreate = useCanWrite('service_visits.create');
  const [selected, setSelected] = useState<number[]>([]);
  const [assignIds, setAssignIds] = useState<number[] | null>(null);
  const [newOpen, setNewOpen] = useState(false);
  const view = lp.get('view');

  const { view: _v, ...filters } = lp.params;
  const list = useQuery({
    queryKey: ['service-visits', filters, lp.page],
    queryFn: () => fetchList<VisitRow>('/service-visits', { ...filters, page: lp.page }),
    placeholderData: keepPreviousData, enabled: view === 'list',
  });
  const techs = useQuery({ queryKey: ['tech-workload', ''], queryFn: () => fetchOne<Technician[]>('/technicians/workload'), enabled: can('technicians.view') });
  const refresh = () => { setSelected([]); void qc.invalidateQueries({ queryKey: ['service-visits'] }); void qc.invalidateQueries({ queryKey: ['visit-calendar'] }); };
  const toggle = (id: number) => setSelected((s) => (s.includes(id) ? s.filter((x) => x !== id) : [...s, id]));
  const openRows = (list.data?.items ?? []).filter((v) => ['scheduled', 'assigned', 'customer_confirmed', 'overdue', 'on_hold'].includes(v.status));

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Service visits</h1>
          <p className="mt-1 text-sm text-ink-muted">Planned maintenance from AMC contracts, breakdown visits from complaints and one-off visits.</p>
        </div>
        <div className="flex gap-2">
          <div className="flex rounded-lg border border-border bg-surface p-0.5">
            <button type="button" onClick={() => lp.set('view', 'list')} className={cn('flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-semibold', view === 'list' ? 'bg-secondary text-white' : 'text-ink-muted')}><List className="h-4 w-4" /> List</button>
            <button type="button" onClick={() => lp.set('view', 'calendar')} className={cn('flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-semibold', view === 'calendar' ? 'bg-secondary text-white' : 'text-ink-muted')}><CalendarDays className="h-4 w-4" /> Calendar</button>
          </div>
          {canCreate && <Button onClick={() => setNewOpen(true)}><Plus className="h-4 w-4" /> New visit</Button>}
        </div>
      </div>

      {view === 'calendar' ? <CalendarView technicianId={lp.get('technician_id')} onTechnician={(v) => lp.set('technician_id', v)} techs={techs.data ?? []} /> : (
        <Card>
          <ListToolbar search={lp.get('search')} onSearch={(v) => lp.set('search', v)} placeholder="Visit no. or customer…"
            filters={<>
              <FilterSelect label="Status" value={lp.get('status')} onChange={(v) => lp.set('status', v)} options={STATUS_OPTIONS} />
              <FilterSelect label="When" value={lp.get('date')} onChange={(v) => lp.set('date', v)} options={[{ value: 'today', label: 'Today' }, { value: 'upcoming', label: 'Upcoming' }]} />
              <FilterSelect label="Type" value={lp.get('kind')} onChange={(v) => lp.set('kind', v)} options={VISIT_KINDS} />
              {(techs.data ?? []).length > 0 && <FilterSelect label="Technician" value={lp.get('technician_id')} onChange={(v) => lp.set('technician_id', v)} options={(techs.data ?? []).map((t) => ({ value: String(t.user_id), label: t.name }))} />}
              <label className="flex items-center gap-1.5 text-sm"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={lp.get('unassigned') === '1'} onChange={(e) => lp.set('unassigned', e.target.checked ? '1' : '')} /> Unassigned</label>
            </>}
            actions={canAssign && selected.length > 0 && <Button size="sm" onClick={() => setAssignIds(selected)}><UserPlus className="h-4 w-4" /> Assign {selected.length}</Button>} />
          <DataTable rows={list.data?.items} loading={list.isLoading} rowKey={(v) => v.id} onRowClick={(v) => nav(`/visits/${v.id}`)} emptyIcon={Wrench} emptyTitle="No visits found"
            emptyText="Visits are planned automatically when an AMC contract is activated."
            columns={[
              ...(canAssign ? [{ key: 'sel', header: <input type="checkbox" aria-label="Select all" className="h-4 w-4 accent-secondary" checked={openRows.length > 0 && openRows.every((v) => selected.includes(v.id))}
                onChange={(e) => setSelected(e.target.checked ? openRows.map((v) => v.id) : [])} />, className: 'w-8',
                render: (v: VisitRow) => openRows.includes(v) ? <input type="checkbox" aria-label={`Select ${v.visit_no}`} className="h-4 w-4 accent-secondary" checked={selected.includes(v.id)} onClick={(e) => e.stopPropagation()} onChange={() => toggle(v.id)} /> : null }] : []),
              { key: 'date', header: 'Date', render: (v: VisitRow) => <><p className={cn('font-semibold', v.status === 'overdue' && 'text-danger')}>{date(v.scheduled_date)}</p><p className="text-xs text-ink-muted">{v.scheduled_time ?? 'Any time'}</p></> },
              { key: 'no', header: 'Visit', render: (v: VisitRow) => <><p className="font-semibold">{v.visit_no}</p><p className="text-xs text-ink-muted">{label(v.kind)}{v.contract_no ? ` · ${v.contract_no}` : ''}{v.complaint_no ? ` · ${v.complaint_no}` : ''}</p></> },
              { key: 'customer', header: 'Customer', render: (v: VisitRow) => <>{v.customer?.name}<p className="text-xs text-ink-muted">{v.location_name}</p></> },
              { key: 'tech', header: 'Technician', render: (v: VisitRow) => v.technician_name ?? <Badge tone="warning">Unassigned</Badge> },
              { key: 'eq', header: 'Equipment', align: 'right' as const, render: (v: VisitRow) => v.equipment_count ?? 0 },
              { key: 'status', header: 'Status', render: (v: VisitRow) => <div className="flex flex-wrap gap-1"><StatusBadge status={v.status} />{v.priority && <StatusBadge status={v.priority} />}</div> },
            ]} />
          {list.data && list.data.pagination.total > 0 && <Pagination meta={list.data.pagination} onPage={(p) => lp.set('page', String(p))} />}
        </Card>
      )}

      {assignIds && <AssignModal visitIds={assignIds} onClose={() => setAssignIds(null)} onDone={refresh} />}
      {newOpen && <NewVisitModal onClose={() => setNewOpen(false)} onDone={(id) => { refresh(); nav(`/visits/${id}`); }} />}
    </div>
  );
}

function CalendarView({ technicianId, onTechnician, techs }: { technicianId: string; onTechnician: (v: string) => void; techs: Technician[] }) {
  const nav = useNavigate();
  const [month, setMonth] = useState(() => { const d = new Date(); return new Date(d.getFullYear(), d.getMonth(), 1); });
  const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const days = useMemo(() => {
    const start = new Date(month);
    start.setDate(1 - ((month.getDay() + 6) % 7)); // Monday first
    return Array.from({ length: 42 }, (_, i) => { const d = new Date(start); d.setDate(start.getDate() + i); return d; });
  }, [month]);
  const from = iso(days[0]!);
  const to = iso(days[41]!);
  const q = useQuery({ queryKey: ['visit-calendar', from, to, technicianId], queryFn: () => fetchOne<CalendarVisit[]>('/service-visits/calendar', { from, to, technician_id: technicianId || undefined }) });
  const byDay = useMemo(() => {
    const m: Record<string, CalendarVisit[]> = {};
    (q.data ?? []).forEach((v) => { (m[v.date] ??= []).push(v); });
    return m;
  }, [q.data]);
  const todayIso = today();

  return (
    <Card>
      <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-4 py-3">
        <div className="flex items-center gap-2">
          <Button size="sm" variant="outline" aria-label="Previous month" onClick={() => setMonth(new Date(month.getFullYear(), month.getMonth() - 1, 1))}><ChevronLeft className="h-4 w-4" /></Button>
          <h2 className="w-40 text-center font-bold">{month.toLocaleDateString('en-IN', { month: 'long', year: 'numeric' })}</h2>
          <Button size="sm" variant="outline" aria-label="Next month" onClick={() => setMonth(new Date(month.getFullYear(), month.getMonth() + 1, 1))}><ChevronRight className="h-4 w-4" /></Button>
          <Button size="sm" variant="ghost" onClick={() => { const d = new Date(); setMonth(new Date(d.getFullYear(), d.getMonth(), 1)); }}>Today</Button>
        </div>
        {techs.length > 0 && <FilterSelect label="Technician" value={technicianId} onChange={onTechnician} options={techs.map((t) => ({ value: String(t.user_id), label: t.name }))} />}
      </div>
      <div className="grid grid-cols-7 border-b border-border bg-background text-center text-xs font-semibold uppercase tracking-wide text-ink-muted">
        {['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((d) => <div key={d} className="py-2">{d}</div>)}
      </div>
      <div className="grid grid-cols-7">
        {days.map((d) => {
          const key = iso(d);
          const items = byDay[key] ?? [];
          const inMonth = d.getMonth() === month.getMonth();
          return (
            <div key={key} className={cn('min-h-[7.5rem] border-b border-r border-border p-1.5 text-xs', !inMonth && 'bg-background/60 text-ink-subtle')}>
              <div className={cn('mb-1 flex h-6 w-6 items-center justify-center rounded-full font-semibold', key === todayIso && 'bg-secondary text-white')}>{d.getDate()}</div>
              <div className="space-y-1">
                {items.slice(0, 4).map((v) => (
                  <button key={v.id} type="button" onClick={() => nav(`/visits/${v.id}`)} title={`${v.visit_no} · ${v.customer ?? ''} · ${v.technician ?? 'Unassigned'}`}
                    className={cn('block w-full truncate rounded px-1.5 py-0.5 text-left font-medium',
                      v.status === 'completed' ? 'bg-success-soft text-success' : v.status === 'overdue' ? 'bg-danger-soft text-danger' : v.status === 'cancelled' ? 'bg-background text-ink-subtle line-through'
                        : v.kind === 'breakdown' ? 'bg-warning-soft text-warning' : v.technician_id ? 'bg-secondary-soft text-secondary' : 'bg-primary-soft text-primary')}>
                    {v.time ? `${v.time} ` : ''}{v.customer}
                  </button>
                ))}
                {items.length > 4 && <p className="px-1.5 text-ink-muted">+{items.length - 4} more</p>}
              </div>
            </div>
          );
        })}
      </div>
      <div className="flex flex-wrap gap-3 px-4 py-3 text-xs text-ink-muted">
        <span className="flex items-center gap-1"><span className="h-3 w-3 rounded bg-primary-soft" /> Unassigned</span>
        <span className="flex items-center gap-1"><span className="h-3 w-3 rounded bg-secondary-soft" /> Assigned</span>
        <span className="flex items-center gap-1"><span className="h-3 w-3 rounded bg-warning-soft" /> Breakdown</span>
        <span className="flex items-center gap-1"><span className="h-3 w-3 rounded bg-success-soft" /> Completed</span>
        <span className="flex items-center gap-1"><span className="h-3 w-3 rounded bg-danger-soft" /> Overdue</span>
      </div>
    </Card>
  );
}

function NewVisitModal({ onClose, onDone }: { onClose: () => void; onDone: (id: number) => void }) {
  const [customer, setCustomer] = useState<CustomerOption | null>(null);
  const [f, setF] = useState({ kind: 'inspection', scheduled_date: today(), scheduled_time: '', technician_id: '', note: '' });
  const [eq, setEq] = useState<number[]>([]);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const equipment = useQuery({ queryKey: ['equipment', { customer_id: customer?.id, per_page: 100 }], queryFn: () => fetchList<EquipmentRow>('/equipment', { customer_id: customer!.id, per_page: 100 }), enabled: Boolean(customer) });
  const m = useMutation({
    mutationFn: () => send<{ id: number }>('post', '/service-visits', {
      customer_id: customer?.id, kind: f.kind, scheduled_date: f.scheduled_date, scheduled_time: f.scheduled_time || null,
      technician_id: f.technician_id ? Number(f.technician_id) : null, note: f.note || null, equipment_ids: eq,
      location_id: equipment.data?.items.find((e) => eq.includes(e.id))?.location_id ?? null,
    }),
    onSuccess: (r) => { toast.success(r.message); onClose(); onDone(r.data.id); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  return (
    <Modal open onClose={onClose} size="lg" title="New visit" description="For complaints, use Complaints → Assign instead; it creates the breakdown visit for you."
      footer={<><Button variant="outline" onClick={onClose}>Cancel</Button><Button loading={m.isPending} onClick={() => m.mutate()}>Schedule visit</Button></>}>
      <div className="grid gap-4 sm:grid-cols-2">
        <div className="sm:col-span-2"><CustomerPicker required value={customer} onChange={(c) => { setCustomer(c); setEq([]); }} error={errors.customer_id?.[0]} /></div>
        <SelectField label="Visit type" value={f.kind} onChange={(e) => setF({ ...f, kind: e.target.value })} options={VISIT_KINDS} />
        <TextField label="Date" type="date" min={today()} value={f.scheduled_date} onChange={(e) => setF({ ...f, scheduled_date: e.target.value })} error={errors.scheduled_date?.[0]} />
        <TextField label="Time" type="time" value={f.scheduled_time} onChange={(e) => setF({ ...f, scheduled_time: e.target.value })} />
        <TechnicianSelect value={f.technician_id} onChange={(v) => setF({ ...f, technician_id: v })} date={f.scheduled_date} placeholder="Assign later" />
        {customer && (
          <fieldset className="sm:col-span-2">
            <legend className="field-label">Equipment</legend>
            {equipment.data?.items.length === 0 && <p className="text-sm text-ink-muted">No equipment registered for this customer.</p>}
            <div className="grid max-h-48 gap-1 overflow-y-auto sm:grid-cols-2">
              {equipment.data?.items.map((e) => (
                <label key={e.id} className="flex items-center gap-2 rounded border border-border px-2 py-1.5 text-sm">
                  <input type="checkbox" className="h-4 w-4 accent-secondary" checked={eq.includes(e.id)} onChange={() => setEq(eq.includes(e.id) ? eq.filter((x) => x !== e.id) : [...eq, e.id])} />
                  <span className="truncate">{e.name} <span className="text-ink-muted">· {e.asset_code}</span></span>
                </label>
              ))}
            </div>
          </fieldset>
        )}
        <TextField className="sm:col-span-2" label="Note" value={f.note} onChange={(e) => setF({ ...f, note: e.target.value })} />
      </div>
    </Modal>
  );
}

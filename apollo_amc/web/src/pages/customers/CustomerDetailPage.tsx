import { useState, type ReactNode } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { Archive, ArchiveRestore, ArrowLeft, FileSignature, MapPin, Pencil, Plus, Star, Trash2, Wrench } from 'lucide-react';
import { toast } from 'sonner';
import { Badge, Button, Card, CardHeader, Modal, SelectField, Skeleton, Tabs, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { INDIAN_STATES } from '@/data/indianStates';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchList, fetchOne, send } from '@/services/resources';
import type { ContractRow, CustomerDetail, CustomerLocation, EquipmentRow } from '@/types/core';
import { date, money } from '@/utils/format';

type Tab = 'overview' | 'locations' | 'equipment' | 'contracts';

export default function CustomerDetailPage() {
  const { id } = useParams();
  const nav = useNavigate();
  const qc = useQueryClient();
  const [tab, setTab] = useState<Tab>('overview');
  const canEdit = useCanWrite('customers.edit');
  const canDelete = useCanWrite('customers.delete');
  const q = useQuery({ queryKey: ['customer', id], queryFn: () => fetchOne<CustomerDetail>(`/customers/${id}`) });

  const action = useMutation({
    mutationFn: (a: 'archive' | 'restore' | 'delete') => (a === 'delete' ? send('delete', `/customers/${id}`) : send('post', `/customers/${id}/${a}`)),
    onSuccess: (r, a) => {
      toast.success(r.message);
      void qc.invalidateQueries({ queryKey: ['customers'] });
      if (a === 'delete') nav('/customers');
      else void q.refetch();
    },
    onError: (e) => toast.error(toApiError(e).message),
  });

  const c = q.data;
  if (!c) return <Skeleton className="h-96" />;

  return (
    <div className="space-y-6">
      <div>
        <Link to="/customers" className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Customers</Link>
        <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight">{c.name} <StatusBadge status={c.status} /></h1>
            <p className="mt-1 text-sm text-ink-muted">{c.customer_code} · {c.type === 'business' ? 'Business' : 'Individual'}{c.branch ? ` · ${c.branch.name}` : ''}</p>
          </div>
          <div className="flex flex-wrap gap-2">
            {canEdit && c.status !== 'archived' && <Button variant="outline" onClick={() => nav(`/customers/${c.id}/edit`)}><Pencil className="h-4 w-4" /> Edit</Button>}
            {canEdit && (c.status === 'archived'
              ? <Button variant="outline" loading={action.isPending} onClick={() => action.mutate('restore')}><ArchiveRestore className="h-4 w-4" /> Restore</Button>
              : <Button variant="outline" loading={action.isPending} onClick={() => window.confirm('Archive this customer? They will be hidden from lists but kept with their history.') && action.mutate('archive')}><Archive className="h-4 w-4" /> Archive</Button>)}
            {canDelete && <Button variant="ghost" onClick={() => window.confirm('Delete this customer permanently? Only possible when they have no equipment or contracts.') && action.mutate('delete')}><Trash2 className="h-4 w-4 text-danger" /></Button>}
          </div>
        </div>
      </div>

      <div className="grid gap-4 sm:grid-cols-3">
        <Stat label="Equipment" value={c.stats.equipment} />
        <Stat label="Active AMC contracts" value={c.stats.active_contracts} />
        <Stat label="Active contract value" value={money(c.stats.contract_value)} />
      </div>

      <Card>
        <div className="px-4">
          <Tabs<Tab> value={tab} onChange={setTab} tabs={[
            { key: 'overview', label: 'Overview' }, { key: 'locations', label: 'Locations', count: c.locations.length },
            { key: 'equipment', label: 'Equipment', count: c.stats.equipment }, { key: 'contracts', label: 'AMC contracts' },
          ]} />
        </div>
        {tab === 'overview' && <Overview c={c} />}
        {tab === 'locations' && <Locations c={c} onChange={() => q.refetch()} />}
        {tab === 'equipment' && <CustomerEquipment customerId={c.id} archived={c.status === 'archived'} />}
        {tab === 'contracts' && <CustomerContracts customerId={c.id} archived={c.status === 'archived'} />}
      </Card>
    </div>
  );
}

function Stat({ label, value }: { label: string; value: string | number }) {
  return <Card className="p-4"><p className="text-xs font-semibold uppercase tracking-wide text-ink-muted">{label}</p><p className="mt-1 text-2xl font-bold">{value}</p></Card>;
}

function Row({ label, children }: { label: string; children: ReactNode }) {
  return <div className="grid grid-cols-[10rem_1fr] gap-2 py-2 text-sm"><dt className="text-ink-muted">{label}</dt><dd className="font-medium">{children || '—'}</dd></div>;
}

function Overview({ c }: { c: CustomerDetail }) {
  const addr = [c.billing_address?.line1, c.billing_address?.line2, c.city, c.state, c.pincode].filter(Boolean).join(', ');
  return (
    <div className="grid gap-8 p-5 lg:grid-cols-2">
      <dl className="divide-y divide-border">
        <Row label="Mobile">{c.mobile}{c.alternate_mobile ? ` / ${c.alternate_mobile}` : ''}</Row>
        <Row label="Email">{c.email}</Row>
        <Row label="Contact person">{c.contact_person}</Row>
        <Row label="Company name">{c.company_name}</Row>
        <Row label="GSTIN">{c.gstin}</Row>
        <Row label="Billing address">{addr}</Row>
        <Row label="Account manager">{c.assigned_user?.name}</Row>
        <Row label="Notes"><span className="whitespace-pre-line">{c.notes}</span></Row>
      </dl>
      <div>
        <h3 className="mb-2 text-sm font-bold">Contacts</h3>
        {c.contacts.length === 0 ? <p className="text-sm text-ink-muted">No extra contacts.</p> : (
          <ul className="space-y-2">
            {c.contacts.map((p) => (
              <li key={p.id} className="rounded-lg border border-border p-3 text-sm">
                <p className="font-semibold">{p.name} {p.is_primary && <Badge tone="teal" className="ml-1">Primary</Badge>}</p>
                <p className="text-ink-muted">{[p.designation, p.mobile, p.email].filter(Boolean).join(' · ')}</p>
              </li>
            ))}
          </ul>
        )}
      </div>
    </div>
  );
}

const blankLoc = { id: 0, name: '', address_line1: '', address_line2: '', city: '', state_code: '', pincode: '', contact_person: '', contact_phone: '', is_primary: false };

function Locations({ c, onChange }: { c: CustomerDetail; onChange: () => void }) {
  const canCreate = useCanWrite('customer_locations.create');
  const canEdit = useCanWrite('customer_locations.edit');
  const canDelete = useCanWrite('customer_locations.delete');
  const [form, setForm] = useState<typeof blankLoc | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});

  const save = useMutation({
    mutationFn: (l: typeof blankLoc) => {
      const body = { ...l, state: INDIAN_STATES.find((s) => s.code === l.state_code)?.name ?? null, state_code: l.state_code || null, pincode: l.pincode || null,
        address_line2: l.address_line2 || null, contact_person: l.contact_person || null, contact_phone: l.contact_phone || null };
      return l.id ? send('put', `/customer-locations/${l.id}`, body) : send('post', `/customers/${c.id}/locations`, body);
    },
    onSuccess: (r) => { toast.success(r.message); setForm(null); setErrors({}); onChange(); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  const del = useMutation({
    mutationFn: (id: number) => send('delete', `/customer-locations/${id}`),
    onSuccess: (r) => { toast.success(r.message); onChange(); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  const edit = (l: CustomerLocation) => {
    setErrors({});
    setForm({ id: l.id, name: l.name, address_line1: l.address_line1, address_line2: l.address_line2 ?? '', city: l.city, state_code: l.state_code ?? '',
      pincode: l.pincode ?? '', contact_person: l.contact_person ?? '', contact_phone: l.contact_phone ?? '', is_primary: l.is_primary });
  };

  return (
    <>
      <CardHeader title="Service locations" description="Sites where equipment is installed and visits happen."
        actions={canCreate && c.status !== 'archived' && <Button size="sm" onClick={() => { setErrors({}); setForm({ ...blankLoc }); }}><Plus className="h-4 w-4" /> Add location</Button>} />
      <DataTable rows={c.locations} rowKey={(l) => l.id} emptyIcon={MapPin} emptyTitle="No locations"
        columns={[
          { key: 'name', header: 'Location', render: (l) => <><p className="font-semibold">{l.name} {l.is_primary && <Star className="inline h-3.5 w-3.5 fill-warning text-warning" aria-label="Primary" />}</p><p className="text-xs text-ink-muted">{[l.address_line1, l.address_line2, l.city, l.pincode].filter(Boolean).join(', ')}</p></> },
          { key: 'contact', header: 'Site contact', render: (l) => <>{l.contact_person ?? '—'}<p className="text-xs text-ink-muted">{l.contact_phone}</p></> },
          { key: 'eq', header: 'Equipment', align: 'right', render: (l) => l.equipment_count ?? 0 },
          { key: 'a', header: '', align: 'right', render: (l) => (
            <div className="flex justify-end gap-1">
              {canEdit && <Button size="sm" variant="ghost" aria-label="Edit" onClick={() => edit(l)}><Pencil className="h-4 w-4" /></Button>}
              {canDelete && <Button size="sm" variant="ghost" aria-label="Delete" onClick={() => window.confirm(`Delete location ${l.name}?`) && del.mutate(l.id)}><Trash2 className="h-4 w-4 text-danger" /></Button>}
            </div>
          ) },
        ]} />
      <Modal open={form !== null} onClose={() => setForm(null)} title={form?.id ? 'Edit location' : 'Add location'}
        footer={<><Button variant="outline" onClick={() => setForm(null)}>Cancel</Button><Button loading={save.isPending} onClick={() => form && save.mutate(form)}>Save</Button></>}>
        {form && (
          <div className="grid gap-4 sm:grid-cols-2">
            <TextField className="sm:col-span-2" label="Location name" required placeholder="e.g. Head office, Plant 2" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name?.[0]} />
            <TextField label="Address line 1" required value={form.address_line1} onChange={(e) => setForm({ ...form, address_line1: e.target.value })} error={errors.address_line1?.[0]} />
            <TextField label="Address line 2" value={form.address_line2} onChange={(e) => setForm({ ...form, address_line2: e.target.value })} />
            <TextField label="City" required value={form.city} onChange={(e) => setForm({ ...form, city: e.target.value })} error={errors.city?.[0]} />
            <SelectField label="State" placeholder="Select" value={form.state_code} onChange={(e) => setForm({ ...form, state_code: e.target.value })} options={INDIAN_STATES.map((s) => ({ value: s.code, label: s.name }))} />
            <TextField label="PIN code" maxLength={6} value={form.pincode} onChange={(e) => setForm({ ...form, pincode: e.target.value.replace(/\D/g, '') })} error={errors.pincode?.[0]} />
            <TextField label="Site contact person" value={form.contact_person} onChange={(e) => setForm({ ...form, contact_person: e.target.value })} />
            <TextField label="Site contact phone" value={form.contact_phone} onChange={(e) => setForm({ ...form, contact_phone: e.target.value })} />
            <label className="flex items-center gap-2 text-sm"><input type="checkbox" className="h-4 w-4 accent-secondary" checked={form.is_primary} onChange={(e) => setForm({ ...form, is_primary: e.target.checked })} /> Primary location</label>
          </div>
        )}
      </Modal>
    </>
  );
}

function CustomerEquipment({ customerId, archived }: { customerId: number; archived: boolean }) {
  const nav = useNavigate();
  const canCreate = useCanWrite('equipment.create');
  const [page, setPage] = useState(1);
  const q = useQuery({ queryKey: ['equipment', { customer_id: customerId, page }], queryFn: () => fetchList<EquipmentRow>('/equipment', { customer_id: customerId, page }), placeholderData: keepPreviousData });
  return (
    <>
      <CardHeader title="Equipment" actions={canCreate && !archived && <Button size="sm" onClick={() => nav(`/equipment/new?customer_id=${customerId}`)}><Plus className="h-4 w-4" /> Add equipment</Button>} />
      <DataTable rows={q.data?.items} loading={q.isLoading} rowKey={(e) => e.id} onRowClick={(e) => nav(`/equipment/${e.id}`)} emptyIcon={Wrench} emptyTitle="No equipment yet"
        columns={[
          { key: 'name', header: 'Equipment', render: (e) => <><p className="font-semibold">{e.name}</p><p className="text-xs text-ink-muted">{e.asset_code}{e.serial_no ? ` · S/N ${e.serial_no}` : ''}</p></> },
          { key: 'cat', header: 'Type', render: (e) => e.category?.name ?? '—' },
          { key: 'loc', header: 'Location', render: (e) => e.location_name ?? '—' },
          { key: 'w', header: 'Warranty', render: (e) => <>{e.warranty_status ? <StatusBadge status={e.warranty_status} /> : '—'}{e.warranty_expiry && <p className="text-xs text-ink-muted">{date(e.warranty_expiry)}</p>}</> },
          { key: 's', header: 'Status', render: (e) => <StatusBadge status={e.status} /> },
        ]} />
      {q.data && q.data.pagination.last_page > 1 && <Pagination meta={q.data.pagination} onPage={setPage} />}
    </>
  );
}

function CustomerContracts({ customerId, archived }: { customerId: number; archived: boolean }) {
  const nav = useNavigate();
  const canCreate = useCanWrite('amc_contracts.create');
  const [page, setPage] = useState(1);
  const q = useQuery({ queryKey: ['amc-contracts', { customer_id: customerId, page }], queryFn: () => fetchList<ContractRow>('/amc-contracts', { customer_id: customerId, page }), placeholderData: keepPreviousData });
  return (
    <>
      <CardHeader title="AMC contracts" actions={canCreate && !archived && <Button size="sm" onClick={() => nav(`/amc-contracts/new?customer_id=${customerId}`)}><Plus className="h-4 w-4" /> New contract</Button>} />
      <DataTable rows={q.data?.items} loading={q.isLoading} rowKey={(r) => r.id} onRowClick={(r) => nav(`/amc-contracts/${r.id}`)} emptyIcon={FileSignature} emptyTitle="No contracts yet"
        columns={[
          { key: 'no', header: 'Contract', render: (r) => <><p className="font-semibold">{r.contract_no}</p><p className="text-xs text-ink-muted">{r.amc_type?.name}</p></> },
          { key: 'period', header: 'Period', render: (r) => `${date(r.start_date)} – ${date(r.end_date)}` },
          { key: 'eq', header: 'Equipment', align: 'right', render: (r) => r.equipment_count ?? 0 },
          { key: 'value', header: 'Total', align: 'right', render: (r) => money(r.total_amount) },
          { key: 's', header: 'Status', render: (r) => <StatusBadge status={r.status} /> },
        ]} />
      {q.data && q.data.pagination.last_page > 1 && <Pagination meta={q.data.pagination} onPage={setPage} />}
    </>
  );
}

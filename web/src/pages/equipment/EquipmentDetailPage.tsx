import { useState, type ReactNode } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Headset, Pencil, Plus, Printer, ShieldCheck, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { Button, Card, CardHeader, Modal, Skeleton, TextAreaField, TextField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useBlobUrl } from '@/hooks/useBlobUrl';
import { useCompanyAuth } from '@/context/AuthContext';
import { useCanWrite } from '@/hooks/useWritable';
import { toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { EquipmentDetail } from '@/types/core';
import { date } from '@/utils/format';

const blankW = { id: 0, provider: '', start_date: '', expiry_date: '', terms: '' };

export default function EquipmentDetailPage() {
  const { id } = useParams();
  const nav = useNavigate();
  const qc = useQueryClient();
  const canEdit = useCanWrite('equipment.edit');
  const canDelete = useCanWrite('equipment.delete');
  const canNewContract = useCanWrite('amc_contracts.create');
  const canComplain = useCanWrite('complaints.create');
  const canComplaintsView = useCompanyAuth().can('complaints.view');
  const canW = { create: useCanWrite('warranties.create'), edit: useCanWrite('warranties.edit'), del: useCanWrite('warranties.delete') };
  const q = useQuery({ queryKey: ['equipment-item', id], queryFn: () => fetchOne<EquipmentDetail>(`/equipment/${id}`) });
  const [w, setW] = useState<typeof blankW | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});

  const refresh = () => { void q.refetch(); void qc.invalidateQueries({ queryKey: ['equipment'] }); };
  const del = useMutation({
    mutationFn: () => send('delete', `/equipment/${id}`),
    onSuccess: (r) => { toast.success(r.message); void qc.invalidateQueries({ queryKey: ['equipment'] }); nav('/equipment'); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  const saveW = useMutation({
    mutationFn: (x: typeof blankW) => {
      const body = { provider: x.provider || null, start_date: x.start_date, expiry_date: x.expiry_date, terms: x.terms || null };
      return x.id ? send('put', `/warranties/${x.id}`, body) : send('post', `/equipment/${id}/warranties`, body);
    },
    onSuccess: (r) => { toast.success(r.message); setW(null); setErrors({}); refresh(); },
    onError: (e) => { const a = toApiError(e); setErrors(a.errors); toast.error(a.message); },
  });
  const delW = useMutation({
    mutationFn: (wid: number) => send('delete', `/warranties/${wid}`),
    onSuccess: (r) => { toast.success(r.message); refresh(); },
    onError: (e) => toast.error(toApiError(e).message),
  });

  const e = q.data;
  if (!e) return <Skeleton className="h-96" />;
  const loc = e.location ? [e.location.name, e.location.address_line1, e.location.city, e.location.pincode].filter(Boolean).join(', ') : null;

  return (
    <div className="space-y-6">
      <div>
        <Link to="/equipment" className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Equipment</Link>
        <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold tracking-tight">{e.name} <StatusBadge status={e.status} /></h1>
            <p className="mt-1 text-sm text-ink-muted">{e.asset_code}{e.category ? ` · ${e.category.name}` : ''}</p>
          </div>
          <div className="flex gap-2">
            {canComplain && <Button variant="outline" onClick={() => nav(`/complaints/new?customer_id=${e.customer_id}&equipment_id=${e.id}`)}><Headset className="h-4 w-4" /> Complaint</Button>}
            {canComplaintsView && <Button variant="ghost" onClick={() => nav(`/complaints?status=&equipment_id=${e.id}`)}>History</Button>}
            {canEdit && <Button variant="outline" onClick={() => nav(`/equipment/${e.id}/edit`)}><Pencil className="h-4 w-4" /> Edit</Button>}
            {canDelete && <Button variant="ghost" aria-label="Delete" onClick={() => window.confirm('Delete this equipment? Only possible when it is not on any AMC contract.') && del.mutate()}><Trash2 className="h-4 w-4 text-danger" /></Button>}
          </div>
        </div>
      </div>

      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader title="Details" />
          <dl className="divide-y divide-border px-5 pb-3">
            <Row label="Customer">{e.customer && <Link className="text-secondary hover:underline" to={`/customers/${e.customer.id}`}>{e.customer.name}</Link>}</Row>
            <Row label="Location">{loc}</Row>
            <Row label="Brand / model">{[e.brand, e.model_no].filter(Boolean).join(' ')}</Row>
            <Row label="Serial no.">{e.serial_no}</Row>
            <Row label="Quantity">{e.quantity}</Row>
            <Row label="Installed on">{e.installation_date && date(e.installation_date)}</Row>
            <Row label="Purchased on">{e.purchase_date && date(e.purchase_date)}</Row>
            {e.branch && <Row label="Branch">{e.branch.name}</Row>}
            {e.custom_fields.map((c) => (
              <Row key={c.field_key} label={c.label}>{c.value == null || c.value === '' ? null : c.field_type === 'boolean' ? (c.value === '1' ? 'Yes' : 'No') : `${c.value}${c.unit ? ` ${c.unit}` : ''}`}</Row>
            ))}
            <Row label="Notes"><span className="whitespace-pre-line">{e.notes}</span></Row>
          </dl>
        </Card>
        <Card>
          <CardHeader title="AMC coverage" actions={canNewContract && <Button size="sm" variant="outline" onClick={() => nav(`/amc-contracts/new?customer_id=${e.customer_id}&equipment_id=${e.id}`)}><Plus className="h-4 w-4" /> New contract</Button>} />
          <DataTable rows={e.contracts} rowKey={(c) => c.id} onRowClick={(c) => nav(`/amc-contracts/${c.id}`)} emptyIcon={ShieldCheck} emptyTitle="Not under any AMC"
            columns={[
              { key: 'no', header: 'Contract', render: (c) => <span className="font-semibold">{c.contract_no}</span> },
              { key: 'p', header: 'Period', render: (c) => `${date(c.start_date)} – ${date(c.end_date)}` },
              { key: 's', header: 'Status', render: (c) => <StatusBadge status={c.status} /> },
            ]} />
        </Card>
      </div>

      <Card>
        <CardHeader title="Warranty" actions={canW.create && <Button size="sm" onClick={() => { setErrors({}); setW({ ...blankW }); }}><Plus className="h-4 w-4" /> Add warranty</Button>} />
        <DataTable rows={e.warranties} rowKey={(x) => x.id} emptyIcon={ShieldCheck} emptyTitle="No warranty recorded"
          columns={[
            { key: 'p', header: 'Provider', render: (x) => x.provider ?? '—' },
            { key: 'period', header: 'Period', render: (x) => `${date(x.start_date)} – ${date(x.expiry_date)}` },
            { key: 't', header: 'Terms', render: (x) => <span className="text-ink-muted">{x.terms ?? '—'}</span> },
            { key: 's', header: 'Status', render: (x) => <StatusBadge status={x.status} /> },
            { key: 'a', header: '', align: 'right', render: (x) => (
              <div className="flex justify-end gap-1">
                {canW.edit && <Button size="sm" variant="ghost" aria-label="Edit" onClick={() => { setErrors({}); setW({ id: x.id, provider: x.provider ?? '', start_date: x.start_date, expiry_date: x.expiry_date, terms: x.terms ?? '' }); }}><Pencil className="h-4 w-4" /></Button>}
                {canW.del && <Button size="sm" variant="ghost" aria-label="Delete" onClick={() => window.confirm('Delete this warranty?') && delW.mutate(x.id)}><Trash2 className="h-4 w-4 text-danger" /></Button>}
              </div>
            ) },
          ]} />
      </Card>

      <QrLabel equipmentId={e.id} name={e.name} assetCode={e.asset_code} />

      <Modal open={w !== null} onClose={() => setW(null)} title={w?.id ? 'Edit warranty' : 'Add warranty'}
        footer={<><Button variant="outline" onClick={() => setW(null)}>Cancel</Button><Button loading={saveW.isPending} onClick={() => w && saveW.mutate(w)}>Save</Button></>}>
        {w && (
          <div className="grid gap-4 sm:grid-cols-2">
            <TextField className="sm:col-span-2" label="Provider" placeholder="Manufacturer / dealer / extended warranty" value={w.provider} onChange={(ev) => setW({ ...w, provider: ev.target.value })} />
            <TextField label="Start date" type="date" required value={w.start_date} onChange={(ev) => setW({ ...w, start_date: ev.target.value })} error={errors.start_date?.[0]} />
            <TextField label="Expiry date" type="date" required value={w.expiry_date} onChange={(ev) => setW({ ...w, expiry_date: ev.target.value })} error={errors.expiry_date?.[0]} />
            <TextAreaField className="sm:col-span-2" label="Terms" value={w.terms} onChange={(ev) => setW({ ...w, terms: ev.target.value })} />
          </div>
        )}
      </Modal>
    </div>
  );
}

function Row({ label, children }: { label: string; children?: ReactNode }) {
  return <div className="grid grid-cols-[9rem_1fr] gap-2 py-2 text-sm"><dt className="text-ink-muted">{label}</dt><dd className="font-medium">{children || '—'}</dd></div>;
}

function QrLabel({ equipmentId, name, assetCode }: { equipmentId: number; name: string; assetCode: string }) {
  const url = useBlobUrl(`/equipment/${equipmentId}/qr`);
  const print = () => {
    if (!url) return;
    const w = window.open('', '_blank', 'width=420,height=520');
    if (!w) return;
    w.document.write(`<html><head><title>${assetCode}</title></head><body style="font-family:sans-serif;text-align:center;padding:16px">
      <img src="${url}" style="width:220px;height:220px"/><div style="font-weight:bold;font-size:16px;margin-top:6px">${assetCode}</div>
      <div style="font-size:12px">${name.replace(/</g, '&lt;')}</div><div style="font-size:11px;margin-top:6px">Scan for service / report a problem</div>
      <script>window.onload=function(){window.print();}</script></body></html>`);
    w.document.close();
  };
  return (
    <Card>
      <CardHeader title="QR sticker" description="Customers scan it to see coverage and raise a service request — no login needed."
        actions={<Button size="sm" variant="outline" disabled={!url} onClick={print}><Printer className="h-4 w-4" /> Print label</Button>} />
      <div className="flex items-center gap-4 px-5 pb-5">
        {url ? <img src={url} alt={`QR code for ${assetCode}`} className="h-32 w-32 rounded-lg border border-border bg-white p-1" /> : <div className="h-32 w-32 animate-pulse rounded-lg bg-background" />}
        <p className="text-sm text-ink-muted">Stick it on the unit. Requests from the QR page appear under Complaints with source “QR code”.</p>
      </div>
    </Card>
  );
}

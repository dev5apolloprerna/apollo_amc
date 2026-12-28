import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader, SelectField, Skeleton, TextAreaField, TextField } from '@/components/ui';
import { useCompanyAuth } from '@/context/AuthContext';
import { INDIAN_STATES } from '@/data/indianStates';
import { toApiError } from '@/services/api';
import { fetchOne, send } from '@/services/resources';
import type { Branch, CustomerContact, CustomerDetail } from '@/types/core';

interface Dup { id: number; customer_code: string; name: string; mobile: string; email: string | null; gstin: string | null; status: string }

const blank = {
  type: 'business' as 'business' | 'individual', name: '', company_name: '', contact_person: '', mobile: '', alternate_mobile: '', email: '', gstin: '',
  line1: '', line2: '', city: '', state_code: '', pincode: '', branch_id: '', assigned_user_id: '', status: 'active', notes: '',
};
const blankContact: CustomerContact = { name: '', designation: '', mobile: '', email: '', is_primary: false, whatsapp_opt_in: true, email_opt_in: true };

export default function CustomerFormPage() {
  const { id } = useParams();
  const editing = Boolean(id);
  const nav = useNavigate();
  const qc = useQueryClient();
  const { can } = useCompanyAuth();
  const [f, setF] = useState(blank);
  const [contacts, setContacts] = useState<CustomerContact[]>([]);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [dups, setDups] = useState<Dup[]>([]);

  const existing = useQuery({ queryKey: ['customer', id], queryFn: () => fetchOne<CustomerDetail>(`/customers/${id}`), enabled: editing });
  const branches = useQuery({ queryKey: ['branches'], queryFn: () => fetchOne<Branch[]>('/branches'), enabled: can('branches.view') });
  const staff = useQuery({ queryKey: ['employee-options'], queryFn: () => fetchOne<{ user_id: number; name: string }[]>('/employees/options') });

  useEffect(() => {
    const c = existing.data;
    if (!c) return;
    setF({ type: c.type, name: c.name, company_name: c.company_name ?? '', contact_person: c.contact_person ?? '', mobile: c.mobile, alternate_mobile: c.alternate_mobile ?? '',
      email: c.email ?? '', gstin: c.gstin ?? '', line1: c.billing_address?.line1 ?? '', line2: c.billing_address?.line2 ?? '', city: c.city ?? '', state_code: c.state_code ?? '',
      pincode: c.pincode ?? '', branch_id: c.branch_id ? String(c.branch_id) : '', assigned_user_id: c.assigned_user ? String(c.assigned_user.id) : '', status: c.status === 'archived' ? 'active' : c.status, notes: c.notes ?? '' });
    setContacts(c.contacts);
  }, [existing.data]);

  // Live duplicate hint (mobile / email / GSTIN) — the server re-checks on save.
  useEffect(() => {
    const mobileOk = /^[6-9]\d{9}$/.test(f.mobile);
    const gstOk = f.gstin.length === 15;
    if (!mobileOk && !gstOk && !f.email.includes('@')) { setDups([]); return; }
    const t = setTimeout(async () => {
      try {
        setDups(await fetchOne<Dup[]>('/customers/duplicates', { mobile: mobileOk ? f.mobile : undefined, email: f.email || undefined, gstin: gstOk ? f.gstin : undefined, ignore_id: id }));
      } catch { /* hint only */ }
    }, 500);
    return () => clearTimeout(t);
  }, [f.mobile, f.email, f.gstin, id]);

  const set = (k: keyof typeof blank, v: string) => setF((p) => ({ ...p, [k]: v }));
  const err = (k: string) => errors[k]?.[0];

  const save = useMutation({
    mutationFn: (ignoreDuplicates: boolean) => {
      const st = INDIAN_STATES.find((s) => s.code === f.state_code);
      const body = {
        type: f.type, name: f.name, company_name: f.company_name || null, contact_person: f.contact_person || null, mobile: f.mobile,
        alternate_mobile: f.alternate_mobile || null, email: f.email || null, gstin: f.gstin || null,
        billing_address: { line1: f.line1 || null, line2: f.line2 || null }, city: f.city || null, state: st?.name ?? null, state_code: f.state_code || null,
        pincode: f.pincode || null, branch_id: f.branch_id ? Number(f.branch_id) : null, assigned_user_id: f.assigned_user_id ? Number(f.assigned_user_id) : null,
        status: f.status, notes: f.notes || null,
        contacts: contacts.filter((c) => c.name.trim()).map((c) => ({ ...c, designation: c.designation || null, mobile: c.mobile || null, email: c.email || null })),
        ignore_duplicates: ignoreDuplicates,
      };
      return editing ? send('put', `/customers/${id}`, body) : send<{ id: number }>('post', '/customers', body);
    },
    onSuccess: (r) => {
      toast.success(r.message);
      void qc.invalidateQueries({ queryKey: ['customers'] });
      void qc.invalidateQueries({ queryKey: ['customer', id] });
      nav(`/customers/${editing ? id : (r.data as { id: number }).id}`);
    },
    onError: (e) => {
      const a = toApiError(e);
      setErrors(a.errors);
      if (a.status === 409 && a.errors.duplicates) {
        if (window.confirm(`${a.message}\n\nSave anyway as a separate customer?`)) save.mutate(true);
        return;
      }
      toast.error(a.message);
    },
  });

  if (editing && !existing.data) return <Skeleton className="h-96" />;

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <div>
        <Link to={editing ? `/customers/${id}` : '/customers'} className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"><ArrowLeft className="h-4 w-4" /> Back</Link>
        <h1 className="mt-2 text-2xl font-bold tracking-tight">{editing ? `Edit ${existing.data?.name}` : 'Add customer'}</h1>
        {!editing && <p className="mt-1 text-sm text-ink-muted">The billing address also becomes the first service location. You can add more sites later.</p>}
      </div>

      {errors.customers && <Alert tone="danger">{errors.customers[0]}</Alert>}
      {dups.length > 0 && (
        <Alert tone="warning" title="Possible duplicate">
          {dups.map((d) => <p key={d.id}><Link className="font-semibold underline" to={`/customers/${d.id}`}>{d.customer_code} · {d.name}</Link> — {d.mobile}{d.email ? `, ${d.email}` : ''}{d.gstin ? `, ${d.gstin}` : ''} ({d.status})</p>)}
        </Alert>
      )}

      <Card>
        <CardHeader title="Customer details" />
        <div className="grid gap-4 p-5 sm:grid-cols-2">
          <SelectField label="Type" value={f.type} onChange={(e) => set('type', e.target.value)} options={[{ value: 'business', label: 'Business' }, { value: 'individual', label: 'Individual' }]} />
          <TextField label={f.type === 'business' ? 'Business name' : 'Full name'} required value={f.name} onChange={(e) => set('name', e.target.value)} error={err('name')} />
          {f.type === 'business' && <TextField label="Registered company name" value={f.company_name} onChange={(e) => set('company_name', e.target.value)} />}
          {f.type === 'business' && <TextField label="Contact person" value={f.contact_person} onChange={(e) => set('contact_person', e.target.value)} />}
          <TextField label="Mobile" required inputMode="numeric" maxLength={10} value={f.mobile} onChange={(e) => set('mobile', e.target.value.replace(/\D/g, ''))} error={err('mobile')} />
          <TextField label="Alternate mobile" inputMode="numeric" maxLength={10} value={f.alternate_mobile} onChange={(e) => set('alternate_mobile', e.target.value.replace(/\D/g, ''))} error={err('alternate_mobile')} />
          <TextField label="Email" type="email" value={f.email} onChange={(e) => set('email', e.target.value)} error={err('email')} />
          <TextField label="GSTIN" maxLength={15} value={f.gstin} onChange={(e) => {
            const g = e.target.value.toUpperCase();
            setF((p) => ({ ...p, gstin: g, state_code: /^\d{2}/.test(g) && !p.state_code ? g.slice(0, 2) : p.state_code }));
          }} error={err('gstin')} hint="State is picked from the first two digits." />
        </div>
      </Card>

      <Card>
        <CardHeader title="Billing address" />
        <div className="grid gap-4 p-5 sm:grid-cols-2">
          <TextField label="Address line 1" value={f.line1} onChange={(e) => set('line1', e.target.value)} error={err('billing_address.line1')} />
          <TextField label="Address line 2" value={f.line2} onChange={(e) => set('line2', e.target.value)} />
          <TextField label="City" value={f.city} onChange={(e) => set('city', e.target.value)} error={err('city')} />
          <SelectField label="State" placeholder="Select" value={f.state_code} onChange={(e) => set('state_code', e.target.value)} options={INDIAN_STATES.map((s) => ({ value: s.code, label: s.name }))} />
          <TextField label="PIN code" inputMode="numeric" maxLength={6} value={f.pincode} onChange={(e) => set('pincode', e.target.value.replace(/\D/g, ''))} error={err('pincode')} />
        </div>
      </Card>

      <Card>
        <CardHeader title="Contacts" description="People to call for visits, approvals and payments."
          actions={<Button size="sm" variant="outline" onClick={() => setContacts([...contacts, { ...blankContact, is_primary: contacts.length === 0 }])}><Plus className="h-4 w-4" /> Add contact</Button>} />
        <div className="space-y-3 p-5">
          {contacts.length === 0 && <p className="text-sm text-ink-muted">No extra contacts.</p>}
          {contacts.map((c, i) => {
            const upd = (patch: Partial<CustomerContact>) => setContacts(contacts.map((x, j) => (j === i ? { ...x, ...patch } : patch.is_primary ? { ...x, is_primary: false } : x)));
            return (
              <div key={c.id ?? `n${i}`} className="grid gap-3 rounded-lg border border-border p-3 sm:grid-cols-[1fr_1fr_1fr_1fr_auto]">
                <TextField label="Name" value={c.name} onChange={(e) => upd({ name: e.target.value })} error={err(`contacts.${i}.name`)} />
                <TextField label="Designation" value={c.designation ?? ''} onChange={(e) => upd({ designation: e.target.value })} />
                <TextField label="Mobile" value={c.mobile ?? ''} onChange={(e) => upd({ mobile: e.target.value })} />
                <TextField label="Email" value={c.email ?? ''} onChange={(e) => upd({ email: e.target.value })} error={err(`contacts.${i}.email`)} />
                <div className="flex items-end gap-3 pb-2">
                  <label className="flex items-center gap-1.5 text-xs"><input type="radio" className="accent-secondary" checked={c.is_primary} onChange={() => upd({ is_primary: true })} /> Primary</label>
                  <button type="button" aria-label="Remove contact" onClick={() => setContacts(contacts.filter((_, j) => j !== i))}><Trash2 className="h-4 w-4 text-danger" /></button>
                </div>
              </div>
            );
          })}
        </div>
      </Card>

      <Card>
        <CardHeader title="Assignment" />
        <div className="grid gap-4 p-5 sm:grid-cols-2">
          {(branches.data ?? []).length > 0 && <SelectField label="Branch" placeholder="No branch" value={f.branch_id} onChange={(e) => set('branch_id', e.target.value)} options={(branches.data ?? []).map((b) => ({ value: String(b.id), label: b.name }))} error={err('branch_id')} />}
          <SelectField label="Account manager" placeholder="Not assigned" value={f.assigned_user_id} onChange={(e) => set('assigned_user_id', e.target.value)} options={(staff.data ?? []).map((u) => ({ value: String(u.user_id), label: u.name }))} />
          {editing && <SelectField label="Status" value={f.status} onChange={(e) => set('status', e.target.value)} options={[{ value: 'active', label: 'Active' }, { value: 'inactive', label: 'Inactive' }]} />}
          <TextAreaField className="sm:col-span-2" label="Internal notes" value={f.notes} onChange={(e) => set('notes', e.target.value)} />
        </div>
      </Card>

      <div className="flex justify-end gap-2">
        <Button variant="outline" onClick={() => nav(-1)}>Cancel</Button>
        <Button loading={save.isPending} onClick={() => save.mutate(false)}>{editing ? 'Save changes' : 'Create customer'}</Button>
      </div>
    </div>
  );
}

import { useQuery } from '@tanstack/react-query';
import { SelectField } from '@/components/ui';
import { useCompanyAuth } from '@/context/AuthContext';
import { fetchOne } from '@/services/resources';
import type { Technician } from '@/types/service';

/** Technician picker showing each person's visits on the chosen date. */
export function TechnicianSelect({ value, onChange, date, error, label = 'Technician', placeholder = 'Select technician', required }: {
  value: string; onChange: (v: string) => void; date?: string; error?: string; label?: string; placeholder?: string; required?: boolean;
}) {
  const { can } = useCompanyAuth();
  const q = useQuery({ queryKey: ['tech-workload', date ?? ''], queryFn: () => fetchOne<Technician[]>('/technicians/workload', { date }), enabled: can('technicians.view') });
  return (
    <SelectField label={label} required={required} placeholder={placeholder} value={value} onChange={(e) => onChange(e.target.value)} error={error}
      options={(q.data ?? []).map((t) => ({ value: String(t.user_id), label: `${t.name}${t.is_technician ? '' : ' (manager)'} — ${t.visits_on_date} visit${t.visits_on_date === 1 ? '' : 's'}${date ? ' that day' : ' today'}` }))} />
  );
}

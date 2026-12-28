import { useEffect, useRef, useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { ChevronDown, X } from 'lucide-react';
import { fetchOne } from '@/services/resources';

export interface CustomerOption { id: number; customer_code: string; name: string; company_name: string | null; mobile: string; state_code: string | null }

/** Searchable customer select backed by /customers/options (30 matches at a time). */
export function CustomerPicker({ value, onChange, label = 'Customer', required, error, disabled }: {
  value: CustomerOption | null;
  onChange: (c: CustomerOption | null) => void;
  label?: string;
  required?: boolean;
  error?: string;
  disabled?: boolean;
}) {
  const [open, setOpen] = useState(false);
  const [term, setTerm] = useState('');
  const [debounced, setDebounced] = useState('');
  const box = useRef<HTMLDivElement>(null);
  useEffect(() => { const t = setTimeout(() => setDebounced(term), 250); return () => clearTimeout(t); }, [term]);
  useEffect(() => {
    const close = (e: MouseEvent) => box.current && !box.current.contains(e.target as Node) && setOpen(false);
    document.addEventListener('mousedown', close);
    return () => document.removeEventListener('mousedown', close);
  }, []);
  const q = useQuery({ queryKey: ['customer-options', debounced], queryFn: () => fetchOne<CustomerOption[]>('/customers/options', { search: debounced }), enabled: open });

  return (
    <div ref={box} className="relative">
      <span className="field-label">{label}{required && <span className="ml-0.5 text-danger">*</span>}</span>
      {value && !open ? (
        <div className="field-input flex items-center justify-between gap-2">
          <span className="truncate"><b>{value.name}</b> <span className="text-ink-muted">· {value.customer_code} · {value.mobile}</span></span>
          {!disabled && <button type="button" aria-label="Change customer" onClick={() => { onChange(null); setOpen(true); }}><X className="h-4 w-4 text-ink-subtle" /></button>}
        </div>
      ) : (
        <div className="relative">
          <input className="field-input pr-8" disabled={disabled} placeholder="Search name, code or mobile…" value={term} aria-invalid={error ? true : undefined}
            onFocus={() => setOpen(true)} onChange={(e) => { setTerm(e.target.value); setOpen(true); }} />
          <ChevronDown className="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle" />
        </div>
      )}
      {open && (
        <ul className="absolute z-30 mt-1 max-h-72 w-full overflow-y-auto rounded-lg border border-border bg-surface py-1 shadow-pop" role="listbox">
          {q.isLoading && <li className="px-3 py-2 text-sm text-ink-muted">Searching…</li>}
          {q.data?.length === 0 && <li className="px-3 py-2 text-sm text-ink-muted">No customers match.</li>}
          {q.data?.map((c) => (
            <li key={c.id}>
              <button type="button" className="w-full px-3 py-2 text-left text-sm hover:bg-background" onClick={() => { onChange(c); setOpen(false); setTerm(''); }}>
                <b>{c.name}</b> <span className="text-ink-muted">· {c.customer_code} · {c.mobile}</span>
              </button>
            </li>
          ))}
        </ul>
      )}
      {error && <p className="field-error">{error}</p>}
    </div>
  );
}

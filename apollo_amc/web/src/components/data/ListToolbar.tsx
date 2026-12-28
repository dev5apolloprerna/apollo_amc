import { useEffect, useState, type ReactNode } from 'react';
import { Search } from 'lucide-react';

/** Search box (debounced) + filter slot + actions slot, for list pages. */
export function ListToolbar({ search, onSearch, placeholder = 'Search…', filters, actions }: {
  search: string;
  onSearch: (v: string) => void;
  placeholder?: string;
  filters?: ReactNode;
  actions?: ReactNode;
}) {
  const [value, setValue] = useState(search);
  useEffect(() => setValue(search), [search]);
  useEffect(() => {
    const t = setTimeout(() => value.trim() !== search && onSearch(value.trim()), 300);
    return () => clearTimeout(t);
  }, [value, search, onSearch]);

  return (
    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-4 py-3">
      <div className="flex flex-1 flex-wrap items-center gap-2">
        <label className="relative">
          <span className="sr-only">Search</span>
          <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle" />
          <input value={value} onChange={(e) => setValue(e.target.value)} placeholder={placeholder} className="field-input w-64 py-2 pl-9" />
        </label>
        {filters}
      </div>
      {actions && <div className="flex items-center gap-2">{actions}</div>}
    </div>
  );
}

export function FilterSelect({ value, onChange, options, label }: { value: string; onChange: (v: string) => void; options: { value: string; label: string }[]; label: string }) {
  return (
    <select aria-label={label} value={value} onChange={(e) => onChange(e.target.value)} className="field-input w-auto py-2">
      <option value="">{label}: all</option>
      {options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
    </select>
  );
}

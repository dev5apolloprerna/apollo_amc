import { cn } from '@/utils/cn';

export function Tabs<T extends string>({ tabs, value, onChange }: { tabs: { key: T; label: string; count?: number | null }[]; value: T; onChange: (v: T) => void }) {
  return (
    <div className="flex gap-1 overflow-x-auto border-b border-border" role="tablist">
      {tabs.map((t) => (
        <button key={t.key} type="button" role="tab" aria-selected={value === t.key} onClick={() => onChange(t.key)}
          className={cn('-mb-px whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-semibold transition-colors',
            value === t.key ? 'border-secondary text-ink' : 'border-transparent text-ink-muted hover:text-ink')}>
          {t.label}
          {t.count != null && <span className="ml-1.5 rounded-full bg-background px-1.5 text-xs text-ink-muted">{t.count}</span>}
        </button>
      ))}
    </div>
  );
}

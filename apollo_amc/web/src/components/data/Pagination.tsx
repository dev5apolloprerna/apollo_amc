import { ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight } from 'lucide-react';
import type { Pagination as P } from '@/types/api';

export function Pagination({ meta, onPage }: { meta: P; onPage: (p: number) => void }) {
  const from = meta.total === 0 ? 0 : (meta.page - 1) * meta.per_page + 1;
  const to = Math.min(meta.page * meta.per_page, meta.total);
  const btn = 'flex h-8 w-8 items-center justify-center rounded-md border border-border bg-surface text-ink-muted hover:bg-background disabled:opacity-40 disabled:hover:bg-surface';

  return (
    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-border px-5 py-3 text-sm text-ink-muted">
      <span>Showing <b className="text-ink">{from}–{to}</b> of <b className="text-ink">{meta.total}</b></span>
      <div className="flex items-center gap-1.5">
        <button className={btn} disabled={meta.page <= 1} onClick={() => onPage(1)} aria-label="First page"><ChevronsLeft className="h-4 w-4" /></button>
        <button className={btn} disabled={meta.page <= 1} onClick={() => onPage(meta.page - 1)} aria-label="Previous page"><ChevronLeft className="h-4 w-4" /></button>
        <span className="px-2">Page {meta.page} of {Math.max(1, meta.last_page)}</span>
        <button className={btn} disabled={meta.page >= meta.last_page} onClick={() => onPage(meta.page + 1)} aria-label="Next page"><ChevronRight className="h-4 w-4" /></button>
        <button className={btn} disabled={meta.page >= meta.last_page} onClick={() => onPage(meta.last_page)} aria-label="Last page"><ChevronsRight className="h-4 w-4" /></button>
      </div>
    </div>
  );
}

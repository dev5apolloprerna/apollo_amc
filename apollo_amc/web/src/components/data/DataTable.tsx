import type { ReactNode } from 'react';
import { Inbox, type LucideIcon } from 'lucide-react';
import { EmptyState, Skeleton } from '@/components/ui';
import { cn } from '@/utils/cn';

export interface Column<T> {
  key: string;
  header: ReactNode;
  render: (row: T) => ReactNode;
  className?: string;
  align?: 'left' | 'right' | 'center';
}

export function DataTable<T>({ columns, rows, loading, rowKey, onRowClick, emptyTitle = 'Nothing here yet', emptyText, emptyIcon = Inbox, emptyAction }: {
  columns: Column<T>[];
  rows: T[] | undefined;
  loading?: boolean;
  rowKey: (row: T) => string | number;
  onRowClick?: (row: T) => void;
  emptyTitle?: string;
  emptyText?: ReactNode;
  emptyIcon?: LucideIcon;
  emptyAction?: ReactNode;
}) {
  const align = (a?: string) => (a === 'right' ? 'text-right' : a === 'center' ? 'text-center' : 'text-left');
  return (
    <div className="overflow-x-auto">
      <table className="min-w-full text-sm">
        <thead className="sticky top-0 bg-background/80 text-xs font-semibold uppercase tracking-wide text-ink-muted backdrop-blur">
          <tr>{columns.map((c) => <th key={c.key} className={cn('whitespace-nowrap px-4 py-3', align(c.align), c.className)}>{c.header}</th>)}</tr>
        </thead>
        <tbody className="divide-y divide-border">
          {loading && !rows && Array.from({ length: 5 }).map((_, i) => (
            <tr key={i}><td colSpan={columns.length} className="px-4 py-3.5"><Skeleton className="h-5 w-full" /></td></tr>
          ))}
          {rows?.map((r) => (
            <tr key={rowKey(r)} onClick={onRowClick ? () => onRowClick(r) : undefined}
              className={cn('hover:bg-background/60', onRowClick && 'cursor-pointer')}>
              {columns.map((c) => <td key={c.key} className={cn('px-4 py-3 align-top', align(c.align), c.className)}>{c.render(r)}</td>)}
            </tr>
          ))}
        </tbody>
      </table>
      {rows && rows.length === 0 && <EmptyState icon={emptyIcon} title={emptyTitle} description={emptyText} action={emptyAction} />}
    </div>
  );
}

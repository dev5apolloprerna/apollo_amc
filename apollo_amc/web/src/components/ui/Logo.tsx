import { cn } from '@/utils/cn';

export function Logo({ collapsed, light, className }: { collapsed?: boolean; light?: boolean; className?: string }) {
  return (
    <div className={cn('flex items-center gap-2.5', className)}>
      <svg viewBox="0 0 32 32" className="h-8 w-8 shrink-0" aria-hidden>
        <rect width="32" height="32" rx="8" className={light ? 'fill-white' : 'fill-primary'} />
        <path d="M9 22 16 8l7 14h-4l-3-6.5-3 6.5z" className={light ? 'fill-primary' : 'fill-white'} />
        <circle cx="16" cy="24" r="2" className="fill-secondary" />
      </svg>
      {!collapsed && (
        <span className={cn('text-lg font-bold tracking-tight', light ? 'text-white' : 'text-primary')}>
          Apollo <span className="text-secondary">AMC</span>
        </span>
      )}
    </div>
  );
}

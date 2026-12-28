import { useEffect, useRef, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { Bell, CheckCheck } from 'lucide-react';
import { fetchList, fetchOne, send } from '@/services/resources';
import { cn } from '@/utils/cn';

interface Item { id: number; title: string; body: string | null; action_url: string | null; read: boolean; created_at: string }

function ago(iso: string) {
  const m = Math.round((Date.now() - new Date(iso).getTime()) / 60000);
  if (m < 1) return 'just now';
  if (m < 60) return `${m} min ago`;
  if (m < 1440) return `${Math.round(m / 60)} h ago`;
  return new Date(iso).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
}

/** Header bell: unread count (polled every minute) and the latest messages. */
export function NotificationBell() {
  const nav = useNavigate();
  const qc = useQueryClient();
  const [open, setOpen] = useState(false);
  const box = useRef<HTMLDivElement>(null);
  const count = useQuery({ queryKey: ['notif-unread'], queryFn: () => fetchOne<{ unread: number }>('/notifications/unread'), refetchInterval: 60_000 });
  const list = useQuery({ queryKey: ['notif-list'], queryFn: () => fetchList<Item>('/notifications', { per_page: 15 }), enabled: open });
  const readAll = useMutation({ mutationFn: () => send('post', '/notifications/read-all'), onSuccess: () => { void qc.invalidateQueries({ queryKey: ['notif-unread'] }); void qc.invalidateQueries({ queryKey: ['notif-list'] }); } });
  useEffect(() => {
    const close = (e: MouseEvent) => box.current && !box.current.contains(e.target as Node) && setOpen(false);
    document.addEventListener('mousedown', close);
    return () => document.removeEventListener('mousedown', close);
  }, []);
  const unread = count.data?.unread ?? 0;

  const openItem = async (n: Item) => {
    setOpen(false);
    if (!n.read) { await send('post', `/notifications/${n.id}/read`).catch(() => null); void qc.invalidateQueries({ queryKey: ['notif-unread'] }); }
    if (n.action_url) {
      try { const u = new URL(n.action_url, window.location.origin); nav(u.pathname + u.search); } catch { /* ignore */ }
    }
  };

  return (
    <div ref={box} className="relative">
      <button type="button" aria-label={`Notifications${unread ? ` (${unread} unread)` : ''}`} onClick={() => setOpen((o) => !o)} className="relative rounded-lg p-2 text-ink-muted hover:bg-background hover:text-ink">
        <Bell className="h-5 w-5" />
        {unread > 0 && <span className="absolute -right-0.5 -top-0.5 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-danger px-1 text-[10px] font-bold text-white">{unread > 99 ? '99+' : unread}</span>}
      </button>
      {open && (
        <div className="absolute right-0 z-40 mt-2 w-80 overflow-hidden rounded-card border border-border bg-surface shadow-pop">
          <div className="flex items-center justify-between border-b border-border px-4 py-2.5">
            <p className="text-sm font-bold">Notifications</p>
            {unread > 0 && <button type="button" onClick={() => readAll.mutate()} className="flex items-center gap-1 text-xs font-semibold text-secondary"><CheckCheck className="h-3.5 w-3.5" /> Mark all read</button>}
          </div>
          <ul className="max-h-96 divide-y divide-border overflow-y-auto">
            {list.isLoading && <li className="px-4 py-3 text-sm text-ink-muted">Loading…</li>}
            {list.data?.items.length === 0 && <li className="px-4 py-6 text-center text-sm text-ink-muted">You're all caught up.</li>}
            {list.data?.items.map((n) => (
              <li key={n.id}>
                <button type="button" onClick={() => void openItem(n)} className={cn('block w-full px-4 py-3 text-left hover:bg-background', !n.read && 'bg-secondary-soft/30')}>
                  <p className={cn('text-sm', !n.read && 'font-semibold')}>{n.title}</p>
                  {n.body && <p className="mt-0.5 line-clamp-2 text-xs text-ink-muted">{n.body}</p>}
                  <p className="mt-1 text-[11px] text-ink-subtle">{ago(n.created_at)}</p>
                </button>
              </li>
            ))}
          </ul>
        </div>
      )}
    </div>
  );
}

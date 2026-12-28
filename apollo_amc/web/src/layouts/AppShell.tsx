import { useEffect, useRef, useState, type ReactNode } from 'react';
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { ChevronDown, ChevronsLeft, ChevronsRight, LogOut, Menu, MonitorSmartphone, X, type LucideIcon } from 'lucide-react';
import { Badge, Logo } from '@/components/ui';
import { cn } from '@/utils/cn';

export interface NavItem {
  label: string;
  to: string;
  icon: LucideIcon;
  /** Hidden unless visible() returns true (UI only — the API enforces access). */
  visible?: () => boolean;
}

export interface NavSection {
  title?: string;
  items: NavItem[];
}

interface Props {
  sections: NavSection[];
  user: { name: string; email: string };
  contextLabel: string;
  contextBadge?: ReactNode;
  banner?: ReactNode;
  sessionsPath?: string;
  onLogout: () => Promise<void>;
  loginPath: string;
  headerExtra?: ReactNode;
}

const COLLAPSE_KEY = 'apollo-amc.sidebar-collapsed';

function readCollapsed() {
  try {
    return localStorage.getItem(COLLAPSE_KEY) === '1';
  } catch {
    return false;
  }
}

export function AppShell({ sections, user, contextLabel, contextBadge, banner, sessionsPath, onLogout, loginPath, headerExtra }: Props) {
  const [collapsed, setCollapsed] = useState(readCollapsed);
  const [mobileOpen, setMobileOpen] = useState(false);
  const location = useLocation();

  useEffect(() => setMobileOpen(false), [location.pathname]);
  useEffect(() => {
    try {
      localStorage.setItem(COLLAPSE_KEY, collapsed ? '1' : '0');
    } catch {
      /* storage unavailable — preference simply isn't remembered */
    }
  }, [collapsed]);

  const visibleSections = sections
    .map((s) => ({ ...s, items: s.items.filter((i) => !i.visible || i.visible()) }))
    .filter((s) => s.items.length > 0);

  const current = visibleSections.flatMap((s) => s.items).find((i) => location.pathname.startsWith(i.to));

  const nav = (isCollapsed: boolean) => (
    <nav className="flex-1 space-y-6 overflow-y-auto px-3 py-4" aria-label="Main">
      {visibleSections.map((section, i) => (
        <div key={section.title ?? i}>
          {section.title && !isCollapsed && (
            <p className="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-white/40">{section.title}</p>
          )}
          <ul className="space-y-1">
            {section.items.map(({ label, to, icon: Icon }) => (
              <li key={to}>
                <NavLink
                  to={to}
                  title={isCollapsed ? label : undefined}
                  className={({ isActive }) =>
                    cn(
                      'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                      isActive ? 'bg-white/10 text-white shadow-inner' : 'text-white/70 hover:bg-white/5 hover:text-white',
                      isCollapsed && 'justify-center px-0',
                    )
                  }
                >
                  {({ isActive }) => (
                    <>
                      <Icon className={cn('h-5 w-5 shrink-0', isActive ? 'text-secondary-soft' : 'text-white/60 group-hover:text-white')} />
                      {!isCollapsed && <span className="truncate">{label}</span>}
                    </>
                  )}
                </NavLink>
              </li>
            ))}
          </ul>
        </div>
      ))}
    </nav>
  );

  return (
    <div className="min-h-screen bg-background">
      {/* Desktop sidebar */}
      <aside
        className={cn(
          'fixed inset-y-0 left-0 z-30 hidden flex-col bg-primary transition-[width] duration-200 lg:flex',
          collapsed ? 'w-[var(--sidebar-width-collapsed)]' : 'w-[var(--sidebar-width)]',
        )}
      >
        <div className={cn('flex h-[var(--topbar-height)] items-center border-b border-white/10', collapsed ? 'justify-center' : 'px-5')}>
          <Logo light collapsed={collapsed} />
        </div>
        {nav(collapsed)}
        <button
          type="button"
          onClick={() => setCollapsed((c) => !c)}
          className="m-3 flex items-center justify-center gap-2 rounded-lg py-2 text-xs font-medium text-white/60 hover:bg-white/5 hover:text-white"
          aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
        >
          {collapsed ? <ChevronsRight className="h-4 w-4" /> : <><ChevronsLeft className="h-4 w-4" /> Collapse</>}
        </button>
      </aside>

      {/* Mobile drawer */}
      {mobileOpen && (
        <div className="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true">
          <div className="absolute inset-0 bg-ink/50" onClick={() => setMobileOpen(false)} />
          <aside className="absolute inset-y-0 left-0 flex w-72 flex-col bg-primary">
            <div className="flex h-[var(--topbar-height)] items-center justify-between border-b border-white/10 px-5">
              <Logo light />
              <button type="button" onClick={() => setMobileOpen(false)} className="text-white/70 hover:text-white" aria-label="Close menu">
                <X className="h-5 w-5" />
              </button>
            </div>
            {nav(false)}
          </aside>
        </div>
      )}

      <div className={cn('transition-[padding] duration-200', collapsed ? 'lg:pl-[var(--sidebar-width-collapsed)]' : 'lg:pl-[var(--sidebar-width)]')}>
        <header className="sticky top-0 z-20 flex h-[var(--topbar-height)] items-center gap-3 border-b border-border bg-surface/90 px-4 backdrop-blur sm:px-6">
          <button type="button" className="text-ink-muted hover:text-ink lg:hidden" onClick={() => setMobileOpen(true)} aria-label="Open menu">
            <Menu className="h-5 w-5" />
          </button>
          <nav aria-label="Breadcrumb" className="min-w-0 flex-1">
            <ol className="flex items-center gap-2 text-sm">
              <li className="hidden truncate text-ink-muted sm:block">{contextLabel}</li>
              {current && (
                <>
                  <li className="hidden text-ink-subtle sm:block" aria-hidden>/</li>
                  <li className="truncate font-semibold text-ink">{current.label}</li>
                </>
              )}
            </ol>
          </nav>
          {contextBadge}
          {headerExtra}
          <ProfileMenu user={user} sessionsPath={sessionsPath} onLogout={onLogout} loginPath={loginPath} />
        </header>

        {banner}
        <main className="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:py-8">
          <Outlet />
        </main>
      </div>
    </div>
  );
}

function ProfileMenu({ user, sessionsPath, onLogout, loginPath }: Pick<Props, 'user' | 'sessionsPath' | 'onLogout' | 'loginPath'>) {
  const [open, setOpen] = useState(false);
  const [busy, setBusy] = useState(false);
  const ref = useRef<HTMLDivElement>(null);
  const navigate = useNavigate();

  useEffect(() => {
    const close = (e: MouseEvent) => ref.current && !ref.current.contains(e.target as Node) && setOpen(false);
    document.addEventListener('mousedown', close);
    return () => document.removeEventListener('mousedown', close);
  }, []);

  const initials = user.name.split(/\s+/).map((p) => p[0]).slice(0, 2).join('').toUpperCase();

  return (
    <div className="relative" ref={ref}>
      <button
        type="button"
        onClick={() => setOpen((o) => !o)}
        className="flex items-center gap-2 rounded-lg px-1.5 py-1 hover:bg-background"
        aria-haspopup="menu"
        aria-expanded={open}
      >
        <span className="flex h-8 w-8 items-center justify-center rounded-full bg-secondary text-xs font-bold text-white">{initials}</span>
        <span className="hidden text-left sm:block">
          <span className="block max-w-[10rem] truncate text-sm font-semibold text-ink">{user.name}</span>
        </span>
        <ChevronDown className="hidden h-4 w-4 text-ink-subtle sm:block" />
      </button>
      {open && (
        <div role="menu" className="absolute right-0 mt-2 w-64 rounded-card border border-border bg-surface py-2 shadow-pop">
          <div className="border-b border-border px-4 pb-3 pt-1">
            <p className="truncate text-sm font-semibold">{user.name}</p>
            <p className="truncate text-xs text-ink-muted">{user.email}</p>
          </div>
          {sessionsPath && (
            <Link role="menuitem" to={sessionsPath} onClick={() => setOpen(false)} className="flex items-center gap-2 px-4 py-2 text-sm text-ink-muted hover:bg-background hover:text-ink">
              <MonitorSmartphone className="h-4 w-4" /> Signed-in devices
            </Link>
          )}
          <button
            role="menuitem"
            type="button"
            disabled={busy}
            onClick={async () => {
              setBusy(true);
              await onLogout().catch(() => undefined);
              navigate(loginPath, { replace: true });
            }}
            className="flex w-full items-center gap-2 px-4 py-2 text-sm text-danger hover:bg-danger-soft"
          >
            <LogOut className="h-4 w-4" /> {busy ? 'Signing out…' : 'Sign out'}
          </button>
        </div>
      )}
    </div>
  );
}

export function StatusBadge({ status }: { status: string }) {
  const tone = status === 'active' ? 'success' : status === 'suspended' ? 'danger' : 'warning';
  return <Badge tone={tone}>{status.replace(/_/g, ' ')}</Badge>;
}

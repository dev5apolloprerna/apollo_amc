import type { ReactNode } from 'react';
import { CalendarClock, QrCode, RefreshCcw, ShieldCheck } from 'lucide-react';
import { ApiStatusBanner } from '@/components/ApiStatusBanner';
import { Logo } from '@/components/ui';

const highlights = [
  { icon: RefreshCcw, text: 'Never miss an AMC renewal again' },
  { icon: CalendarClock, text: 'Preventive maintenance scheduled automatically' },
  { icon: QrCode, text: 'QR-tagged equipment with full service history' },
  { icon: ShieldCheck, text: 'Secure, isolated workspace for every company' },
];

export function AuthLayout({ title, subtitle, children, variant = 'company' }: {
  title: string;
  subtitle?: string;
  children: ReactNode;
  variant?: 'company' | 'admin';
}) {
  return (
    <div className="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
      <aside className="relative hidden overflow-hidden bg-primary lg:flex lg:flex-col lg:justify-between lg:p-12">
        <div className="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-secondary/25 blur-3xl" />
        <div className="pointer-events-none absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-white/10 blur-3xl" />
        <Logo light />
        <div className="relative">
          {variant === 'admin' ? (
            <>
              <p className="text-sm font-semibold uppercase tracking-widest text-secondary-soft/80">Platform administration</p>
              <h1 className="mt-3 text-4xl font-bold leading-tight text-white">Apollo Infotech<br />control centre</h1>
              <p className="mt-4 max-w-md text-white/70">Restricted to authorised Apollo Infotech staff. All activity is logged.</p>
            </>
          ) : (
            <>
              <h1 className="text-4xl font-bold leading-tight text-white">
                Manage every customer.<br />Every asset. Every service.<br />
                <span className="text-secondary-soft">Every renewal.</span>
              </h1>
              <ul className="mt-8 space-y-4">
                {highlights.map(({ icon: Icon, text }) => (
                  <li key={text} className="flex items-center gap-3 text-white/85">
                    <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10"><Icon className="h-5 w-5" /></span>
                    {text}
                  </li>
                ))}
              </ul>
            </>
          )}
        </div>
        <p className="relative text-xs text-white/50">© {new Date().getFullYear()} Apollo Infotech. All rights reserved.</p>
      </aside>

      <main className="flex items-center justify-center bg-background px-4 py-10 sm:px-8">
        <div className="w-full max-w-md">
          <Logo className="mb-8 lg:hidden" />
          <h2 className="text-2xl font-bold tracking-tight text-ink">{title}</h2>
          {subtitle && <p className="mt-1.5 text-sm text-ink-muted">{subtitle}</p>}
          <div className="mt-8">
            <ApiStatusBanner />
            {children}
          </div>
        </div>
      </main>
    </div>
  );
}

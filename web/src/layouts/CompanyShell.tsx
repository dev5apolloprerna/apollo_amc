import { useState } from 'react';
import { Link } from 'react-router-dom';
import { BarChart3, BellRing, History, MessageCircle, FileText, IndianRupee, Receipt, RefreshCcw, Boxes, Building2, CalendarDays, ClipboardList, CreditCard, FileCheck2, FileSignature, FileSpreadsheet, Headset, LayoutDashboard, ShieldCheck, Tags, Users, UsersRound, Wrench } from 'lucide-react';
import { toast } from 'sonner';
import { useCompanyAuth } from '@/context/AuthContext';
import { companyAuth } from '@/services/auth';
import { toApiError } from '@/services/api';
import { NotificationBell } from '@/components/layout/NotificationBell';
import { AppShell, StatusBadge, type NavSection } from './AppShell';

/**
 * Company portal chrome. Navigation grows phase by phase; only modules that
 * exist are listed so there are no dead links.
 */
export function CompanyShell() {
  const { me, can, logout } = useCompanyAuth();
  const [sending, setSending] = useState(false);
  if (!me) return null;

  const isTechnicianOnly = me.home_route === '/technician/dashboard';

  const sections: NavSection[] = [
    {
      items: [
        { label: 'Dashboard', to: '/dashboard', icon: LayoutDashboard, visible: () => !isTechnicianOnly && can('dashboard.view') },
        { label: 'My jobs', to: '/technician/dashboard', icon: Wrench, visible: () => me.roles.includes('technician') },
      ],
    },
    {
      title: 'Service',
      items: [
        { label: 'Visits', to: '/visits', icon: CalendarDays, visible: () => can('service_visits.view') && can('technicians.view') },
        { label: 'Complaints', to: '/complaints', icon: Headset, visible: () => can('complaints.view') },
        { label: 'Service reports', to: '/service-reports', icon: FileCheck2, visible: () => can('service_reports.view') && can('technicians.view') },
      ],
    },
    {
      title: 'Sales & billing',
      items: [
        { label: 'Renewals', to: '/renewals', icon: RefreshCcw, visible: () => can('renewals.view') },
        { label: 'Quotations', to: '/quotations', icon: FileText, visible: () => can('quotations.view') },
        { label: 'Invoices', to: '/invoices', icon: Receipt, visible: () => can('customer_payments.view') },
        { label: 'Payments', to: '/payments', icon: IndianRupee, visible: () => can('customer_payments.view') },
        { label: 'Reports', to: '/reports', icon: BarChart3, visible: () => can('reports.view') },
      ],
    },
    {
      title: 'AMC',
      items: [
        { label: 'Customers', to: '/customers', icon: UsersRound, visible: () => can('customers.view') },
        { label: 'Equipment', to: '/equipment', icon: Wrench, visible: () => can('equipment.view') },
        { label: 'AMC contracts', to: '/amc-contracts', icon: FileSignature, visible: () => can('amc_contracts.view') },
        { label: 'Excel import', to: '/imports', icon: FileSpreadsheet, visible: () => can('imports.view') },
      ],
    },
    {
      title: 'Settings',
      items: [
        { label: 'Company & branches', to: '/settings/company', icon: Building2, visible: () => can('company.view') },
        { label: 'Employees', to: '/settings/employees', icon: Users, visible: () => can('employees.view') },
        { label: 'Equipment types', to: '/settings/equipment-types', icon: Boxes, visible: () => can('equipment.view') },
        { label: 'AMC types', to: '/settings/amc-types', icon: Tags, visible: () => can('amc_contracts.view') },
        { label: 'Notifications', to: '/settings/notifications', icon: BellRing, visible: () => can('notifications.manage') },
        { label: 'WhatsApp', to: '/settings/whatsapp', icon: MessageCircle, visible: () => can('notifications.manage') },
        { label: 'Activity log', to: '/settings/activity', icon: History, visible: () => can('audit_logs.view') },
        { label: 'Checklists', to: '/settings/checklists', icon: ClipboardList, visible: () => can('checklists.view') && can('technicians.view') },
        { label: 'Subscription & billing', to: '/subscription', icon: CreditCard, visible: () => can('subscription.view') },
        { label: 'Roles & permissions', to: '/settings/roles', icon: ShieldCheck, visible: () => can('roles.view') },
      ],
    },
  ];

  const sub = me.subscription;
  const subBanner = sub && (sub.read_only || sub.is_trial || sub.status === 'expiring_soon') ? (
    <div className={`flex flex-wrap items-center justify-center gap-x-3 gap-y-1 px-4 py-2 text-sm ${sub.read_only ? 'bg-danger-soft text-danger' : 'bg-secondary-soft text-secondary'}`}>
      <span>
        {sub.read_only
          ? 'Your subscription has ended — the account is read-only. Your data is safe.'
          : sub.is_trial
            ? `Free trial: ${sub.days_left} day${sub.days_left === 1 ? '' : 's'} left.`
            : `Your ${sub.plan?.name ?? ''} plan ends in ${sub.days_left} day${sub.days_left === 1 ? '' : 's'}.`}
      </span>
      {can('subscription.view') && (
        <Link to="/subscription" className="rounded-md bg-surface px-2.5 py-0.5 font-semibold shadow-sm hover:underline">
          {sub.read_only ? 'Renew now' : sub.is_trial ? 'Upgrade' : 'Renew'}
        </Link>
      )}
    </div>
  ) : null;

  const verifyBanner = !me.user.email_verified ? (
    <div className="flex flex-wrap items-center justify-center gap-2 bg-warning-soft px-4 py-2 text-sm text-warning">
      <span>Please verify your email address ({me.user.email}).</span>
      <button
        type="button"
        disabled={sending}
        className="font-semibold underline underline-offset-2 disabled:opacity-60"
        onClick={async () => {
          setSending(true);
          try {
            await companyAuth.resendVerification();
            toast.success('Verification email sent.');
          } catch (e) {
            toast.error(toApiError(e).message);
          } finally {
            setSending(false);
          }
        }}
      >
        {sending ? 'Sending…' : 'Resend link'}
      </button>
    </div>
  ) : null;

  return (
    <AppShell
      sections={sections}
      user={me.user}
      contextLabel={me.company.name}
      contextBadge={me.company.status !== 'active' ? <StatusBadge status={me.company.status} /> : undefined}
      banner={<>{subBanner}{verifyBanner}</>}
      sessionsPath="/settings/sessions"
      onLogout={logout}
      loginPath="/login"
      headerExtra={<NotificationBell />}
    />
  );
}

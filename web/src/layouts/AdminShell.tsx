import { Building2, CreditCard, DatabaseBackup, LayoutDashboard, Tags } from 'lucide-react';
import { Badge } from '@/components/ui';
import { useAdminAuth } from '@/context/AuthContext';
import { AppShell, type NavSection } from './AppShell';

export function AdminShell() {
  const { me, logout } = useAdminAuth();
  if (!me) return null;

  const sections: NavSection[] = [
    { items: [{ label: 'Dashboard', to: '/admin/dashboard', icon: LayoutDashboard }] },
    {
      title: 'SaaS',
      items: [
        { label: 'Companies', to: '/admin/companies', icon: Building2 },
        { label: 'Plans & trial', to: '/admin/plans', icon: Tags },
        { label: 'Payments', to: '/admin/payments', icon: CreditCard },
      ],
    },
    { title: 'System', items: [{ label: 'Backups', to: '/admin/backups', icon: DatabaseBackup }] },
  ];

  return (
    <AppShell
      sections={sections}
      user={me.admin}
      contextLabel="Platform administration"
      contextBadge={<Badge tone="teal">Super Admin</Badge>}
      onLogout={logout}
      loginPath="/admin/login"
    />
  );
}

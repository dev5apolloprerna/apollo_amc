import type { ReactNode } from 'react';
import { Navigate, Outlet, useLocation } from 'react-router-dom';
import { FullPageLoader } from '@/components/ui';
import { useAdminAuth, useCompanyAuth } from '@/context/AuthContext';

/** Company portal: requires a company session; optional permission(s). */
export function RequireCompany({ permission }: { permission?: string | string[] }) {
  const { status, can } = useCompanyAuth();
  const location = useLocation();
  if (status === 'loading') return <FullPageLoader />;
  if (status === 'guest') return <Navigate to="/login" replace state={{ from: location.pathname + location.search }} />;
  const keys = permission ? ([] as string[]).concat(permission) : [];
  if (keys.length && !can(...keys)) return <Navigate to="/unauthorized" replace />;
  return <Outlet />;
}

/** Technician-only area. Managers who also hold the technician role may enter. */
export function RequireTechnician() {
  const { me } = useCompanyAuth();
  if (!me?.roles.includes('technician')) return <Navigate to="/unauthorized" replace />;
  return <Outlet />;
}

export function RequireAdmin() {
  const { status } = useAdminAuth();
  const location = useLocation();
  if (status === 'loading') return <FullPageLoader />;
  if (status === 'guest') return <Navigate to="/admin/login" replace state={{ from: location.pathname }} />;
  return <Outlet />;
}

/** Login pages: bounce already-authenticated users to their home. */
export function CompanyGuestOnly({ children }: { children: ReactNode }) {
  const { status, me } = useCompanyAuth();
  if (status === 'loading') return <FullPageLoader />;
  if (status === 'authenticated' && me) return <Navigate to={me.home_route} replace />;
  return <>{children}</>;
}

export function AdminGuestOnly({ children }: { children: ReactNode }) {
  const { status } = useAdminAuth();
  if (status === 'loading') return <FullPageLoader />;
  if (status === 'authenticated') return <Navigate to="/admin/dashboard" replace />;
  return <>{children}</>;
}

/** Render children only if the user has the permission(s). UI only. */
export function Can({ permission, children, fallback = null }: { permission: string | string[]; children: ReactNode; fallback?: ReactNode }) {
  const { can } = useCompanyAuth();
  return <>{can(...([] as string[]).concat(permission)) ? children : fallback}</>;
}

import { lazy, Suspense } from 'react';
import { Navigate, Outlet, Route, Routes } from 'react-router-dom';
import { FullPageLoader } from '@/components/ui';
import {
  AdminGuestOnly,
  CompanyGuestOnly,
  RequireAdmin,
  RequireCompany,
  RequireTechnician,
} from '@/components/routing/guards';
import { AdminAuthProvider, CompanyAuthProvider, useCompanyAuth } from '@/context/AuthContext';
import { AdminShell } from '@/layouts/AdminShell';
import { CompanyShell } from '@/layouts/CompanyShell';
import { NotFoundPage, UnauthorizedPage } from '@/pages/errors/ErrorPages';

const CompanyLoginPage = lazy(() => import('@/pages/auth/CompanyLoginPage'));
const AdminLoginPage = lazy(() => import('@/pages/auth/AdminLoginPage'));
const ForgotPasswordPage = lazy(() => import('@/pages/auth/ForgotPasswordPage'));
const ResetPasswordPage = lazy(() => import('@/pages/auth/ResetPasswordPage'));
const VerifyEmailPage = lazy(() => import('@/pages/auth/VerifyEmailPage'));
const DashboardPage = lazy(() => import('@/pages/dashboard/DashboardPage'));
const TechnicianDashboardPage = lazy(() => import('@/pages/technician/TechnicianDashboardPage'));
const AdminDashboardPage = lazy(() => import('@/pages/admin/AdminDashboardPage'));
const RolesPage = lazy(() => import('@/pages/settings/RolesPage'));
const RoleEditorPage = lazy(() => import('@/pages/settings/RoleEditorPage'));
const SessionsPage = lazy(() => import('@/pages/settings/SessionsPage'));
const RegisterPage = lazy(() => import('@/pages/auth/RegisterPage'));
const PlansPage = lazy(() => import('@/pages/public/PlansPage'));
const SubscriptionPage = lazy(() => import('@/pages/subscription/SubscriptionPage'));
const AdminCompaniesPage = lazy(() => import('@/pages/admin/AdminCompaniesPage'));
const AdminCompanyDetailPage = lazy(() => import('@/pages/admin/AdminCompanyDetailPage'));
const AdminPlansPage = lazy(() => import('@/pages/admin/AdminPlansPage'));
const AdminPaymentsPage = lazy(() => import('@/pages/admin/AdminPaymentsPage'));
const AdminBackupsPage = lazy(() => import('@/pages/admin/AdminBackupsPage'));
const WhatsAppSettingsPage = lazy(() => import('@/pages/settings/WhatsAppSettingsPage'));
const ActivityLogPage = lazy(() => import('@/pages/settings/ActivityLogPage'));
const CompanySettingsPage = lazy(() => import('@/pages/company/CompanySettingsPage'));
const EmployeesPage = lazy(() => import('@/pages/company/EmployeesPage'));
const CustomersPage = lazy(() => import('@/pages/customers/CustomersPage'));
const CustomerFormPage = lazy(() => import('@/pages/customers/CustomerFormPage'));
const CustomerDetailPage = lazy(() => import('@/pages/customers/CustomerDetailPage'));
const EquipmentTypesPage = lazy(() => import('@/pages/equipment/EquipmentTypesPage'));
const EquipmentPage = lazy(() => import('@/pages/equipment/EquipmentPage'));
const EquipmentFormPage = lazy(() => import('@/pages/equipment/EquipmentFormPage'));
const EquipmentDetailPage = lazy(() => import('@/pages/equipment/EquipmentDetailPage'));
const AmcTypesPage = lazy(() => import('@/pages/amc/AmcTypesPage'));
const AmcContractsPage = lazy(() => import('@/pages/amc/AmcContractsPage'));
const AmcContractFormPage = lazy(() => import('@/pages/amc/AmcContractFormPage'));
const AmcContractDetailPage = lazy(() => import('@/pages/amc/AmcContractDetailPage'));
const ImportsPage = lazy(() => import('@/pages/imports/ImportsPage'));
const VisitsPage = lazy(() => import('@/pages/visits/VisitsPage'));
const VisitDetailPage = lazy(() => import('@/pages/visits/VisitDetailPage'));
const ComplaintsPage = lazy(() => import('@/pages/complaints/ComplaintsPage'));
const ComplaintFormPage = lazy(() => import('@/pages/complaints/ComplaintFormPage'));
const ComplaintDetailPage = lazy(() => import('@/pages/complaints/ComplaintDetailPage'));
const ServiceReportsPage = lazy(() => import('@/pages/reports/ServiceReportsPage'));
const ServiceReportDetailPage = lazy(() => import('@/pages/reports/ServiceReportDetailPage'));
const ChecklistsPage = lazy(() => import('@/pages/settings/ChecklistsPage'));
const JobPage = lazy(() => import('@/pages/technician/JobPage'));
const QrEquipmentPage = lazy(() => import('@/pages/public/QrEquipmentPage'));
const QuotePublicPage = lazy(() => import('@/pages/public/QuotePublicPage'));
const QuotationsPage = lazy(() => import('@/pages/quotations/QuotationsPage'));
const QuotationFormPage = lazy(() => import('@/pages/quotations/QuotationFormPage'));
const QuotationDetailPage = lazy(() => import('@/pages/quotations/QuotationDetailPage'));
const InvoicesPage = lazy(() => import('@/pages/invoices/InvoicesPage'));
const InvoiceFormPage = lazy(() => import('@/pages/invoices/InvoiceFormPage'));
const InvoiceDetailPage = lazy(() => import('@/pages/invoices/InvoiceDetailPage'));
const PaymentsPage = lazy(() => import('@/pages/payments/PaymentsPage'));
const RenewalsPage = lazy(() => import('@/pages/renewals/RenewalsPage'));
const RenewalDetailPage = lazy(() => import('@/pages/renewals/RenewalDetailPage'));
const ReportsPage = lazy(() => import('@/pages/reports/ReportsPage'));
const NotificationSettingsPage = lazy(() => import('@/pages/settings/NotificationSettingsPage'));

function CompanyRealm() {
  return (
    <CompanyAuthProvider>
      <Outlet />
    </CompanyAuthProvider>
  );
}

function AdminRealm() {
  return (
    <AdminAuthProvider>
      <Outlet />
    </AdminAuthProvider>
  );
}

function HomeRedirect() {
  const { status, me } = useCompanyAuth();
  if (status === 'loading') return <FullPageLoader />;
  return <Navigate to={me ? me.home_route : '/login'} replace />;
}

export default function App() {
  return (
    <Suspense fallback={<FullPageLoader />}>
      <Routes>
        {/* ---------- Super Admin portal (separate session & token audience) ---------- */}
        <Route path="/admin" element={<AdminRealm />}>
          <Route index element={<Navigate to="/admin/dashboard" replace />} />
          <Route path="login" element={<AdminGuestOnly><AdminLoginPage /></AdminGuestOnly>} />
          <Route element={<RequireAdmin />}>
            <Route element={<AdminShell />}>
              <Route path="dashboard" element={<AdminDashboardPage />} />
              <Route path="companies" element={<AdminCompaniesPage />} />
              <Route path="companies/:publicId" element={<AdminCompanyDetailPage />} />
              <Route path="plans" element={<AdminPlansPage />} />
              <Route path="payments" element={<AdminPaymentsPage />} />
              <Route path="backups" element={<AdminBackupsPage />} />
            </Route>
          </Route>
          <Route path="*" element={<NotFoundPage />} />
        </Route>

        {/* ---------- Company portal: admins, employees and technicians ---------- */}
        <Route element={<CompanyRealm />}>
          <Route index element={<HomeRedirect />} />
          <Route path="login" element={<CompanyGuestOnly><CompanyLoginPage /></CompanyGuestOnly>} />
          <Route path="register" element={<CompanyGuestOnly><RegisterPage /></CompanyGuestOnly>} />
          <Route path="subscription-plans" element={<PlansPage />} />
          <Route path="q/:publicId" element={<QrEquipmentPage />} />
          <Route path="quote/:publicId" element={<QuotePublicPage />} />
          <Route path="forgot-password" element={<CompanyGuestOnly><ForgotPasswordPage /></CompanyGuestOnly>} />
          <Route path="reset-password" element={<ResetPasswordPage />} />
          <Route path="verify-email" element={<VerifyEmailPage />} />

          <Route element={<RequireCompany />}>
            <Route element={<CompanyShell />}>
              <Route element={<RequireCompany permission="dashboard.view" />}>
                <Route path="dashboard" element={<DashboardPage />} />
              </Route>
              <Route element={<RequireTechnician />}>
                <Route path="technician/dashboard" element={<TechnicianDashboardPage />} />
              </Route>
              <Route element={<RequireCompany permission="roles.view" />}>
                <Route path="settings/roles" element={<RolesPage />} />
                <Route path="settings/roles/new" element={<RoleEditorPage />} />
                <Route path="settings/roles/:id" element={<RoleEditorPage />} />
              </Route>
              <Route element={<RequireCompany permission="customers.view" />}>
                <Route path="customers" element={<CustomersPage />} />
                <Route path="customers/:id" element={<CustomerDetailPage />} />
              </Route>
              <Route element={<RequireCompany permission="customers.create" />}>
                <Route path="customers/new" element={<CustomerFormPage />} />
              </Route>
              <Route element={<RequireCompany permission="customers.edit" />}>
                <Route path="customers/:id/edit" element={<CustomerFormPage />} />
              </Route>
              <Route element={<RequireCompany permission="equipment.view" />}>
                <Route path="equipment" element={<EquipmentPage />} />
                <Route path="equipment/:id" element={<EquipmentDetailPage />} />
                <Route path="settings/equipment-types" element={<EquipmentTypesPage />} />
              </Route>
              <Route element={<RequireCompany permission="equipment.create" />}>
                <Route path="equipment/new" element={<EquipmentFormPage />} />
              </Route>
              <Route element={<RequireCompany permission="equipment.edit" />}>
                <Route path="equipment/:id/edit" element={<EquipmentFormPage />} />
              </Route>
              <Route element={<RequireCompany permission="amc_contracts.view" />}>
                <Route path="amc-contracts" element={<AmcContractsPage />} />
                <Route path="amc-contracts/:id" element={<AmcContractDetailPage />} />
                <Route path="settings/amc-types" element={<AmcTypesPage />} />
              </Route>
              <Route element={<RequireCompany permission="amc_contracts.create" />}>
                <Route path="amc-contracts/new" element={<AmcContractFormPage />} />
              </Route>
              <Route element={<RequireCompany permission="amc_contracts.edit" />}>
                <Route path="amc-contracts/:id/edit" element={<AmcContractFormPage />} />
              </Route>
              <Route element={<RequireCompany permission="service_visits.view" />}>
                <Route path="visits" element={<VisitsPage />} />
                <Route path="visits/:id" element={<VisitDetailPage />} />
              </Route>
              <Route element={<RequireCompany permission="service_visits.edit" />}>
                <Route path="technician/jobs/:id" element={<JobPage />} />
              </Route>
              <Route element={<RequireCompany permission="complaints.view" />}>
                <Route path="complaints" element={<ComplaintsPage />} />
                <Route path="complaints/:id" element={<ComplaintDetailPage />} />
              </Route>
              <Route element={<RequireCompany permission="complaints.create" />}>
                <Route path="complaints/new" element={<ComplaintFormPage />} />
              </Route>
              <Route element={<RequireCompany permission="service_reports.view" />}>
                <Route path="service-reports" element={<ServiceReportsPage />} />
                <Route path="service-reports/:id" element={<ServiceReportDetailPage />} />
              </Route>
              <Route element={<RequireCompany permission="checklists.view" />}>
                <Route path="settings/checklists" element={<ChecklistsPage />} />
              </Route>
              <Route element={<RequireCompany permission="renewals.view" />}>
                <Route path="renewals" element={<RenewalsPage />} />
                <Route path="renewals/:id" element={<RenewalDetailPage />} />
              </Route>
              <Route element={<RequireCompany permission="quotations.view" />}>
                <Route path="quotations" element={<QuotationsPage />} />
                <Route path="quotations/:id" element={<QuotationDetailPage />} />
              </Route>
              <Route element={<RequireCompany permission="quotations.create" />}>
                <Route path="quotations/new" element={<QuotationFormPage />} />
              </Route>
              <Route element={<RequireCompany permission="quotations.edit" />}>
                <Route path="quotations/:id/edit" element={<QuotationFormPage />} />
              </Route>
              <Route element={<RequireCompany permission="customer_payments.view" />}>
                <Route path="invoices" element={<InvoicesPage />} />
                <Route path="invoices/:id" element={<InvoiceDetailPage />} />
                <Route path="payments" element={<PaymentsPage />} />
              </Route>
              <Route element={<RequireCompany permission="customer_payments.create" />}>
                <Route path="invoices/new" element={<InvoiceFormPage />} />
              </Route>
              <Route element={<RequireCompany permission="reports.view" />}>
                <Route path="reports" element={<ReportsPage />} />
              </Route>
              <Route element={<RequireCompany permission="notifications.manage" />}>
                <Route path="settings/notifications" element={<NotificationSettingsPage />} />
                <Route path="settings/whatsapp" element={<WhatsAppSettingsPage />} />
              </Route>
              <Route element={<RequireCompany permission="audit_logs.view" />}>
                <Route path="settings/activity" element={<ActivityLogPage />} />
              </Route>
              <Route element={<RequireCompany permission="imports.view" />}>
                <Route path="imports" element={<ImportsPage />} />
              </Route>
              <Route element={<RequireCompany permission="employees.view" />}>
                <Route path="settings/employees" element={<EmployeesPage />} />
              </Route>
              <Route element={<RequireCompany permission="company.view" />}>
                <Route path="settings/company" element={<CompanySettingsPage />} />
              </Route>
              <Route path="settings/sessions" element={<SessionsPage />} />
              <Route element={<RequireCompany permission="subscription.view" />}>
                <Route path="subscription" element={<SubscriptionPage />} />
              </Route>
            </Route>
          </Route>

          <Route path="unauthorized" element={<UnauthorizedPage />} />
          <Route path="*" element={<NotFoundPage />} />
        </Route>
      </Routes>
    </Suspense>
  );
}

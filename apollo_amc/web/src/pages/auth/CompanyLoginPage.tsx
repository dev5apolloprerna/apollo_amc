import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { Building2, ChevronRight, Lock, Mail } from 'lucide-react';
import { Alert, Button, TextField } from '@/components/ui';
import { useCompanyAuth } from '@/context/AuthContext';
import { AuthLayout } from '@/layouts/AuthLayout';
import { companyApi, toApiError, unwrap } from '@/services/api';
import type { CompanyChoice, CompanyMe } from '@/types/auth';

const schema = z.object({
  email: z.string().trim().min(1, 'Email is required.').email('Enter a valid email address.'),
  password: z.string().min(1, 'Password is required.'),
});
type Values = z.infer<typeof schema>;

/** Single sign-in page for Company Admins, office staff, managers and technicians. */
export default function CompanyLoginPage() {
  const { login } = useCompanyAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const from = (location.state as { from?: string } | null)?.from;

  const [error, setError] = useState<string | null>(null);
  const [choices, setChoices] = useState<CompanyChoice[] | null>(null);
  const [picking, setPicking] = useState<string | null>(null);
  const [needsVerify, setNeedsVerify] = useState(false);
  const [resent, setResent] = useState<{ devUrl: string | null } | null>(null);

  const form = useForm<Values>({ resolver: zodResolver(schema), defaultValues: { email: '', password: '' } });

  const finish = (me: CompanyMe) => {
    const target = from && from !== '/login' && !(me.home_route === '/technician/dashboard' && from === '/dashboard') ? from : me.home_route;
    navigate(target, { replace: true });
  };

  const submit = async (values: Values, companyPublicId?: string) => {
    setError(null);
    try {
      const res = await login({ ...values, company_public_id: companyPublicId });
      if ('requires_company_selection' in res) setChoices(res.companies);
      else finish(res);
    } catch (e) {
      const err = toApiError(e);
      setNeedsVerify(Boolean(err.errors.email_verification));
      setResent(null);
      setError(err.message);
    }
  };

  const resend = async () => {
    try {
      const r = await unwrap<{ dev_verification_url: string | null }>(
        companyApi.post('/auth/resend-verification-email', { email: form.getValues('email') }),
      );
      setResent({ devUrl: r.dev_verification_url });
    } catch (e) {
      setError(toApiError(e).message);
    }
  };

  if (choices) {
    return (
      <AuthLayout title="Choose a company" subtitle="Your account has access to more than one company.">
        <ul className="space-y-3">
          {choices.map((c) => (
            <li key={c.public_id}>
              <button
                type="button"
                disabled={picking !== null || c.status === 'suspended'}
                onClick={async () => {
                  setPicking(c.public_id);
                  await submit(form.getValues(), c.public_id);
                  setPicking(null);
                }}
                className="card flex w-full items-center gap-3 px-4 py-3.5 text-left transition hover:border-secondary disabled:opacity-60"
              >
                <span className="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-soft text-primary"><Building2 className="h-5 w-5" /></span>
                <span className="flex-1">
                  <span className="block font-semibold">{c.name}</span>
                  {c.status === 'suspended' && <span className="text-xs text-danger">Suspended</span>}
                </span>
                <ChevronRight className="h-4 w-4 text-ink-subtle" />
              </button>
            </li>
          ))}
        </ul>
        {error && <div className="mt-4"><Alert tone="danger">{error}</Alert></div>}
        <button type="button" className="mt-6 text-sm font-medium text-secondary hover:underline" onClick={() => setChoices(null)}>
          ← Use a different account
        </button>
      </AuthLayout>
    );
  }

  return (
    <AuthLayout title="Welcome back" subtitle="Sign in to your Apollo AMC workspace.">
      <form noValidate onSubmit={form.handleSubmit((v) => submit(v))} className="space-y-5">
        {error && (
          <Alert tone={needsVerify ? 'warning' : 'danger'}>
            {error}
            {needsVerify && !resent && (
              <button type="button" onClick={resend} className="ml-1 font-semibold text-secondary underline">Resend verification email</button>
            )}
            {resent && <span className="block pt-1 text-success">Verification email sent.</span>}
            {resent?.devUrl && <a className="block pt-1 font-semibold underline" href={resent.devUrl}>Local development: verify now</a>}
          </Alert>
        )}
        <TextField
          label="Email address"
          type="email"
          autoComplete="username"
          required
          leading={<Mail className="h-4 w-4" />}
          error={form.formState.errors.email?.message}
          {...form.register('email')}
        />
        <div>
          <TextField
            label="Password"
            type="password"
            autoComplete="current-password"
            required
            leading={<Lock className="h-4 w-4" />}
            error={form.formState.errors.password?.message}
            {...form.register('password')}
          />
          <div className="mt-2 text-right">
            <Link to="/forgot-password" className="text-sm font-medium text-secondary hover:underline">Forgot password?</Link>
          </div>
        </div>
        <Button type="submit" size="lg" block loading={form.formState.isSubmitting}>Sign in</Button>
      </form>
      <p className="mt-8 text-center text-sm text-ink-muted">
        New to Apollo AMC? <Link to="/register" className="font-semibold text-secondary hover:underline">Start your 7-day free trial</Link>
        {' · '}<Link to="/subscription-plans" className="font-semibold text-secondary hover:underline">Plans</Link>
      </p>
    </AuthLayout>
  );
}

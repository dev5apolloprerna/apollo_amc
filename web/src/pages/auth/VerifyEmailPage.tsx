import { useEffect, useRef, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { Alert, FullPageLoader } from '@/components/ui';
import { AuthLayout } from '@/layouts/AuthLayout';
import { toApiError } from '@/services/api';
import { companyAuth } from '@/services/auth';

export default function VerifyEmailPage() {
  const [params] = useSearchParams();
  const token = params.get('token') ?? '';
  const [state, setState] = useState<{ status: 'pending' | 'ok' | 'error'; message?: string }>({ status: 'pending' });
  const ran = useRef(false);

  useEffect(() => {
    if (ran.current) return; // StrictMode double-invoke guard: tokens are single-use
    ran.current = true;
    if (!token) {
      setState({ status: 'error', message: 'This verification link is incomplete.' });
      return;
    }
    companyAuth
      .verifyEmail(token)
      .then(() => setState({ status: 'ok' }))
      .catch((e) => setState({ status: 'error', message: toApiError(e).message }));
  }, [token]);

  if (state.status === 'pending') return <FullPageLoader label="Verifying your email…" />;

  return (
    <AuthLayout title={state.status === 'ok' ? 'Email verified' : 'Verification failed'}>
      {state.status === 'ok' ? (
        <Alert tone="success" title="Your account is active">Your email is confirmed and your 7-day free trial has started. Sign in to set up your workspace.</Alert>
      ) : (
        <Alert tone="danger">{state.message}</Alert>
      )}
      <p className="mt-6 text-sm"><Link to="/login" className="font-semibold text-secondary hover:underline">Continue to sign in →</Link></p>
    </AuthLayout>
  );
}

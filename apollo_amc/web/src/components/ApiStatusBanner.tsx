import { useEffect, useState } from 'react';
import axios from 'axios';
import { Alert } from '@/components/ui';
import { env } from '@/config/env';

interface Check {
  name: string;
  status: 'ok' | 'warn' | 'fail';
  detail?: string;
}

type State =
  | { kind: 'checking' | 'ok' }
  | { kind: 'unreachable' }
  | { kind: 'degraded'; message: string; checks: Check[] };

/**
 * Shown on the sign-in pages: tells the user immediately when the API is not
 * running or not configured, instead of a vague login failure.
 */
export function ApiStatusBanner() {
  const [state, setState] = useState<State>({ kind: 'checking' });

  useEffect(() => {
    let cancelled = false;
    axios
      .get(`${env.apiBaseUrl}/health`, { headers: { Accept: 'application/json' }, timeout: 8000 })
      .then(() => !cancelled && setState({ kind: 'ok' }))
      .catch((err) => {
        if (cancelled) return;
        const body = (axios.isAxiosError(err) ? err.response?.data : undefined) as
          | { message?: string; data?: { checks?: Check[] } }
          | undefined;
        if (body && typeof body === 'object' && body.data?.checks) {
          setState({
            kind: 'degraded',
            message: body.message ?? 'The API is not fully configured.',
            checks: body.data.checks.filter((c) => c.status === 'fail'),
          });
        } else {
          setState({ kind: 'unreachable' });
        }
      });
    return () => {
      cancelled = true;
    };
  }, []);

  if (state.kind === 'unreachable') {
    return (
      <div className="mb-6">
        <Alert tone="danger" title="The API server is not reachable">
          Start it in the backend folder with <code className="font-mono">php artisan serve</code>, then reload this page.
        </Alert>
      </div>
    );
  }
  if (state.kind === 'degraded') {
    return (
      <div className="mb-6">
        <Alert tone="warning" title="The API needs setup">
          <p>{state.message}</p>
          <ul className="mt-1 list-disc pl-5">
            {state.checks.map((c) => (
              <li key={c.name}>
                <b>{c.name}</b>
                {c.detail ? `: ${c.detail}` : ''}
              </li>
            ))}
          </ul>
        </Alert>
      </div>
    );
  }
  return null;
}

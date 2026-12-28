import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Laptop, Smartphone } from 'lucide-react';
import { toast } from 'sonner';
import { Badge, Button, Card, CardHeader, Skeleton } from '@/components/ui';
import { useCompanyAuth } from '@/context/AuthContext';
import { companyAuth } from '@/services/auth';
import { toApiError } from '@/services/api';

function describeAgent(ua: string) {
  const browser = /Edg\//.test(ua) ? 'Edge' : /Chrome\//.test(ua) ? 'Chrome' : /Firefox\//.test(ua) ? 'Firefox' : /Safari\//.test(ua) ? 'Safari' : 'Browser';
  const os = /Android/.test(ua) ? 'Android' : /iPhone|iPad/.test(ua) ? 'iOS' : /Windows/.test(ua) ? 'Windows' : /Mac OS/.test(ua) ? 'macOS' : /Linux/.test(ua) ? 'Linux' : '';
  return [browser, os].filter(Boolean).join(' on ');
}

export default function SessionsPage() {
  const qc = useQueryClient();
  const { me } = useCompanyAuth();
  const sessions = useQuery({ queryKey: ['sessions'], queryFn: companyAuth.sessions });
  const revoke = useMutation({
    mutationFn: companyAuth.revokeSession,
    onSuccess: () => {
      toast.success('Device signed out.');
      qc.invalidateQueries({ queryKey: ['sessions'] });
    },
    onError: (e) => toast.error(toApiError(e).message),
  });

  const fmt = (iso: string) =>
    new Intl.DateTimeFormat('en-IN', { dateStyle: 'medium', timeStyle: 'short', timeZone: me?.company.timezone ?? 'Asia/Kolkata' }).format(new Date(iso));

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Signed-in devices</h1>
        <p className="mt-1 text-sm text-ink-muted">Sign out any device you don't recognise. Changing your password signs out all devices.</p>
      </div>
      <Card>
        <CardHeader title="Active sessions" />
        <ul className="divide-y divide-border">
          {sessions.isLoading && Array.from({ length: 2 }).map((_, i) => <li key={i} className="px-5 py-4"><Skeleton className="h-10 w-full" /></li>)}
          {sessions.data?.map((s) => {
            const Icon = s.client_type === 'mobile' ? Smartphone : Laptop;
            return (
              <li key={s.session_id} className="flex flex-wrap items-center gap-4 px-5 py-4">
                <span className="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-soft text-primary"><Icon className="h-5 w-5" /></span>
                <div className="min-w-0 flex-1">
                  <p className="font-semibold">
                    {s.device_name || describeAgent(s.user_agent)} {s.current && <Badge tone="success" className="ml-2">This device</Badge>}
                  </p>
                  <p className="text-xs text-ink-muted">IP {s.ip} · last active {fmt(s.last_used_at)} · signed in {fmt(s.signed_in_at)}</p>
                </div>
                {!s.current && (
                  <Button variant="outline" size="sm" loading={revoke.isPending && revoke.variables === s.session_id} onClick={() => revoke.mutate(s.session_id)}>
                    Sign out
                  </Button>
                )}
              </li>
            );
          })}
        </ul>
      </Card>
    </div>
  );
}

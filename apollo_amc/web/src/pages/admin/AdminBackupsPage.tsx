import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { DatabaseBackup, Download } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Button, Card, CardHeader } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { adminApi, toApiError, unwrap } from '@/services/api';
import { downloadFile } from '@/utils/download';

interface Backup { name: string; size: number; created_at: string }

/** Super Admin: run and download full backups (database + uploaded files). */
export default function AdminBackupsPage() {
  const qc = useQueryClient();
  const [busy, setBusy] = useState<string | null>(null);
  const q = useQuery({ queryKey: ['admin-backups'], queryFn: () => unwrap<{ backups: Backup[]; keep_days: number; disk: string }>(adminApi.get('/admin/backups')) });
  const run = useMutation({
    mutationFn: async () => (await adminApi.post('/admin/backups', {}, { timeout: 30 * 60 * 1000 })).data,
    onSuccess: () => { toast.success('Backup created.'); void qc.invalidateQueries({ queryKey: ['admin-backups'] }); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  const newest = q.data?.backups[0];
  const stale = !newest || Date.now() - new Date(newest.created_at).getTime() > 36 * 3600 * 1000;
  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Backups</h1>
          <p className="mt-1 text-sm text-ink-muted">Database and uploaded files (logos, service photos, signatures). Runs every night at 02:30; kept {q.data?.keep_days ?? 14} days on the “{q.data?.disk ?? 'local'}” disk.</p>
        </div>
        <Button loading={run.isPending} onClick={() => run.mutate()}><DatabaseBackup className="h-4 w-4" /> Back up now</Button>
      </div>
      {q.data && stale && <Alert tone="warning">No backup in the last 36 hours. Check that the scheduler is running (php artisan schedule:work locally, cron on the server).</Alert>}
      {q.data?.disk === 'local' && <Alert tone="info">Backups are stored on the same server. Download them regularly or configure an off-site disk (BACKUP_DISK=s3) — see docs/deployment/backup-restore.md.</Alert>}
      <Card>
        <CardHeader title="Available backups" />
        <DataTable rows={q.data?.backups} loading={q.isLoading} rowKey={(b) => b.name} emptyIcon={DatabaseBackup} emptyTitle="No backups yet"
          columns={[
            { key: 'n', header: 'Backup', render: (b) => <span className="font-mono text-sm">{b.name}</span> },
            { key: 'd', header: 'Created', render: (b) => new Date(b.created_at).toLocaleString('en-IN') },
            { key: 's', header: 'Size', align: 'right', render: (b) => `${(b.size / 1048576).toFixed(2)} MB` },
            { key: 'x', header: '', align: 'right', render: (b) => <Button size="sm" variant="outline" loading={busy === b.name} onClick={async () => { setBusy(b.name); await downloadFile(adminApi, `/admin/backups/${b.name}`, b.name); setBusy(null); }}><Download className="h-4 w-4" /> Download</Button> },
          ]} />
      </Card>
    </div>
  );
}

import { useRef, useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useSearchParams } from 'react-router-dom';
import { CheckCircle2, Download, FileSpreadsheet, History, RotateCcw, Upload } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, Badge, Button, Card, CardHeader, Modal, SelectField } from '@/components/ui';
import { DataTable } from '@/components/data/DataTable';
import { Pagination } from '@/components/data/Pagination';
import { StatusBadge } from '@/components/data/StatusBadge';
import { useCanWrite } from '@/hooks/useWritable';
import { companyApi, toApiError } from '@/services/api';
import { fetchList, fetchOne, send } from '@/services/resources';
import type { ApiSuccess } from '@/types/api';
import { downloadFile } from '@/utils/download';
import { date } from '@/utils/format';
import { cn } from '@/utils/cn';

interface ImportType { type: string; label: string; columns: { key: string; label: string; required: boolean; note: string }[] }
interface PreviewRow { row: number; action: 'create' | 'update' | 'skip' | 'error'; result: 'done' | 'failed' | null; errors: string[]; values: Record<string, string | number | null> }
interface ImportJob {
  id: number; type: string; type_label: string; original_filename: string; status: string; duplicate_strategy: 'skip' | 'update';
  total_rows: number; valid_rows: number; invalid_rows: number; imported_rows: number;
  summary: { counts?: Record<string, number>; created?: number; updated?: number; failed?: number; message?: string } | null;
  user: string | null; created_at: string; finished_at: string | null; rows?: PreviewRow[];
}

const ACTION_TONE = { create: 'success', update: 'teal', skip: 'neutral', error: 'danger' } as const;
const ACTION_LABEL = { create: 'New', update: 'Update', skip: 'Skip (duplicate)', error: 'Problem' };

export default function ImportsPage() {
  const [sp] = useSearchParams();
  const qc = useQueryClient();
  const canImport = useCanWrite('imports.create');
  const [type, setType] = useState(sp.get('type') ?? 'customers');
  const [strategy, setStrategy] = useState<'skip' | 'update'>('skip');
  const [file, setFile] = useState<File | null>(null);
  const [job, setJob] = useState<ImportJob | null>(null);
  const [errors, setErrors] = useState<string | null>(null);
  const [historyPage, setHistoryPage] = useState(1);
  const [viewing, setViewing] = useState<number | null>(null);
  const fileRef = useRef<HTMLInputElement>(null);

  const types = useQuery({ queryKey: ['import-types'], queryFn: () => fetchOne<ImportType[]>('/imports/types') });
  const history = useQuery({ queryKey: ['imports', historyPage], queryFn: () => fetchList<ImportJob>('/imports', { page: historyPage }), placeholderData: keepPreviousData });
  const detail = useQuery({ queryKey: ['import', viewing], queryFn: () => fetchOne<ImportJob>(`/imports/${viewing}`), enabled: viewing !== null });
  const def = types.data?.find((t) => t.type === type);

  const upload = useMutation({
    mutationFn: async () => {
      const fd = new FormData();
      fd.append('type', type);
      fd.append('duplicate_strategy', strategy);
      fd.append('file', file as Blob);
      return (await companyApi.post<ApiSuccess<ImportJob>>('/imports', fd, { headers: { 'Content-Type': 'multipart/form-data' } })).data;
    },
    onSuccess: (r) => { setErrors(null); setJob(r.data); void qc.invalidateQueries({ queryKey: ['imports'] }); },
    onError: (e) => { const a = toApiError(e); setErrors(Object.values(a.errors).flat()[0] ?? a.message); toast.error(a.message); },
  });
  const confirm = useMutation({
    mutationFn: () => send<ImportJob>('post', `/imports/${job?.id}/confirm`),
    onSuccess: (r) => { toast.success(r.message); setJob(r.data); void qc.invalidateQueries({ queryKey: ['imports'] }); void qc.invalidateQueries({ queryKey: [type === 'amc_contracts' ? 'amc-contracts' : type === 'customer_locations' ? 'customers' : type] }); },
    onError: (e) => toast.error(toApiError(e).message),
  });
  const reset = () => { setJob(null); setFile(null); setErrors(null); if (fileRef.current) fileRef.current.value = ''; };

  const step = !job ? 1 : job.status === 'completed' ? 3 : 2;
  const counts = job?.summary?.counts ?? {};

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Excel import</h1>
        <p className="mt-1 text-sm text-ink-muted">Bring existing customers, sites, equipment and contracts in bulk. Nothing is saved until you confirm the preview.</p>
      </div>

      <ol className="flex flex-wrap gap-2 text-sm">
        {['Download template & fill it', 'Upload & check', 'Import'].map((s, i) => (
          <li key={s} className={cn('flex items-center gap-2 rounded-full px-3 py-1.5 font-semibold', step === i + 1 ? 'bg-secondary text-white' : step > i + 1 ? 'bg-success-soft text-success' : 'bg-background text-ink-muted')}>
            <span className="flex h-5 w-5 items-center justify-center rounded-full bg-white/25 text-xs">{i + 1}</span>{s}
          </li>
        ))}
      </ol>

      {!job && (
        <Card>
          <CardHeader title="What are you importing?" description="Import in this order: customers → customer locations → equipment → AMC contracts." />
          <div className="grid gap-6 p-5 lg:grid-cols-[22rem_1fr]">
            <div className="space-y-4">
              <SelectField label="Data type" value={type} onChange={(e) => setType(e.target.value)} options={(types.data ?? []).map((t) => ({ value: t.type, label: t.label }))} />
              <Button variant="outline" block onClick={() => downloadFile(companyApi, `/imports/templates/${type}`, `apollo-${type}-template.xlsx`)}><Download className="h-4 w-4" /> Download {def?.label.toLowerCase()} template</Button>
              <SelectField label="If a record already exists" value={strategy} onChange={(e) => setStrategy(e.target.value as 'skip')} options={[{ value: 'skip', label: 'Skip it (keep what is in Apollo)' }, { value: 'update', label: 'Update it with the Excel values' }]} />
              <div>
                <span className="field-label">Filled template</span>
                <input ref={fileRef} type="file" accept=".xlsx,.xls,.csv" className="hidden" onChange={(e) => setFile(e.target.files?.[0] ?? null)} />
                <button type="button" disabled={!canImport} onClick={() => fileRef.current?.click()}
                  className="flex w-full flex-col items-center gap-2 rounded-card border-2 border-dashed border-border p-6 text-sm text-ink-muted hover:border-secondary hover:text-ink disabled:opacity-50">
                  <FileSpreadsheet className="h-8 w-8" />
                  {file ? <b className="text-ink">{file.name}</b> : 'Choose .xlsx file (max 5,000 rows, 10 MB)'}
                </button>
              </div>
              {errors && <Alert tone="danger">{errors}</Alert>}
              {canImport && <Button block disabled={!file} loading={upload.isPending} onClick={() => upload.mutate()}><Upload className="h-4 w-4" /> Upload & check</Button>}
            </div>
            <div>
              <h3 className="mb-2 text-sm font-bold">Columns in the {def?.label.toLowerCase()} template</h3>
              <div className="overflow-hidden rounded-lg border border-border">
                <table className="min-w-full text-sm">
                  <tbody className="divide-y divide-border">
                    {def?.columns.map((c) => (
                      <tr key={c.key}>
                        <td className="whitespace-nowrap px-3 py-2 font-medium">{c.label}{c.required && <span className="ml-0.5 text-danger">*</span>}</td>
                        <td className="px-3 py-2 text-ink-muted">{c.note}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
              <p className="mt-2 text-xs text-ink-subtle">Keep the header row as it is. Dates as DD/MM/YYYY. Columns marked * are required.</p>
            </div>
          </div>
        </Card>
      )}

      {job && (
        <Card>
          <CardHeader title={`${job.type_label}: ${job.original_filename}`}
            description={step === 3 ? `Finished ${date(job.finished_at)}` : `${job.total_rows} rows checked — nothing has been saved yet.`}
            actions={<Button size="sm" variant="ghost" onClick={reset}><RotateCcw className="h-4 w-4" /> Start over</Button>} />
          <div className="space-y-4 p-5">
            {step === 2 && (
              <div className="grid gap-3 sm:grid-cols-4">
                <Count label="New" value={counts.create ?? 0} tone="text-success" />
                <Count label="Update" value={counts.update ?? 0} tone="text-secondary" />
                <Count label="Skip (duplicates)" value={counts.skip ?? 0} tone="text-ink-muted" />
                <Count label="Problems" value={job.invalid_rows} tone="text-danger" />
              </div>
            )}
            {step === 3 && (
              <Alert tone={job.summary?.failed ? 'warning' : 'success'} title="Import finished">
                {job.summary?.created ?? 0} created, {job.summary?.updated ?? 0} updated{job.summary?.failed ? `, ${job.summary.failed} could not be saved` : ''}.
              </Alert>
            )}
            {job.invalid_rows > 0 && step === 2 && (
              <Alert tone="warning">Rows with problems will be left out. Fix them in Excel and import them again later, or fix the file now and start over.</Alert>
            )}
            <div className="flex flex-wrap gap-2">
              {step === 2 && canImport && (
                <Button disabled={job.valid_rows === 0} loading={confirm.isPending} onClick={() => confirm.mutate()}>
                  <CheckCircle2 className="h-4 w-4" /> Import {job.valid_rows} valid row{job.valid_rows === 1 ? '' : 's'}
                </Button>
              )}
              {(job.invalid_rows > 0 || (job.summary?.failed ?? 0) > 0) && (
                <Button variant="outline" onClick={() => downloadFile(companyApi, `/imports/${job.id}/errors`, `import-${job.id}-errors.xlsx`)}><Download className="h-4 w-4" /> Download problem rows</Button>
              )}
            </div>
            <PreviewTable rows={job.rows ?? []} columns={types.data?.find((t) => t.type === job.type)?.columns ?? []} />
          </div>
        </Card>
      )}

      <Card>
        <CardHeader title="Import history" />
        <DataTable rows={history.data?.items} loading={history.isLoading} rowKey={(j) => j.id} onRowClick={(j) => setViewing(j.id)} emptyIcon={History} emptyTitle="No imports yet"
          columns={[
            { key: 'file', header: 'File', render: (j) => <><p className="font-semibold">{j.original_filename}</p><p className="text-xs text-ink-muted">{j.type_label}</p></> },
            { key: 'rows', header: 'Rows', render: (j) => `${j.total_rows} (${j.invalid_rows} with problems)` },
            { key: 'imported', header: 'Imported', align: 'right', render: (j) => j.imported_rows },
            { key: 'by', header: 'By', render: (j) => <>{j.user ?? '—'}<p className="text-xs text-ink-muted">{date(j.created_at)}</p></> },
            { key: 'status', header: 'Status', render: (j) => <StatusBadge status={j.status} /> },
          ]} />
        {history.data && history.data.pagination.last_page > 1 && <Pagination meta={history.data.pagination} onPage={setHistoryPage} />}
      </Card>

      <Modal open={viewing !== null} onClose={() => setViewing(null)} size="xl" title={detail.data ? `${detail.data.type_label}: ${detail.data.original_filename}` : 'Import'}
        footer={<>
          {detail.data && detail.data.status === 'validated' && canImport && <Button onClick={() => { setJob(detail.data!); setViewing(null); window.scrollTo({ top: 0 }); }}>Continue this import</Button>}
          {detail.data && (detail.data.invalid_rows > 0 || (detail.data.summary?.failed ?? 0) > 0) && <Button variant="outline" onClick={() => downloadFile(companyApi, `/imports/${detail.data!.id}/errors`, `import-${detail.data!.id}-errors.xlsx`)}><Download className="h-4 w-4" /> Problem rows</Button>}
          <Button variant="outline" onClick={() => setViewing(null)}>Close</Button>
        </>}>
        {detail.data && <PreviewTable rows={detail.data.rows ?? []} columns={types.data?.find((t) => t.type === detail.data!.type)?.columns ?? []} />}
      </Modal>
    </div>
  );
}

function Count({ label, value, tone }: { label: string; value: number; tone: string }) {
  return <div className="rounded-card border border-border p-3"><p className="text-xs font-semibold uppercase tracking-wide text-ink-muted">{label}</p><p className={cn('text-2xl font-bold', tone)}>{value}</p></div>;
}

function PreviewTable({ rows, columns }: { rows: PreviewRow[]; columns: ImportType['columns'] }) {
  const shown = columns.slice(0, 6);
  if (!rows.length) return null;
  return (
    <div className="overflow-x-auto rounded-lg border border-border">
      <table className="min-w-full text-sm">
        <thead className="bg-background text-xs font-semibold uppercase tracking-wide text-ink-muted">
          <tr>
            <th className="px-3 py-2 text-left">Row</th>
            <th className="px-3 py-2 text-left">Action</th>
            {shown.map((c) => <th key={c.key} className="whitespace-nowrap px-3 py-2 text-left">{c.label}</th>)}
            <th className="px-3 py-2 text-left">Problem</th>
          </tr>
        </thead>
        <tbody className="divide-y divide-border">
          {rows.map((r) => (
            <tr key={r.row} className={r.action === 'error' || r.result === 'failed' ? 'bg-danger-soft/40' : ''}>
              <td className="px-3 py-2 text-ink-muted">{r.row}</td>
              <td className="px-3 py-2">
                <Badge tone={r.result === 'failed' ? 'danger' : ACTION_TONE[r.action]}>{r.result === 'failed' ? 'Failed' : ACTION_LABEL[r.action]}</Badge>
                {r.result === 'done' && <CheckCircle2 className="ml-1 inline h-4 w-4 text-success" aria-label="Saved" />}
              </td>
              {shown.map((c) => <td key={c.key} className="max-w-[12rem] truncate px-3 py-2">{r.values[c.key] ?? ''}</td>)}
              <td className="px-3 py-2 text-danger">{r.errors.join(' ')}</td>
            </tr>
          ))}
        </tbody>
      </table>
      {rows.length >= 200 && <p className="border-t border-border px-3 py-2 text-xs text-ink-muted">Showing the first {rows.length} rows (problem rows first).</p>}
    </div>
  );
}

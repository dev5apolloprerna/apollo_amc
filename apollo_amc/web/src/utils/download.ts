import type { AxiosInstance } from 'axios';
import { toast } from 'sonner';
import { toApiError } from '@/services/api';

/** Download an authenticated file (PDF/Excel) through the API client. */
export async function downloadFile(client: AxiosInstance, url: string, fallbackName: string) {
  try {
    const res = await client.get(url, { responseType: 'blob', headers: { Accept: 'application/pdf,application/octet-stream,*/*' } });
    const disposition = String(res.headers['content-disposition'] ?? '');
    const match = /filename="?([^";]+)"?/i.exec(disposition);
    const href = URL.createObjectURL(res.data as Blob);
    const a = document.createElement('a');
    a.href = href;
    a.download = match?.[1] ?? fallbackName;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(href), 1000);
  } catch (e) {
    toast.error(toApiError(e).message);
  }
}

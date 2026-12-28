import { useEffect, useState } from 'react';
import { companyApi } from '@/services/api';

/** Loads an authenticated file (photo/signature/QR) as an object URL for <img>. */
export function useBlobUrl(path: string | null) {
  const [url, setUrl] = useState<string | null>(null);
  useEffect(() => {
    if (!path) return;
    let revoke: string | null = null;
    let alive = true;
    companyApi.get(path, { responseType: 'blob' }).then((r) => {
      if (!alive) return;
      revoke = URL.createObjectURL(r.data as Blob);
      setUrl(revoke);
    }).catch(() => setUrl(null));
    return () => { alive = false; if (revoke) URL.revokeObjectURL(revoke); };
  }, [path]);
  return url;
}

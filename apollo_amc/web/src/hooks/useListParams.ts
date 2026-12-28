import { useCallback } from 'react';
import { useSearchParams } from 'react-router-dom';

/** List state (page, search, filters) kept in the URL so links and back-button work. */
export function useListParams(defaults: Record<string, string> = {}) {
  const [params, setParams] = useSearchParams();
  const get = (k: string) => params.get(k) ?? defaults[k] ?? '';
  const set = useCallback(
    (k: string, v: string) =>
      setParams((p) => {
        const n = new URLSearchParams(p);
        if (v) n.set(k, v);
        else n.delete(k);
        if (k !== 'page') n.delete('page');
        return n;
      }, { replace: true }),
    [setParams],
  );
  const page = Number(params.get('page') ?? 1) || 1;
  const all = Object.fromEntries([...Object.entries(defaults), ...params.entries()]);
  return { get, set, page, params: all };
}

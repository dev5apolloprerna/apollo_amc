import { useCompanyAuth } from '@/context/AuthContext';

/** False when the subscription has ended (account is read-only). UI only — the API enforces it. */
export function useWritable() {
  const { me } = useCompanyAuth();
  return !me?.subscription?.read_only;
}

/** Permission AND writable subscription. */
export function useCanWrite(...keys: string[]) {
  const { can } = useCompanyAuth();
  return useWritable() && can(...keys);
}

import { companyApi, unwrap } from '@/services/api';
import type { ApiSuccess, Pagination } from '@/types/api';

/** Thin typed helpers around the company API for list/detail/CRUD screens. */
export async function fetchList<T>(path: string, params: Record<string, unknown> = {}): Promise<{ items: T[]; pagination: Pagination }> {
  const clean = Object.fromEntries(Object.entries(params).filter(([, v]) => v !== '' && v !== undefined && v !== null));
  const res = await companyApi.get<ApiSuccess<T[]>>(path, { params: clean });
  return { items: res.data.data, pagination: res.data.meta.pagination ?? { page: 1, per_page: res.data.data.length, total: res.data.data.length, last_page: 1 } };
}

export const fetchOne = <T>(path: string, params?: Record<string, unknown>) => unwrap<T>(companyApi.get(path, { params }));

export async function send<T = unknown>(method: 'post' | 'put' | 'delete', path: string, body?: unknown): Promise<{ message: string; data: T }> {
  const res = method === 'delete' ? await companyApi.delete<ApiSuccess<T>>(path) : await companyApi[method]<ApiSuccess<T>>(path, body);
  return { message: res.data.message, data: res.data.data };
}

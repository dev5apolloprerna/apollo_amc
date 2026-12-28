import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { companyApi } from '@/services/api';
import type { ApiSuccess } from '@/types/api';
import type { PermissionGroup, Role, RoleInput } from '@/types/rbac';

export const roleKeys = {
  all: ['roles'] as const,
  list: (page: number, search: string) => ['roles', 'list', page, search] as const,
  detail: (id: number) => ['roles', 'detail', id] as const,
  catalogue: ['permissions'] as const,
};

export function useRoleList(page: number, search: string) {
  return useQuery({
    queryKey: roleKeys.list(page, search),
    queryFn: async () => {
      const res = await companyApi.get<ApiSuccess<Role[]>>('/roles', { params: { page, per_page: 20, search: search || undefined } });
      return { items: res.data.data, pagination: res.data.meta.pagination! };
    },
    placeholderData: keepPreviousData,
  });
}

export function useRole(id: number | null) {
  return useQuery({
    queryKey: roleKeys.detail(id ?? 0),
    queryFn: async () => (await companyApi.get<ApiSuccess<Role>>(`/roles/${id}`)).data.data,
    enabled: id !== null,
  });
}

export function usePermissionCatalogue() {
  return useQuery({
    queryKey: roleKeys.catalogue,
    queryFn: async () => (await companyApi.get<ApiSuccess<PermissionGroup[]>>('/permissions')).data.data,
    staleTime: 60 * 60 * 1000,
  });
}

export function useSaveRole() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, input }: { id: number | null; input: RoleInput }) =>
      (id
        ? await companyApi.put<ApiSuccess<Role>>(`/roles/${id}`, input)
        : await companyApi.post<ApiSuccess<Role>>('/roles', input)
      ).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: roleKeys.all }),
  });
}

export function useDeleteRole() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (id: number) => (await companyApi.delete<ApiSuccess<null>>(`/roles/${id}`)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: roleKeys.all }),
  });
}

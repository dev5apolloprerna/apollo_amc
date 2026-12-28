export interface Role {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  is_system: boolean;
  editable: boolean;
  members_count?: number;
  permissions?: string[];
}

export interface PermissionGroup {
  module: string;
  label: string;
  permissions: { key: string; action: string }[];
}

export interface RoleInput {
  name?: string;
  description?: string | null;
  permissions?: string[];
}

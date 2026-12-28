export interface ApiSuccess<T> {
  success: true;
  message: string;
  data: T;
  meta: { pagination?: Pagination } & Record<string, unknown>;
}

export interface ApiFailure {
  success: false;
  message: string;
  errors?: Record<string, string[]>;
}

export interface Pagination {
  page: number;
  per_page: number;
  total: number;
  last_page: number;
}

export interface Paginated<T> {
  items: T[];
  pagination: Pagination;
}

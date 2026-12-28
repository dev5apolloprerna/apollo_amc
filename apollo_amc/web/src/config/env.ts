/** Runtime configuration. Nothing is hardcoded: every URL comes from VITE_* env vars. */
export const env = {
  apiBaseUrl: (import.meta.env.VITE_API_BASE_URL as string | undefined) ?? '/api/v1',
  appName: (import.meta.env.VITE_APP_NAME as string | undefined) ?? 'Apollo AMC',
};

import type { FieldValues, Path, UseFormSetError } from 'react-hook-form';
import { toast } from 'sonner';
import { toApiError } from '@/services/api';

/** Map API 422 field errors onto react-hook-form; everything else becomes a toast. Returns the message. */
export function handleFormError<T extends FieldValues>(err: unknown, setError?: UseFormSetError<T>, fields: string[] = []): string {
  const e = toApiError(err);
  let mapped = false;
  if (setError && e.status === 422) {
    for (const [field, messages] of Object.entries(e.errors)) {
      if (fields.includes(field) && messages[0]) {
        setError(field as Path<T>, { type: 'server', message: messages[0] });
        mapped = true;
      }
    }
  }
  if (!mapped) toast.error(e.message);
  return e.message;
}

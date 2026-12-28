import { Badge } from '@/components/ui';
import { label } from '@/utils/format';
import { statusTones } from '@/theme/ui';


export function StatusBadge({ status }: { status: string | null | undefined }) {
  if (!status) return <span className="text-ink-subtle">—</span>;
  return <Badge tone={statusTones[status] ?? 'neutral'}>{label(status)}</Badge>;
}

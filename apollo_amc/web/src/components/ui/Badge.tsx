import type { ReactNode } from 'react';
import { cn } from '@/utils/cn';
import { badgeBase, badgeTones, type Tone } from '@/theme/ui';

export function Badge({ tone = 'neutral', children, className }: { tone?: Tone; children: ReactNode; className?: string }) {
  return (
    <span className={cn(badgeBase, badgeTones[tone], className)}>
      {children}
    </span>
  );
}

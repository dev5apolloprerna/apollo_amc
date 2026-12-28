/**
 * Colours and sizes of the shared React components (Button, Badge, KPI icons, status badges).
 * Change a class here and every page that uses the component changes with it.
 * Colour names (primary, secondary, success…) are defined in tokens.css.
 */

export type ButtonVariant = 'primary' | 'secondary' | 'outline' | 'ghost' | 'danger';
export type ButtonSize = 'sm' | 'md' | 'lg';
export type Tone = 'neutral' | 'primary' | 'success' | 'warning' | 'danger' | 'teal';

export const buttonBase =
  'inline-flex items-center justify-center rounded-control font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60';

export const buttonVariants: Record<ButtonVariant, string> = {
  primary: 'bg-primary text-white hover:bg-primary-hover shadow-sm',
  secondary: 'bg-secondary text-white hover:bg-secondary/90 shadow-sm',
  outline: 'border border-border bg-surface text-ink hover:bg-background',
  ghost: 'text-ink-muted hover:bg-background hover:text-ink',
  danger: 'bg-danger text-white hover:bg-danger/90 shadow-sm',
};

export const buttonSizes: Record<ButtonSize, string> = {
  sm: 'h-8 px-3 text-xs gap-1.5',
  md: 'h-10 px-4 text-sm gap-2',
  lg: 'h-11 px-5 text-sm gap-2',
};

export const badgeBase = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset';

export const badgeTones: Record<Tone, string> = {
  neutral: 'bg-background text-ink-muted ring-border',
  primary: 'bg-primary-soft text-primary ring-primary/15',
  teal: 'bg-secondary-soft text-secondary ring-secondary/20',
  success: 'bg-success-soft text-success ring-success/20',
  warning: 'bg-warning-soft text-warning ring-warning/20',
  danger: 'bg-danger-soft text-danger ring-danger/20',
};

export type AlertTone = 'info' | 'success' | 'warning' | 'danger';

/** Message boxes (Alert component). */
export const alertTones: Record<AlertTone, string> = {
  info: 'bg-primary-soft text-primary',
  success: 'bg-success-soft text-success',
  warning: 'bg-warning-soft text-warning',
  danger: 'bg-danger-soft text-danger',
};

/** Round icon backgrounds on dashboard KPI cards. */
export const iconTones: Record<Exclude<Tone, 'neutral'>, string> = {
  primary: 'bg-primary-soft text-primary',
  success: 'bg-success-soft text-success',
  warning: 'bg-warning-soft text-warning',
  danger: 'bg-danger-soft text-danger',
  teal: 'bg-secondary-soft text-secondary',
};

/** Which colour each status word gets in tables and detail pages. Unknown statuses are neutral (grey). */
export const statusTones: Record<string, Tone> = {
  active: 'success', completed: 'success', paid: 'success', validated: 'teal', expiring_soon: 'warning', expiring: 'warning',
  under_repair: 'warning', partially_paid: 'warning', draft: 'neutral', inactive: 'neutral', disabled: 'neutral', archived: 'neutral',
  invited: 'teal', expired: 'danger', cancelled: 'danger', scrapped: 'danger', suspended: 'danger', failed: 'danger', unpaid: 'danger',
  renewed: 'primary', importing: 'teal', validating: 'teal',
  scheduled: 'neutral', assigned: 'teal', customer_confirmed: 'teal', in_progress: 'primary', overdue: 'danger', on_hold: 'warning', rescheduled: 'warning',
  received: 'warning', coverage_checked: 'neutral', technician_assigned: 'teal', visit_scheduled: 'teal', waiting_for_parts: 'warning',
  waiting_for_customer: 'warning', service_completed: 'success', customer_acknowledged: 'success', closed: 'neutral', reopened: 'danger',
  submitted: 'teal', approved: 'success', critical: 'danger', high: 'warning', medium: 'teal', low: 'neutral',
  breached: 'danger', due_soon: 'warning', on_track: 'success', met: 'success', missed: 'danger',
  covered: 'success', not_covered: 'danger', partially_covered: 'warning', unknown: 'neutral',
  sent: 'teal', viewed: 'primary', accepted: 'success', rejected: 'danger', converted: 'primary', issued: 'teal', bounced: 'danger', refunded: 'warning',
  not_contacted: 'warning', follow_up_pending: 'warning', customer_contacted: 'teal', quotation_draft: 'neutral', quotation_sent: 'teal', negotiation: 'primary',
  declined: 'danger', lost: 'danger', delivered: 'success', skipped: 'neutral', queued: 'neutral',
};

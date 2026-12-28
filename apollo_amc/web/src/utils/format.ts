const inr = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 2, minimumFractionDigits: 0 });
const inrCompact = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', notation: 'compact', maximumFractionDigits: 1 });

export const money = (v: string | number | null | undefined) => inr.format(Number(v ?? 0));
export const moneyCompact = (v: string | number | null | undefined) => inrCompact.format(Number(v ?? 0));

export function date(v: string | null | undefined, tz = 'Asia/Kolkata') {
  if (!v) return '—';
  const d = v.length === 10 ? new Date(`${v}T00:00:00+05:30`) : new Date(v);
  return new Intl.DateTimeFormat('en-IN', { day: '2-digit', month: 'short', year: 'numeric', timeZone: tz }).format(d);
}

export const label = (v: string | null | undefined) => (v ? v.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()) : '—');

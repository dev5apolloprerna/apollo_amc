/**
 * Token colours for places that need a real colour value instead of a CSS class:
 * charts (Recharts), the signature pen, the Razorpay window.
 * They are read from tokens.css, so change colours there — not here.
 */

type TokenName =
  | 'primary' | 'secondary' | 'background' | 'surface' | 'border' | 'text' | 'text-muted' | 'text-subtle'
  | 'success' | 'warning' | 'danger' | 'chart-4' | 'chart-5' | 'chart-8';

/** Used only if the stylesheet is not loaded yet (e.g. in tests). Keep equal to tokens.css. */
const FALLBACK: Record<TokenName, string> = {
  primary: '#173B70', secondary: '#0D9488', background: '#F5F7FB', surface: '#FFFFFF', border: '#E2E7F0',
  text: '#172033', 'text-muted': '#556076', 'text-subtle': '#848EA2',
  success: '#16A34A', warning: '#D97706', danger: '#DC2626', 'chart-4': '#7C3AED', 'chart-5': '#0EA5E9', 'chart-8': '#64748B',
};

/** "#RRGGBB" for a token from tokens.css. */
export function color(name: TokenName): string {
  if (typeof document === 'undefined') return FALLBACK[name];
  const raw = getComputedStyle(document.documentElement).getPropertyValue(`--${name}`).trim();
  const parts = raw.split(/[\s,]+/).map(Number);
  if (parts.length < 3 || parts.some((n) => Number.isNaN(n))) return FALLBACK[name];
  return '#' + parts.slice(0, 3).map((n) => n.toString(16).padStart(2, '0')).join('').toUpperCase();
}

/** Series colours for charts, in order. */
export function chartPalette(): string[] {
  return (['primary', 'secondary', 'warning', 'chart-4', 'chart-5', 'danger', 'success', 'chart-8'] as TokenName[]).map(color);
}

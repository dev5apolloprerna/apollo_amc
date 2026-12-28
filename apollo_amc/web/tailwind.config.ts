import type { Config } from 'tailwindcss';

/** Every value points at a CSS variable in src/theme/tokens.css — change the design there, not here. */
const token = (name: string) => `rgb(var(--${name}) / <alpha-value>)`;

const config: Config = {
  content: ['./index.html', './src/**/*.{ts,tsx}'],
  theme: {
    extend: {
      colors: {
        primary: { DEFAULT: token('primary'), hover: token('primary-hover'), soft: token('primary-soft') },
        secondary: { DEFAULT: token('secondary'), soft: token('secondary-soft') },
        background: token('background'),
        surface: token('surface'),
        border: token('border'),
        ink: { DEFAULT: token('text'), muted: token('text-muted'), subtle: token('text-subtle') },
        success: { DEFAULT: token('success'), soft: token('success-soft') },
        warning: { DEFAULT: token('warning'), soft: token('warning-soft') },
        danger: { DEFAULT: token('danger'), soft: token('danger-soft') },
      },
      fontFamily: { sans: ['var(--font-sans)'] },
      borderRadius: { card: 'var(--radius-card)', control: 'var(--radius-control)' },
      boxShadow: { card: 'var(--shadow-card)', pop: 'var(--shadow-pop)' },
    },
  },
  plugins: [],
};

export default config;

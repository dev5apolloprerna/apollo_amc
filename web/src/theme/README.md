# Web design — everything in this folder

| File | What to change there |
|---|---|
| `tokens.css` | **Colours, font, corner roundness, shadows, sidebar width.** Change one value and the whole web app follows. |
| `base.css` | Page-wide defaults (body background, text colour, focus outline). |
| `components.css` | Reusable CSS classes: `card`, `field-input`, `field-label`, `field-error`, `page-title`, `page-subtitle`. Add your own here. |
| `ui.ts` | Look of the shared React parts: button variants and sizes, badge and message-box colours, KPI icon colours, and which colour each status gets (e.g. `overdue` → red). |
| `colors.ts` | Gives charts, the signature pen and Razorpay the colours from `tokens.css`. Normally nothing to edit. |
| `index.css` | Loads the files above (in this order). |

Examples

* New brand colour: in `tokens.css` change `--primary: 23 59 112;` to your colour's R G B, and `--primary-hover` to a slightly darker one.
* Rounder buttons and inputs: `--radius-control: 0.75rem;`
* A different font: add the font's `<link>` in `web/index.html`, then change `--font-sans`.
* Make "on hold" red instead of orange: in `ui.ts` → `statusTones` → `on_hold: 'danger'`.

Pages use Tailwind classes made from these tokens (`bg-primary`, `text-ink-muted`, `rounded-card`, `shadow-card`…), so avoid writing colour codes like `#173B70` inside pages.
The mobile app keeps its colours in one file too: `mobile/lib/ui/theme.dart`.

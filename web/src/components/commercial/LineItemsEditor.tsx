import { useEffect, useState } from 'react';
import { Plus, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui';
import { send } from '@/services/resources';
import type { LineItem, Totals } from '@/types/commercial';
import type { EquipmentRow } from '@/types/core';
import { money } from '@/utils/format';

export const blankLine = (tax = '18'): LineItem => ({ equipment_id: null, description: '', hsn_sac: '998719', quantity: '1', unit: 'nos', rate: '', discount: '', tax_rate: tax });

/** Editable GST lines with live server-side totals (CGST+SGST or IGST by place of supply). */
export function LineItemsEditor({ items, onChange, mode, discount, customerId, placeOfSupply, equipment, error, errors = {}, disabled }: {
  items: LineItem[];
  onChange: (items: LineItem[]) => void;
  mode: 'exclusive' | 'inclusive';
  discount: string;
  customerId: number | null;
  placeOfSupply?: string | null;
  equipment?: EquipmentRow[];
  error?: string;
  errors?: Record<string, string[]>;
  disabled?: boolean;
}) {
  const [totals, setTotals] = useState<(Totals & { intra: boolean }) | null>(null);
  const [calcError, setCalcError] = useState<string | null>(null);

  useEffect(() => {
    const valid = items.filter((i) => i.description.trim() && i.rate !== '' && Number(i.quantity) > 0);
    if (!valid.length) { setTotals(null); return; }
    const t = setTimeout(async () => {
      try {
        const r = await send<{ totals: Totals; intra_state: boolean }>('post', '/quotations/calculate', {
          customer_id: customerId, place_of_supply: placeOfSupply || null, pricing_mode: mode, discount: discount || 0,
          items: valid.map((i) => ({ description: i.description, quantity: i.quantity, rate: i.rate, discount: i.discount || 0, tax_rate: i.tax_rate || 0 })),
        });
        setTotals({ ...r.data.totals, intra: r.data.intra_state });
        setCalcError(null);
      } catch (e) {
        setCalcError((e as { response?: { data?: { message?: string } } }).response?.data?.message ?? 'Could not calculate totals.');
      }
    }, 400);
    return () => clearTimeout(t);
  }, [items, mode, discount, customerId, placeOfSupply]);

  const set = (i: number, patch: Partial<LineItem>) => onChange(items.map((x, j) => (j === i ? { ...x, ...patch } : x)));
  const err = (i: number, k: string) => errors[`items.${i}.${k}`]?.[0];

  return (
    <div>
      <div className="overflow-x-auto">
        <table className="min-w-full text-sm">
          <thead className="bg-background text-xs font-semibold uppercase tracking-wide text-ink-muted">
            <tr>
              <th className="px-2 py-2 text-left">Description</th>
              <th className="w-24 px-2 py-2 text-left">HSN/SAC</th>
              <th className="w-20 px-2 py-2 text-right">Qty</th>
              <th className="w-20 px-2 py-2 text-left">Unit</th>
              <th className="w-28 px-2 py-2 text-right">Rate ₹</th>
              <th className="w-24 px-2 py-2 text-right">Disc. ₹</th>
              <th className="w-20 px-2 py-2 text-right">GST %</th>
              <th className="w-8" />
            </tr>
          </thead>
          <tbody className="divide-y divide-border">
            {items.map((it, i) => (
              <tr key={i} className="align-top">
                <td className="px-2 py-2">
                  <input className="field-input py-1.5" disabled={disabled} placeholder="What is being charged" value={it.description} onChange={(e) => set(i, { description: e.target.value })} aria-invalid={err(i, 'description') ? true : undefined} />
                  {equipment && equipment.length > 0 && (
                    <select className="field-input mt-1 py-1 text-xs" disabled={disabled} value={it.equipment_id ?? ''} onChange={(e) => set(i, { equipment_id: e.target.value ? Number(e.target.value) : null })}>
                      <option value="">No equipment link</option>
                      {equipment.map((eq) => <option key={eq.id} value={eq.id}>{eq.asset_code} · {eq.name}</option>)}
                    </select>
                  )}
                  {err(i, 'description') && <p className="field-error">{err(i, 'description')}</p>}
                </td>
                <td className="px-2 py-2"><input className="field-input py-1.5" disabled={disabled} value={it.hsn_sac ?? ''} onChange={(e) => set(i, { hsn_sac: e.target.value })} /></td>
                <td className="px-2 py-2"><input className="field-input py-1.5 text-right" disabled={disabled} type="number" min={0} step="any" value={it.quantity} onChange={(e) => set(i, { quantity: e.target.value })} /></td>
                <td className="px-2 py-2"><input className="field-input py-1.5" disabled={disabled} value={it.unit ?? ''} onChange={(e) => set(i, { unit: e.target.value })} /></td>
                <td className="px-2 py-2"><input className="field-input py-1.5 text-right" disabled={disabled} type="number" min={0} step="0.01" value={it.rate} onChange={(e) => set(i, { rate: e.target.value })} aria-invalid={err(i, 'rate') ? true : undefined} /></td>
                <td className="px-2 py-2"><input className="field-input py-1.5 text-right" disabled={disabled} type="number" min={0} step="0.01" value={it.discount} onChange={(e) => set(i, { discount: e.target.value })} /></td>
                <td className="px-2 py-2">
                  <select className="field-input py-1.5" disabled={disabled} value={String(Number(it.tax_rate))} onChange={(e) => set(i, { tax_rate: e.target.value })}>
                    {['0', '5', '12', '18', '28'].map((r) => <option key={r} value={r}>{r}%</option>)}
                  </select>
                </td>
                <td className="px-1 py-3">{!disabled && items.length > 1 && <button type="button" aria-label="Remove line" onClick={() => onChange(items.filter((_, j) => j !== i))}><Trash2 className="h-4 w-4 text-danger" /></button>}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {!disabled && <Button size="sm" variant="outline" className="mt-2" onClick={() => onChange([...items, blankLine(items[items.length - 1]?.tax_rate ?? '18')])}><Plus className="h-4 w-4" /> Add line</Button>}
      {error && <p className="field-error">{error}</p>}
      {calcError && <p className="field-error">{calcError}</p>}
      <div className="mt-4 flex justify-end">
        <dl className="w-full max-w-xs space-y-1 text-sm">
          {totals && Number(totals.discount) > 0 && <div className="flex justify-between"><dt>Discount</dt><dd>− {money(totals.discount)}</dd></div>}
          <div className="flex justify-between"><dt>Taxable value</dt><dd>{totals ? money(totals.taxable) : '—'}</dd></div>
          {totals && (totals.intra ? <>
            <div className="flex justify-between text-ink-muted"><dt>CGST</dt><dd>{money(totals.cgst)}</dd></div>
            <div className="flex justify-between text-ink-muted"><dt>SGST</dt><dd>{money(totals.sgst)}</dd></div>
          </> : <div className="flex justify-between text-ink-muted"><dt>IGST</dt><dd>{money(totals.igst)}</dd></div>)}
          <div className="flex justify-between border-t border-border pt-2 text-base font-bold"><dt>Total</dt><dd>{totals ? money(totals.total) : '—'}</dd></div>
        </dl>
      </div>
    </div>
  );
}

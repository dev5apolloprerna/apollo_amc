<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $invoice->invoice_no }}</title>
<style>
  * { font-family: DejaVu Sans, sans-serif; }
  body { font-size: 11px; color: #172033; margin: 0; }
  .top { border-bottom: 3px solid #173B70; padding-bottom: 12px; margin-bottom: 16px; }
  .brand { font-size: 22px; font-weight: bold; color: #173B70; }
  .brand span { color: #0D9488; }
  .muted { color: #556076; }
  h1 { font-size: 16px; margin: 0; text-align: right; color: #173B70; letter-spacing: 1px; }
  table { width: 100%; border-collapse: collapse; }
  .box td { vertical-align: top; width: 50%; padding: 0 8px 0 0; }
  .label { font-size: 9px; text-transform: uppercase; color: #848EA2; letter-spacing: .5px; margin-bottom: 2px; }
  .items { margin-top: 18px; }
  .items th { background: #173B70; color: #fff; font-size: 10px; text-align: left; padding: 7px 6px; }
  .items td { border-bottom: 1px solid #E2E7F0; padding: 8px 6px; }
  .r { text-align: right; }
  .totals { width: 45%; margin-left: 55%; margin-top: 12px; }
  .totals td { padding: 4px 6px; }
  .totals .grand td { border-top: 2px solid #173B70; font-weight: bold; font-size: 13px; padding-top: 8px; }
  .words { margin-top: 12px; padding: 8px 10px; background: #F5F7FB; border-radius: 4px; }
  .paid { display: inline-block; padding: 3px 10px; border-radius: 10px; background: #E4F6EA; color: #16A34A; font-weight: bold; font-size: 10px; }
  .foot { margin-top: 28px; font-size: 9px; color: #848EA2; border-top: 1px solid #E2E7F0; padding-top: 8px; }
</style>
</head>
<body>
<table class="top"><tr>
  <td>
    <div class="brand">Apollo <span>AMC</span></div>
    <div><b>{{ $supplier['legal_name'] ?? 'Apollo Infotech' }}</b></div>
    @if (!empty($supplier['address']))<div class="muted">{{ $supplier['address'] }}</div>@endif
    @if (!empty($supplier['gstin']))<div class="muted">GSTIN: {{ $supplier['gstin'] }}</div>@endif
    <div class="muted">State code: {{ $invoice->supplier_state }}</div>
  </td>
  <td class="r">
    <h1>TAX INVOICE</h1>
    <div style="margin-top:6px"><b>{{ $invoice->invoice_no }}</b></div>
    <div class="muted">Date: {{ $invoice->invoice_date->format('d M Y') }}</div>
    <div class="muted">FY {{ $invoice->financial_year }}</div>
    <div style="margin-top:6px"><span class="paid">{{ strtoupper(str_replace('_', ' ', $invoice->payment_status)) }}</span></div>
  </td>
</tr></table>

<table class="box"><tr>
  <td>
    <div class="label">Billed to</div>
    <div><b>{{ $invoice->billing_name }}</b></div>
    @php($a = (array) $invoice->billing_address)
    <div class="muted">{{ implode(', ', array_filter([$a['line1'] ?? null, $a['line2'] ?? null, $a['city'] ?? null, $a['state'] ?? null, $a['pincode'] ?? null])) }}</div>
    <div class="muted">GSTIN: {{ $invoice->billing_gstin ?: 'Unregistered' }}</div>
  </td>
  <td>
    <div class="label">Place of supply</div>
    <div>State code {{ $invoice->place_of_supply }}</div>
    <div class="label" style="margin-top:8px">Payment</div>
    <div class="muted">{{ $invoice->payment?->method ? ucfirst($invoice->payment->method) : 'Online' }} · Ref {{ $invoice->payment?->gateway_payment_id }}</div>
  </td>
</tr></table>

<table class="items">
  <thead><tr><th style="width:4%">#</th><th>Description</th><th style="width:10%">SAC</th><th class="r" style="width:13%">Taxable value</th><th class="r" style="width:9%">GST %</th><th class="r" style="width:12%">GST</th><th class="r" style="width:13%">Total</th></tr></thead>
  <tbody>
  @foreach ($items as $i => $item)
    <tr>
      <td>{{ $i + 1 }}</td>
      <td>{{ $item->description }}</td>
      <td>{{ $item->sac_code }}</td>
      <td class="r">₹{{ number_format((float) $item->taxable_value, 2) }}</td>
      <td class="r">{{ rtrim(rtrim((string) $item->tax_rate, '0'), '.') }}%</td>
      <td class="r">₹{{ number_format((float) $item->tax_amount, 2) }}</td>
      <td class="r">₹{{ number_format((float) $item->total, 2) }}</td>
    </tr>
  @endforeach
  </tbody>
</table>

<table class="totals">
  <tr><td>Taxable value</td><td class="r">₹{{ number_format((float) $invoice->taxable_value, 2) }}</td></tr>
  @if ($intra)
    <tr><td>CGST</td><td class="r">₹{{ number_format((float) $invoice->cgst, 2) }}</td></tr>
    <tr><td>SGST</td><td class="r">₹{{ number_format((float) $invoice->sgst, 2) }}</td></tr>
  @else
    <tr><td>IGST</td><td class="r">₹{{ number_format((float) $invoice->igst, 2) }}</td></tr>
  @endif
  <tr class="grand"><td>Total (GST inclusive)</td><td class="r">₹{{ number_format((float) $invoice->total_amount, 2) }}</td></tr>
</table>

<div class="words"><b>Amount in words:</b> {{ $amountInWords }}</div>

<div class="foot">
  This is a computer-generated invoice and does not require a signature. Subscription prices displayed on Apollo AMC are inclusive of GST.
  For billing questions contact Apollo Infotech support.
</div>
</body>
</html>

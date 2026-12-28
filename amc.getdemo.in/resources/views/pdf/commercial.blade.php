<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $number }}</title>
<style>
  * { font-family: DejaVu Sans, sans-serif; }
  body { font-size: 10px; color: #172033; margin: 0; }
  .top { border-bottom: 3px solid #173B70; padding-bottom: 10px; margin-bottom: 12px; }
  .co { font-size: 16px; font-weight: bold; color: #173B70; }
  .muted { color: #556076; }
  h1 { font-size: 16px; margin: 0; text-align: right; color: #173B70; letter-spacing: .5px; }
  table { width: 100%; border-collapse: collapse; }
  .r { text-align: right; }
  .label { font-size: 8px; text-transform: uppercase; color: #848EA2; letter-spacing: .5px; margin: 0 0 2px; }
  .items th { background: #173B70; color: #fff; font-size: 9px; text-align: left; padding: 5px; }
  .items td { border-bottom: 1px solid #E2E7F0; padding: 5px; vertical-align: top; }
  .tot td { padding: 3px 5px; }
  .grand td { font-size: 12px; font-weight: bold; border-top: 2px solid #173B70; }
  .box { border: 1px solid #E2E7F0; padding: 8px; }
  .foot { margin-top: 16px; font-size: 8px; color: #848EA2; border-top: 1px solid #E2E7F0; padding-top: 6px; }
  .pre { white-space: pre-wrap; }
</style>
</head>
<body>
@php
  $a = (array) ($company->address ?? []);
  $c = $doc->customer;
  $ba = (array) ($c?->billing_address ?? []);
  $fmt = fn ($v) => number_format((float) $v, 2);
@endphp
<table class="top"><tr>
  <td style="width:58%">
    @if ($logo)<img src="{{ $logo }}" style="max-height:46px; max-width:170px; margin-bottom:4px"><br>@endif
    <div class="co">{{ $company->name }}</div>
    <div class="muted">{{ implode(', ', array_filter([$a['line1'] ?? null, $a['line2'] ?? null, $a['city'] ?? null, $a['state'] ?? null, $a['pincode'] ?? null])) }}</div>
    <div class="muted">{{ implode(' · ', array_filter([$company->phone, $company->email])) }}</div>
    @if ($company->gstin)<div>GSTIN: <b>{{ $company->gstin }}</b></div>@endif
  </td>
  <td class="r">
    <h1>{{ $title }}</h1>
    <div style="margin-top:6px; font-size:12px"><b>{{ $number }}</b></div>
    @foreach ($meta as $k => $v)<div class="muted">{{ $k }}: {{ $v }}</div>@endforeach
  </td>
</tr></table>

<table><tr>
  <td style="width:58%; vertical-align:top" class="box">
    <div class="label">Bill to</div>
    <div><b>{{ $c?->company_name ?: $c?->name }}</b></div>
    <div class="muted">{{ implode(', ', array_filter([$ba['line1'] ?? null, $ba['line2'] ?? null, $c?->city, $c?->state, $c?->pincode])) }}</div>
    <div class="muted">{{ $c?->mobile }}{{ $c?->email ? ' · '.$c->email : '' }}</div>
    @if ($c?->gstin)<div>GSTIN: <b>{{ $c->gstin }}</b></div>@endif
  </td>
  <td style="vertical-align:top; padding-left:10px">
    <div class="label">Place of supply</div>
    <div>{{ $doc->place_of_supply ? $doc->place_of_supply.' — '.($intra ? 'intra-state (CGST + SGST)' : 'inter-state (IGST)') : '—' }}</div>
    @if (isset($doc->pricing_mode))<div class="muted" style="margin-top:4px">Prices {{ $doc->pricing_mode === 'inclusive' ? 'include' : 'exclude' }} GST</div>@endif
  </td>
</tr></table>

<table class="items" style="margin-top:12px">
  <tr><th style="width:4%">#</th><th>Description</th><th>HSN/SAC</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Disc.</th><th class="r">Taxable</th><th class="r">GST</th><th class="r">Amount</th></tr>
  @foreach ($items as $i => $it)
    <tr>
      <td>{{ $i + 1 }}</td>
      <td>{{ $it->description }}</td>
      <td>{{ $it->hsn_sac }}</td>
      <td class="r">{{ rtrim(rtrim(number_format((float) $it->quantity, 2), '0'), '.') }} {{ $it->unit }}</td>
      <td class="r">{{ $fmt($it->rate) }}</td>
      <td class="r">{{ (float) $it->discount > 0 ? $fmt($it->discount) : '' }}</td>
      <td class="r">{{ $fmt($it->taxable_amount) }}</td>
      <td class="r">{{ rtrim(rtrim(number_format((float) $it->tax_rate, 2), '0'), '.') }}%<br><span class="muted">{{ $fmt($it->tax_amount) }}</span></td>
      <td class="r">{{ $fmt($it->total) }}</td>
    </tr>
  @endforeach
</table>

<table style="margin-top:8px"><tr>
  <td style="width:55%; vertical-align:top">
    <div class="label">Amount in words</div>
    <div><b>{{ $words }}</b></div>
    @if (!empty($settings['bank_details']))<div class="label" style="margin-top:10px">Bank details</div><div class="pre">{{ $settings['bank_details'] }}</div>@endif
  </td>
  <td style="vertical-align:top">
    <table class="tot">
      @if ((float) $doc->discount > 0)<tr><td>Discount</td><td class="r">− {{ $fmt($doc->discount) }}</td></tr>@endif
      <tr><td>Taxable value</td><td class="r">{{ $fmt($doc->taxable_amount) }}</td></tr>
      @if ((float) $doc->igst > 0)
        <tr><td>IGST</td><td class="r">{{ $fmt($doc->igst) }}</td></tr>
      @else
        <tr><td>CGST</td><td class="r">{{ $fmt($doc->cgst) }}</td></tr>
        <tr><td>SGST</td><td class="r">{{ $fmt($doc->sgst) }}</td></tr>
      @endif
      <tr class="grand"><td>Total (₹)</td><td class="r">{{ $fmt($doc->grand_total ?? $doc->total_amount) }}</td></tr>
      @if (isset($extra['paid']) && $extra['paid'] > 0)
        <tr><td>Paid</td><td class="r">{{ $fmt($extra['paid']) }}</td></tr>
        <tr><td><b>Balance due</b></td><td class="r"><b>{{ $fmt($extra['balance']) }}</b></td></tr>
      @endif
    </table>
  </td>
</tr></table>

@if ($terms)
  <div class="label" style="margin-top:12px">Terms &amp; conditions</div>
  <div class="pre">{{ $terms }}</div>
@endif
@if ($doc->notes)
  <div class="label" style="margin-top:8px">Notes</div>
  <div class="pre">{{ $doc->notes }}</div>
@endif

<table style="margin-top:28px"><tr>
  <td></td>
  <td class="r" style="width:40%">For <b>{{ $company->name }}</b><br><br><br><span class="muted">Authorised signatory</span></td>
</tr></table>
<div class="foot">{{ $settings['pdf_footer'] ?? 'This is a computer-generated document.' }}</div>
</body>
</html>

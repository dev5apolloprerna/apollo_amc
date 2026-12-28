<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $c->contract_no }}</title>
<style>
  * { font-family: DejaVu Sans, sans-serif; }
  body { font-size: 10.5px; color: #172033; margin: 0; }
  .top { border-bottom: 3px solid #173B70; padding-bottom: 10px; margin-bottom: 14px; }
  .co { font-size: 17px; font-weight: bold; color: #173B70; }
  .muted { color: #556076; }
  h1 { font-size: 15px; margin: 0; text-align: right; color: #173B70; letter-spacing: .5px; }
  table { width: 100%; border-collapse: collapse; }
  .box td { vertical-align: top; width: 50%; padding-right: 10px; }
  .label { font-size: 8.5px; text-transform: uppercase; color: #848EA2; letter-spacing: .5px; margin: 8px 0 2px; }
  .grid td { padding: 4px 6px; border: 1px solid #E2E7F0; }
  .grid .k { background: #F5F7FB; width: 22%; color: #556076; }
  .items { margin-top: 12px; }
  .items th { background: #173B70; color: #fff; font-size: 9.5px; text-align: left; padding: 6px; }
  .items td { border-bottom: 1px solid #E2E7F0; padding: 6px; }
  .r { text-align: right; }
  .totals { width: 42%; margin-left: 58%; margin-top: 10px; }
  .totals td { padding: 3px 6px; }
  .totals .grand td { border-top: 2px solid #173B70; font-weight: bold; font-size: 12px; padding-top: 6px; }
  .section { margin-top: 14px; }
  .section h3 { font-size: 11px; color: #173B70; margin: 0 0 4px; border-bottom: 1px solid #E2E7F0; padding-bottom: 3px; }
  .pre { white-space: pre-wrap; }
  .sign td { width: 50%; padding-top: 40px; }
  .line { border-top: 1px solid #556076; width: 80%; padding-top: 4px; }
  .foot { margin-top: 18px; font-size: 8.5px; color: #848EA2; border-top: 1px solid #E2E7F0; padding-top: 6px; }
</style>
</head>
<body>
@php
  $a = (array) ($company->address ?? []);
  $freq = ['weekly' => 'Weekly', 'monthly' => 'Monthly', 'bi_monthly' => 'Every two months', 'quarterly' => 'Quarterly', 'half_yearly' => 'Half-yearly', 'yearly' => 'Yearly', 'custom' => 'Custom schedule'];
  $gst = ['exclusive' => 'GST extra', 'inclusive' => 'GST inclusive', 'exempt' => 'GST exempt'];
  $cust = $c->customer;
  $loc = $cust?->customerLocations?->firstWhere('is_primary', true) ?? $cust?->customerLocations?->first();
@endphp
<table class="top"><tr>
  <td style="width:60%">
    @if ($logo)<img src="{{ $logo }}" style="max-height:48px; max-width:180px; margin-bottom:4px"><br>@endif
    <div class="co">{{ $company->name }}</div>
    <div class="muted">{{ implode(', ', array_filter([$a['line1'] ?? null, $a['line2'] ?? null, $a['city'] ?? null, $a['state'] ?? null, $a['pincode'] ?? null])) }}</div>
    <div class="muted">{{ implode(' · ', array_filter([$company->phone, $company->email, $company->gstin ? 'GSTIN '.$company->gstin : null])) }}</div>
  </td>
  <td class="r">
    <h1>ANNUAL MAINTENANCE CONTRACT</h1>
    <div style="margin-top:6px"><b>{{ $c->contract_no }}</b></div>
    <div class="muted">Status: {{ ucwords(str_replace('_', ' ', $c->status)) }}</div>
    <div class="muted">Issued: {{ ($c->activated_at ?? $c->created_at)?->timezone($company->timezone)->format('d M Y') }}</div>
  </td>
</tr></table>

<table class="box"><tr>
  <td>
    <div class="label">Customer</div>
    <div><b>{{ $cust->name }}</b>{{ $cust->company_name ? ' · '.$cust->company_name : '' }}</div>
    <div class="muted">{{ $cust->customer_code }} · {{ $cust->mobile }}{{ $cust->email ? ' · '.$cust->email : '' }}</div>
    @if ($loc)<div class="muted">{{ implode(', ', array_filter([$loc->address_line1, $loc->address_line2, $loc->city, $loc->state, $loc->pincode])) }}</div>@endif
    <div class="muted">GSTIN: {{ $cust->gstin ?: 'Unregistered' }}</div>
  </td>
  <td>
    <table class="grid">
      <tr><td class="k">AMC type</td><td>{{ $c->amcType?->name }}</td></tr>
      <tr><td class="k">Period</td><td>{{ $c->start_date->format('d M Y') }} to {{ $c->end_date->format('d M Y') }} ({{ $c->duration_months }} months)</td></tr>
      <tr><td class="k">Preventive visits</td><td>{{ $c->preventive_visits }} · {{ $freq[$c->service_frequency] ?? $c->service_frequency }}</td></tr>
      <tr><td class="k">Breakdown visits</td><td>{{ $c->breakdown_visits === null ? 'As required' : $c->breakdown_visits }}</td></tr>
      <tr><td class="k">Response time</td><td>{{ $c->response_time_hours ? $c->response_time_hours.' hours' : '—' }}</td></tr>
      <tr><td class="k">Spare parts</td><td>{{ ucfirst($c->parts_coverage) }}</td></tr>
    </table>
  </td>
</tr></table>

<table class="items">
  <thead><tr><th style="width:4%">#</th><th style="width:14%">Asset</th><th>Equipment</th><th style="width:20%">Brand / model</th><th style="width:16%">Serial no.</th><th style="width:16%">Location</th></tr></thead>
  <tbody>
  @foreach ($c->amcContractEquipment as $i => $l)
    <tr>
      <td>{{ $i + 1 }}</td>
      <td>{{ $l->equipment?->asset_code }}</td>
      <td>{{ $l->equipment?->name }}{{ $l->equipment?->category ? ' ('.$l->equipment->category->name.')' : '' }}@if($l->coverage_notes)<br><span class="muted">{{ $l->coverage_notes }}</span>@endif</td>
      <td>{{ trim(($l->equipment?->brand ?? '').' '.($l->equipment?->model_no ?? '')) ?: '—' }}</td>
      <td>{{ $l->equipment?->serial_no ?: '—' }}</td>
      <td>{{ $l->equipment?->location?->name ?: '—' }}</td>
    </tr>
  @endforeach
  </tbody>
</table>

<table class="totals">
  <tr><td>Contract value</td><td class="r">₹{{ number_format((float) $c->contract_value, 2) }}</td></tr>
  @if ((float) $c->discount > 0)<tr><td>Discount</td><td class="r">− ₹{{ number_format((float) $c->discount, 2) }}</td></tr>@endif
  <tr><td>Taxable value</td><td class="r">₹{{ number_format((float) $c->taxable_amount, 2) }}</td></tr>
  <tr><td>GST {{ $c->gst_treatment === 'exempt' ? '' : '@ '.rtrim(rtrim((string) $c->tax_rate, '0'), '.').'%' }} ({{ $gst[$c->gst_treatment] ?? '' }})</td><td class="r">₹{{ number_format((float) $c->tax_amount, 2) }}</td></tr>
  <tr class="grand"><td>Total</td><td class="r">₹{{ number_format((float) $c->total_amount, 2) }}</td></tr>
</table>
<div class="muted" style="margin-top:4px"><b>In words:</b> {{ $amountInWords }}</div>

@if ($c->coverage_terms)<div class="section"><h3>Scope of coverage</h3><div class="pre">{{ $c->coverage_terms }}</div></div>@endif
@if ($c->exclusions)<div class="section"><h3>Exclusions</h3><div class="pre">{{ $c->exclusions }}</div></div>@endif
@if ($c->payment_terms)<div class="section"><h3>Payment terms</h3><div class="pre">{{ $c->payment_terms }}</div></div>@endif
@if (!empty($settings['bank_details']))<div class="section"><h3>Bank details</h3><div class="pre">{{ $settings['bank_details'] }}</div></div>@endif

<table class="sign"><tr>
  <td><div class="line">For {{ $company->name }}<br><span class="muted">Authorised signatory</span></div></td>
  <td><div class="line">For {{ $cust->name }}<br><span class="muted">Customer signature &amp; seal</span></div></td>
</tr></table>

<div class="foot">{{ $settings['pdf_footer'] ?? 'This contract is subject to the terms above. Generated by Apollo AMC.' }}</div>
</body>
</html>

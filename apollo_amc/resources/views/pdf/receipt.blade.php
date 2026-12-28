<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $p->receipt_no }}</title>
<style>
  * { font-family: DejaVu Sans, sans-serif; }
  body { font-size: 11px; color: #172033; margin: 0; }
  .co { font-size: 15px; font-weight: bold; color: #173B70; }
  .muted { color: #556076; }
  table { width: 100%; border-collapse: collapse; }
  .r { text-align: right; }
  .row td { padding: 5px 0; border-bottom: 1px solid #E2E7F0; }
  .amt { font-size: 18px; font-weight: bold; color: #173B70; }
</style>
</head>
<body>
@php $a = (array) ($company->address ?? []); @endphp
<table style="border-bottom:3px solid #173B70; margin-bottom:10px"><tr>
  <td>@if ($logo)<img src="{{ $logo }}" style="max-height:38px; max-width:150px"><br>@endif<span class="co">{{ $company->name }}</span><br>
    <span class="muted">{{ implode(', ', array_filter([$a['city'] ?? null, $a['state'] ?? null])) }} {{ $company->gstin ? '· GSTIN '.$company->gstin : '' }}</span></td>
  <td class="r"><b style="font-size:14px; color:#173B70">PAYMENT RECEIPT</b><br><b>{{ $p->receipt_no }}</b><br><span class="muted">{{ $p->payment_date->format('d M Y') }}</span></td>
</tr></table>
<table>
  <tr class="row"><td style="width:35%" class="muted">Received from</td><td><b>{{ $p->customer?->company_name ?: $p->customer?->name }}</b> ({{ $p->customer?->customer_code }})</td></tr>
  <tr class="row"><td class="muted">Amount</td><td><span class="amt">₹{{ number_format((float) $p->amount, 2) }}</span><br>{{ $words }}</td></tr>
  <tr class="row"><td class="muted">Mode</td><td>{{ ucwords(str_replace('_', ' ', $p->mode)) }}{{ $p->transaction_reference ? ' · Ref '.$p->transaction_reference : '' }}{{ $p->cheque_no ? ' · Cheque '.$p->cheque_no.($p->bank_name ? ', '.$p->bank_name : '') : '' }}</td></tr>
  @if ($p->customerInvoice)<tr class="row"><td class="muted">Against invoice</td><td>{{ $p->customerInvoice->invoice_no }}</td></tr>@endif
  @if ($p->amcContract)<tr class="row"><td class="muted">AMC contract</td><td>{{ $p->amcContract->contract_no }}</td></tr>@endif
  @if ($p->status !== 'received')<tr class="row"><td class="muted">Status</td><td><b style="color:#C0392B">{{ strtoupper($p->status) }}</b></td></tr>@endif
</table>
<table style="margin-top:24px"><tr><td class="muted">{{ $settings['pdf_footer'] ?? 'Computer-generated receipt.' }}</td><td class="r">For <b>{{ $company->name }}</b><br><br><span class="muted">Authorised signatory</span></td></tr></table>
</body>
</html>

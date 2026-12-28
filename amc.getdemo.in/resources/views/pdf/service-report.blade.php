<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $r['report_no'] }}</title>
<style>
  * { font-family: DejaVu Sans, sans-serif; }
  body { font-size: 10px; color: #172033; margin: 0; }
  .top { border-bottom: 3px solid #173B70; padding-bottom: 10px; margin-bottom: 12px; }
  .co { font-size: 16px; font-weight: bold; color: #173B70; }
  .muted { color: #556076; }
  h1 { font-size: 15px; margin: 0; text-align: right; color: #173B70; letter-spacing: .5px; }
  table { width: 100%; border-collapse: collapse; }
  .r { text-align: right; }
  .box td { vertical-align: top; width: 50%; padding-right: 10px; }
  .label { font-size: 8px; text-transform: uppercase; color: #848EA2; letter-spacing: .5px; margin: 6px 0 2px; }
  .items { margin-top: 6px; }
  .items th { background: #173B70; color: #fff; font-size: 9px; text-align: left; padding: 5px; }
  .items td { border-bottom: 1px solid #E2E7F0; padding: 5px; vertical-align: top; }
  .flag { color: #C0392B; font-weight: bold; }
  .section { margin-top: 12px; }
  .section h3 { font-size: 11px; color: #173B70; margin: 0 0 4px; border-bottom: 1px solid #E2E7F0; padding-bottom: 3px; }
  .pre { white-space: pre-wrap; }
  .photos td { width: 25%; padding: 3px; text-align: center; vertical-align: top; }
  .photos img { max-width: 100%; max-height: 120px; }
  .tag { font-size: 8px; color: #556076; text-transform: uppercase; }
  .foot { margin-top: 16px; font-size: 8px; color: #848EA2; border-top: 1px solid #E2E7F0; padding-top: 6px; }
</style>
</head>
<body>
@php
  $a = (array) ($company->address ?? []);
  $v = $r['visit'];
  $tz = $company->timezone;
  $dt = fn ($iso) => $iso ? \Carbon\Carbon::parse($iso)->timezone($tz)->format('d M Y, h:i A') : '—';
  $kinds = ['preventive' => 'Preventive maintenance', 'breakdown' => 'Breakdown service', 'installation' => 'Installation', 'inspection' => 'Inspection'];
@endphp
<table class="top"><tr>
  <td style="width:60%">
    @if ($logo)<img src="{{ $logo }}" style="max-height:46px; max-width:170px; margin-bottom:4px"><br>@endif
    <div class="co">{{ $company->name }}</div>
    <div class="muted">{{ implode(', ', array_filter([$a['line1'] ?? null, $a['city'] ?? null, $a['state'] ?? null, $a['pincode'] ?? null])) }}</div>
    <div class="muted">{{ implode(' · ', array_filter([$company->phone, $company->email])) }}</div>
  </td>
  <td class="r">
    <h1>SERVICE REPORT</h1>
    <div style="margin-top:6px"><b>{{ $r['report_no'] }}</b></div>
    <div class="muted">Visit {{ $v['visit_no'] }} · {{ $kinds[$v['kind']] ?? $v['kind'] }}</div>
    <div class="muted">{{ $dt($v['completed_at']) }}</div>
  </td>
</tr></table>

<table class="box"><tr>
  <td>
    <div class="label">Customer</div>
    <div><b>{{ $v['customer']['name'] ?? '' }}</b> ({{ $v['customer']['customer_code'] ?? '' }})</div>
    <div class="muted">{{ $v['location'] }}</div>
    <div class="muted">{{ $v['customer']['mobile'] ?? '' }}</div>
  </td>
  <td>
    <div class="label">Service</div>
    <div>Technician: <b>{{ $r['technician']['name'] ?? '—' }}</b></div>
    <div class="muted">Started {{ $dt($v['started_at']) }}{{ $v['duration_minutes'] ? ' · '.$v['duration_minutes'].' min' : '' }}</div>
    @if ($v['contract_no'])<div class="muted">AMC contract: {{ $v['contract_no'] }}</div>@endif
    @if ($v['complaint'])<div class="muted">Complaint: {{ $v['complaint']['complaint_no'] }} — {{ \Illuminate\Support\Str::limit($v['complaint']['description'], 90) }}</div>@endif
  </td>
</tr></table>

<div class="section">
  <h3>Equipment serviced</h3>
  <table class="items">
    <tr><th>Asset</th><th>Equipment</th><th>Type</th><th>Brand / model</th><th>Serial no.</th></tr>
    @foreach ($v['equipment'] as $e)
      <tr><td>{{ $e['asset_code'] }}</td><td>{{ $e['name'] }}</td><td>{{ $e['category'] }}</td><td>{{ trim(($e['brand'] ?? '').' '.($e['model_no'] ?? '')) }}</td><td>{{ $e['serial_no'] }}</td></tr>
    @endforeach
  </table>
</div>

@if (count($r['answers']))
<div class="section">
  <h3>Checklist</h3>
  <table class="items">
    <tr><th style="width:55%">Check</th><th>Result</th><th>Remarks</th></tr>
    @php $last = null; @endphp
    @foreach ($r['answers'] as $ans)
      @if ($ans['checklist'] !== $last)
        <tr><td colspan="3" style="background:#F5F7FB"><b>{{ $ans['checklist'] }}</b></td></tr>
        @php $last = $ans['checklist']; @endphp
      @endif
      <tr>
        <td>{{ $ans['question'] }}</td>
        <td class="{{ $ans['flag'] ? 'flag' : '' }}">{{ ucfirst((string) $ans['answer']) }}{{ $ans['unit'] && $ans['answer'] !== 'N/A' && $ans['answer'] !== null ? ' '.$ans['unit'] : '' }}</td>
        <td>{{ $ans['remarks'] }}</td>
      </tr>
    @endforeach
  </table>
</div>
@endif

<div class="section">
  <h3>Work performed</h3>
  <div class="pre">{{ $r['work_performed'] }}</div>
  @if ($r['findings'])<div class="label">Findings</div><div class="pre">{{ $r['findings'] }}</div>@endif
  @if ($r['recommendations'])<div class="label">Recommendations</div><div class="pre">{{ $r['recommendations'] }}</div>@endif
  @if ($r['next_service_date'])<div class="label">Next service due</div><div>{{ \Carbon\Carbon::parse($r['next_service_date'])->format('d M Y') }}</div>@endif
  @if ($v['follow_up_required'])<div class="flag" style="margin-top:4px">Follow-up visit required.</div>@endif
</div>

@if (count($r['parts']))
<div class="section">
  <h3>Parts used</h3>
  <table class="items">
    <tr><th>Part</th><th>Code</th><th class="r">Qty</th><th>Charge</th><th class="r">Rate (₹)</th></tr>
    @foreach ($r['parts'] as $p)
      <tr><td>{{ $p['part_name'] }}</td><td>{{ $p['part_code'] }}</td><td class="r">{{ rtrim(rtrim(number_format($p['quantity'], 2), '0'), '.') }} {{ $p['unit'] }}</td>
        <td>{{ $p['is_chargeable'] ? 'Chargeable' : 'Covered' }}</td><td class="r">{{ $p['unit_price'] !== null ? number_format($p['unit_price'], 2) : '—' }}</td></tr>
    @endforeach
  </table>
</div>
@endif

@if (count($photos))
<div class="section">
  <h3>Photos</h3>
  <table class="photos"><tr>
    @foreach ($photos as $i => $ph)
      @if ($i > 0 && $i % 4 === 0)</tr><tr>@endif
      <td><img src="{{ $ph['src'] }}"><div class="tag">{{ $ph['type'] }}</div></td>
    @endforeach
  </tr></table>
</div>
@endif

<table style="margin-top:18px"><tr>
  <td style="width:50%; vertical-align:bottom">
    <div class="label">Technician</div>
    <div><b>{{ $r['technician']['name'] ?? '' }}</b></div>
  </td>
  <td style="width:50%; vertical-align:bottom" class="r">
    <div class="label">Customer acknowledgement</div>
    @if ($signature)<img src="{{ $signature }}" style="max-height:60px; max-width:200px"><br>@endif
    @if ($r['signature'])
      <b>{{ $r['signature']['name'] }}</b>{{ $r['signature']['designation'] ? ', '.$r['signature']['designation'] : '' }}<br>
      <span class="muted">{{ $dt($r['signature']['signed_at']) }}</span>
    @elseif ($r['acknowledgment_method'] === 'verbal')
      <span class="muted">Acknowledged verbally{{ $r['acknowledged_by_name'] ? ' by '.$r['acknowledged_by_name'] : '' }}</span>
    @else
      <span class="muted">Not signed</span>
    @endif
  </td>
</tr></table>

<div class="foot">{{ $settings['pdf_footer'] ?? 'This is a computer-generated service report.' }} · {{ $r['report_no'] }}{{ $r['status'] === 'approved' ? ' · Approved' : '' }}</div>
</body>
</html>

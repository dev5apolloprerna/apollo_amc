Hello {{ $name }},

@if ($daysLeft > 0)
The Apollo AMC {{ $isTrial ? 'free trial' : $planName.' subscription' }} for {{ $companyName }} ends on {{ $paidThrough }} ({{ $daysLeft }} day(s) left).
@else
The Apollo AMC {{ $isTrial ? 'free trial' : $planName.' subscription' }} for {{ $companyName }} ended on {{ $paidThrough }}. Your account is now read-only; your data is safe.
@endif

Choose a plan and renew here: {{ $renewUrl }}

All prices include GST.

— Apollo AMC by Apollo Infotech

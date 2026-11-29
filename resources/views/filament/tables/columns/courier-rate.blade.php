@php([$pct, $label, $color, $sub] = \App\Support\FraudInfo::rate($getRecord()->customer_phone))
@php($bg = ['success' => '#d1fae5;color:#065f46', 'warning' => '#fef3c7;color:#92400e', 'danger' => '#fee2e2;color:#991b1b', 'gray' => '#f1f5f9;color:#475569'][$color])
<div class="ord-cell">
    <span class="cr-pill" style="background:{{ $bg }}">
        @if($pct !== null) {{ \App\Support\Bn::num($pct) }}% সফল @else {{ $label }} @endif
    </span>
    <div class="ord-sub">@if($pct !== null) {{ $label }} · @endif{{ $sub }}</div>
</div>

@php($record = $getRecord())
<div class="ord-cell">
    <div class="ord-name">{{ $record->customer_name ?: '—' }}</div>
    <div class="ord-sub">
        <a href="tel:{{ $record->customer_phone }}" onclick="event.stopPropagation()" class="ord-phone">{{ $record->customer_phone }}</a>
        @if(filled($record->customer_address)) · {{ \Illuminate\Support\Str::limit($record->customer_address, 38) }} @else · ঠিকানা অসম্পূর্ণ @endif
    </div>
</div>

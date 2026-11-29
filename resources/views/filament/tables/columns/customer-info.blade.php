@php($record = $getRecord())
<div class="ord-cell">
    <div class="ord-name">{{ $record->customer_name }}</div>
    <div class="ord-sub">
        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $record->customer_phone) }}" onclick="event.stopPropagation()" class="ord-phone">{{ $record->customer_phone }}</a>
        @if(filled($record->customer_address)) · {{ \Illuminate\Support\Str::limit($record->customer_address, 38) }} @endif
        @if($record->ip_country_code && $record->ip_country_code !== 'BD')
            <span class="ord-flag">⚠ বিদেশি IP</span>
        @endif
    </div>
</div>

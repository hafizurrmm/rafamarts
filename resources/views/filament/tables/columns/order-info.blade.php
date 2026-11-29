@php($record = $getRecord())
<div class="ord-cell">
    <div class="ord-num">{{ str_starts_with($record->order_number, 'ORD-') ? '#' . substr($record->order_number, 4) : '#' . ltrim($record->order_number, '#') }}</div>
    <div class="ord-sub">{{ \App\Support\Bn::when($record->created_at) }}</div>
</div>

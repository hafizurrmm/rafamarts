@php($record = $getRecord())
@php($items = $record->items)
<div class="ord-cell ord-prod">
    @if($items->isEmpty())
        <span class="ord-sub">—</span>
    @else
        @php($first = $items->first())
        {{ \Illuminate\Support\Str::limit($first->product_name, 32) }} × {{ \App\Support\Bn::num($first->quantity) }}
        @if($items->count() > 1)
            <span class="ord-sub">+ আরও {{ \App\Support\Bn::num($items->count() - 1) }}টি</span>
        @endif
    @endif
</div>

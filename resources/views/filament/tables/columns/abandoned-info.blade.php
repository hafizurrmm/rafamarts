@php($record = $getRecord())
<div class="ord-cell">
    <div class="ord-num">#C-{{ \App\Support\Bn::num($record->id) }}</div>
    <div class="ord-sub">{{ \App\Support\Bn::when($record->last_seen_at) }}</div>
</div>

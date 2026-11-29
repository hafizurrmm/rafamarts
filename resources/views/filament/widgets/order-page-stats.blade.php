<x-filament-widgets::widget>
    <div class="ops-grid">
        @foreach($cards as $c)
            <div class="ops-card">
                <div class="ops-lbl">{{ $c[0] }}</div>
                <div class="ops-num">{{ $c[1] }}</div>
                <div class="ops-sub">{{ $c[2] }}</div>
            </div>
        @endforeach
    </div>
</x-filament-widgets::widget>

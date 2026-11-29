<x-filament-widgets::widget>
    <style>
        .lo-grid { display: grid; gap: 12px; grid-template-columns: 2fr 2fr 1fr; }
        @media (max-width: 900px) { .lo-grid { grid-template-columns: 1fr; } }
        .lo-items { display: flex; justify-content: space-around; gap: 8px; flex-wrap: wrap; }
    </style>
    <div style="background:var(--lo-card, rgba(255,255,255,.02));border-radius:16px;padding:16px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:6px">
            <div style="font-weight:700;font-size:15px">চলমান অর্ডার এখন কোথায়</div>
            <div style="font-size:13px;opacity:.65;font-weight:600">{{ $total }}টি চলমান অর্ডার</div>
        </div>
        <div class="lo-grid">
            @foreach($groups as $g)
                @php $sum = collect($g['items'])->sum('count'); @endphp
                <div style="background:{{ $g['bg'] }};border-radius:14px;padding:14px;color:#1f2937">
                    <div style="display:flex;justify-content:space-between;align-items:center;font-weight:700;color:{{ $g['fg'] }};font-size:14px">
                        <span>{{ $g['title'] }}</span><span style="font-size:16px">{{ $sum }}</span>
                    </div>
                    <div class="lo-items" style="margin-top:12px">
                        @foreach($g['items'] as $it)
                            @php $c = 2 * 3.14159 * 34; $dash = $c * $it['pct'] / 100; @endphp
                            <div style="text-align:center;min-width:110px">
                                <div style="position:relative;width:88px;height:88px;margin:0 auto">
                                    <svg width="88" height="88" viewBox="0 0 88 88" style="transform:rotate(-90deg)">
                                        <circle cx="44" cy="44" r="34" fill="none" stroke="{{ $it['track'] }}" stroke-width="8"/>
                                        <circle cx="44" cy="44" r="34" fill="none" stroke="{{ $it['color'] }}" stroke-width="8" stroke-linecap="round" stroke-dasharray="{{ $dash }} {{ $c }}"/>
                                    </svg>
                                    <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:800">{{ $it['count'] }}</div>
                                </div>
                                <div style="font-size:12px;margin-top:6px;opacity:.8">{{ $it['label'] }}</div>
                                <div style="font-size:12px;font-weight:700;font-family:Arial,Helvetica,sans-serif">৳{{ number_format($it['amount'], 0) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>

<x-filament-panels::page>
    <div class="cr-bar">
        <label class="cr-sel">
            <span>সময়</span>
            <select wire:model.live="period">
                <option value="today">আজ</option>
                <option value="7">শেষ ৭ দিন</option>
                <option value="30">শেষ ৩০ দিন</option>
                <option value="month">এই মাস</option>
                <option value="all">সব সময়</option>
            </select>
        </label>
    </div>

    <div class="cr-cards">
        @foreach($cards as $c)
            <div class="ops-card">
                <div class="ops-lbl">{{ $c[0] }}</div>
                <div class="ops-num cr-{{ $c[3] }}">{{ $c[1] }}</div>
                <div class="ops-sub">{{ $c[2] }}</div>
            </div>
        @endforeach
    </div>

    <section class="cr-box">
        <h3>কুরিয়ার অনুযায়ী হিসাব</h3>
        <div class="cr-scroll">
            <table class="cr-table">
                <thead><tr>
                    <th>কুরিয়ার</th><th>পার্সেল</th><th>ডেলিভারি</th><th>ফেরত</th><th>চলমান</th>
                    <th>COD আদায়</th><th>কর্তন</th><th>নিট পাওনা</th><th>পেয়েছেন</th><th>স্ট্যাটাস</th><th></th>
                </tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td><b>{{ ucfirst($r['courier']) }}</b></td>
                        <td>{{ \App\Support\Bn::num($r['parcels']) }}</td>
                        <td>{{ \App\Support\Bn::num($r['delivered']) }}</td>
                        <td>{{ \App\Support\Bn::num($r['returned']) }}</td>
                        <td>{{ \App\Support\Bn::num($r['transit']) }}</td>
                        <td>{{ \App\Support\Bn::taka($r['cod']) }}</td>
                        <td>{{ \App\Support\Bn::taka($r['fee']) }}</td>
                        <td><b class="{{ $r['net'] < 0 ? 'cr-red' : '' }}">{{ $r['net'] < 0 ? '−' : '' }}{{ \App\Support\Bn::taka(abs($r['net'])) }}</b></td>
                        <td>{{ \App\Support\Bn::taka($r['received']) }}</td>
                        <td><span class="cr-pill cr-pill-{{ $r['status'][1] }}">{{ $r['status'][0] }}</span></td>
                        <td>
                            @if($r['due'] > 0.5)
                                <button type="button" class="ord-btn cr-btn" wire:click="mountAction('payment', { courier: '{{ $r['courier'] }}', amount: {{ round($r['due']) }} })">হিসাব মেলান</button>
                            @else
                                <a class="ord-btn cr-btn" href="{{ $this->detailUrl($r['courier']) }}">বিস্তারিত</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="cr-empty">এই সময়ে কুরিয়ারে পাঠানো কোনো অর্ডার নেই।</td></tr>
                @endforelse
                </tbody>
                @if(count($rows))
                <tfoot><tr>
                    <td>মোট</td>
                    <td>{{ \App\Support\Bn::num($totals['parcels']) }}</td>
                    <td>{{ \App\Support\Bn::num($totals['delivered']) }}</td>
                    <td>{{ \App\Support\Bn::num($totals['returned']) }}</td>
                    <td>{{ \App\Support\Bn::num($totals['transit']) }}</td>
                    <td>{{ \App\Support\Bn::taka($totals['cod']) }}</td>
                    <td>{{ \App\Support\Bn::taka($totals['fee']) }}</td>
                    <td>{{ $totals['net'] < 0 ? '−' : '' }}{{ \App\Support\Bn::taka(abs($totals['net'])) }}</td>
                    <td>{{ \App\Support\Bn::taka($totals['received']) }}</td>
                    <td></td><td></td>
                </tr></tfoot>
                @endif
            </table>
        </div>
    </section>

    <section class="cr-box">
        <h3>পার্সেল অনুযায়ী হিসাব</h3>
        <div class="cr-scroll">
            <table class="cr-table">
                <thead><tr>
                    <th>অর্ডার</th><th>কুরিয়ার</th><th>অবস্থা</th><th>COD</th>
                    <th>ডেলিভারি চার্জ</th><th>COD চার্জ</th><th>রিটার্ন চার্জ</th><th>নিট</th>
                </tr></thead>
                <tbody>
                @forelse($parcels as $p)
                    @php($dash = fn ($v) => $v > 0 ? \App\Support\Bn::taka($v) : '—')
                    <tr>
                        <td><b>#{{ str_starts_with($p['order']->order_number, 'ORD-') ? substr($p['order']->order_number, 4) : $p['order']->order_number }}</b></td>
                        <td>{{ ucfirst($p['courier']) }}</td>
                        <td><span class="cr-pill cr-pill-{{ $p['label'][1] }}">{{ $p['label'][0] }}</span></td>
                        <td>{{ \App\Support\Bn::taka($p['cod']) }}</td>
                        <td>{{ $dash($p['delivery']) }}</td>
                        <td>{{ $dash($p['codFee']) }}</td>
                        <td>{{ $dash($p['returnFee']) }}</td>
                        <td>
                            @if($p['net'] === null) — @else
                                <b class="{{ $p['net'] < 0 ? 'cr-red' : '' }}">{{ $p['net'] < 0 ? '−' : '' }}{{ \App\Support\Bn::taka(abs($p['net'])) }}</b>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="cr-empty">কোনো পার্সেল নেই।</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-filament-panels::page>

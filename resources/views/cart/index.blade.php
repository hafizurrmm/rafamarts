@extends('layouts.app')

@section('title', 'My Cart')

@section('content')
    <h1 class="text-2xl font-bold mb-5">আপনার কার্ট</h1>

    @if(empty($cart))
        <p class="text-gray-500">আপনার কার্টে কোনো প্রোডাক্ট নেই। <a href="{{ route('home') }}" class="brand-text underline">শপিং করুন</a></p>
    @else
        @php $subTotal = collect($cart)->sum(fn ($i) => $i['price'] * $i['quantity']); @endphp

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
            {{-- প্রোডাক্ট কার্ড (মোবাইল-ফ্রেন্ডলি; ডেস্কটপেও একই) --}}
            <div class="lg:col-span-2 space-y-3" id="cart-rows">
                @foreach($cart as $item)
                    <div class="cart-row bg-white rounded-lg shadow-sm p-3 sm:p-4" data-id="{{ $item['id'] }}" data-price="{{ $item['price'] }}">
                        <div class="flex items-center gap-3">
                            <img src="{{ $item['image'] }}" alt="" class="w-16 h-16 sm:w-20 sm:h-20 object-cover rounded shrink-0">
                            <div class="min-w-0 flex-1">
                                <div class="font-medium text-sm sm:text-base leading-snug">{{ $item['name'] }}</div>
                                <div class="text-sm text-gray-500 mt-0.5">৳{{ number_format($item['price'], 0) }}</div>
                            </div>
                            <button type="button" class="row-remove text-gray-400 hover:text-red-600 p-1 self-start" aria-label="সরান">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.35 9m-4.78 0L9.26 9m9.97-3.21c.34.05.68.11 1.02.17m-1.02-.17L18.16 19.67a2.25 2.25 0 01-2.24 2.08H8.08a2.25 2.25 0 01-2.24-2.08L4.77 5.79m14.46 0a48.1 48.1 0 00-3.48-.4m-12 .57c.34-.06.68-.12 1.02-.17m0 0a48.11 48.11 0 013.48-.4m7.5 0v-.92c0-1.18-.91-2.16-2.09-2.2a51.96 51.96 0 00-3.32 0c-1.18.04-2.09 1.02-2.09 2.2v.92m7.5 0a48.67 48.67 0 00-7.5 0"/></svg>
                            </button>
                        </div>
                        <div class="flex items-center justify-between mt-3 pt-3 border-t">
                            <div class="inline-flex items-stretch rounded overflow-hidden border">
                                <button type="button" class="q-minus brand-bg w-9 h-9 text-white text-lg font-bold leading-none" aria-label="কমান">−</button>
                                <input type="number" min="1" value="{{ $item['quantity'] }}" inputmode="numeric" class="q-input w-12 text-center border-0 focus:ring-0 focus:outline-none font-semibold">
                                <button type="button" class="q-plus brand-bg w-9 h-9 text-white text-lg font-bold leading-none" aria-label="বাড়ান">+</button>
                            </div>
                            <div class="text-sm"><span class="text-gray-500">Total:</span> <span class="font-bold row-total">৳{{ number_format($item['price'] * $item['quantity'], 0) }}</span></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="bg-white rounded-lg shadow-sm p-4 sm:p-5 lg:sticky lg:top-4">
                <div class="flex justify-between mb-2 text-base">
                    <span>Sub-Total</span>
                    <span class="font-bold" id="cart-sub">৳{{ number_format($subTotal, 0) }}</span>
                </div>
                <p class="text-gray-500 text-xs mb-4">ডেলিভারি চার্জ চেকআউট পেজে যোগ হবে।</p>
                <a href="{{ route('checkout.index') }}" class="block text-center bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded">
                    অর্ডার কনফার্ম করুন
                </a>
            </div>
        </div>

        <script>
            (function () {
                const csrf = '{{ csrf_token() }}';
                const fmt = n => Math.round(n).toLocaleString('en-US');
                const upUrl = id => '{{ url('/cart/update') }}/' + id;
                const rmUrl = id => '{{ url('/cart/remove') }}/' + id;
                const hdr = extra => Object.assign({ 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, extra || {});

                function recalc() {
                    let sub = 0;
                    document.querySelectorAll('.cart-row').forEach(row => {
                        const q = Math.max(1, parseInt(row.querySelector('.q-input').value, 10) || 1);
                        const t = parseFloat(row.dataset.price) * q;
                        row.querySelector('.row-total').textContent = '৳' + fmt(t);
                        sub += t;
                    });
                    document.getElementById('cart-sub').textContent = '৳' + fmt(sub);
                }

                document.querySelectorAll('.cart-row').forEach(row => {
                    const input = row.querySelector('.q-input');
                    const set = v => {
                        input.value = Math.max(1, v || 1);
                        recalc();
                        fetch(upUrl(row.dataset.id), {
                            method: 'PATCH', credentials: 'same-origin', headers: hdr({ 'Content-Type': 'application/json' }),
                            body: JSON.stringify({ quantity: parseInt(input.value, 10) })
                        }).catch(() => {});
                    };
                    row.querySelector('.q-minus').addEventListener('click', () => set((parseInt(input.value, 10) || 1) - 1));
                    row.querySelector('.q-plus').addEventListener('click', () => set((parseInt(input.value, 10) || 1) + 1));
                    input.addEventListener('change', () => set(parseInt(input.value, 10)));

                    row.querySelector('.row-remove').addEventListener('click', () => {
                        fetch(rmUrl(row.dataset.id), { method: 'DELETE', credentials: 'same-origin', headers: hdr() })
                            .finally(() => window.location.reload()); // হেডার/মেনুর কার্ট সংখ্যাও ঠিক হয়ে যাবে
                    });
                });
            })();
        </script>
    @endif
@endsection

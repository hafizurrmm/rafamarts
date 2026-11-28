@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    @php $acct = auth()->user()?->role === 'customer' ? auth()->user() : null; @endphp

    @php
        $subTotal = collect($cart)->sum(fn ($item) => $item['price'] * $item['quantity']);
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 md:gap-8">

        {{-- Left: customer form (matches screenshot 1) --}}
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="mb-4 text-sm">
                অর্ডারটি কনফার্ম করতে আপনার নাম, ঠিকানা, মোবাইল নাম্বার, লিখে
                <span class="text-red-600 font-semibold">অর্ডার কনফার্ম করুন</span> বাটনে ক্লিক করুন
            </p>

            @if($errors->any())
                <div class="bg-red-100 text-red-700 p-3 rounded mb-4 text-sm">
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('checkout.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-medium mb-1">আপনার নাম <span class="text-red-500">*</span></label>
                    <input type="text" name="customer_name" value="{{ old('customer_name', $acct?->name) }}" required
                           placeholder="আপনার নাম"
                           class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">আপনার মোবাইল নম্বর <span class="text-red-500">*</span></label>
                    <input type="text" name="customer_phone" value="{{ old('customer_phone', $acct?->phone) }}" required
                           placeholder="আপনার মোবাইল নম্বর"
                           class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">আপনার সম্পূর্ণ ঠিকানা (জেলা ও থানা সহ)</label>
                    <input type="text" name="customer_address" value="{{ old('customer_address', $acct?->address) }}" required
                           placeholder="আপনার সম্পূর্ণ ঠিকানা"
                           class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">আপনার মন্তব্য (ঐচ্ছিক)</label>
                    <input type="text" name="customer_note" value="{{ old('customer_note') }}"
                           placeholder="কালার, সাইজ, অর্ডার অথবা ডেলিভারি সম্পর্কে যে কোন কথা যদি থাকে!"
                           class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">কুরিয়ার চার্জ</label>
                    <div class="space-y-2">
                        <label class="flex items-center gap-3 px-4 py-3 rounded-lg cursor-pointer border has-[:checked]:bg-green-600 has-[:checked]:text-white has-[:checked]:border-green-600">
                            <input type="radio" name="delivery_zone" value="outside_dhaka" checked class="accent-green-600 w-5 h-5 shrink-0">
                            <span class="flex-1 text-sm sm:text-base">ঢাকার বাহিরে</span>
                            <span class="font-bold text-base sm:text-lg whitespace-nowrap" style="font-family:Arial,Helvetica,sans-serif">৳150</span>
                        </label>
                        <label class="flex items-center gap-3 px-4 py-3 rounded-lg cursor-pointer border bg-gray-100 has-[:checked]:bg-green-600 has-[:checked]:text-white has-[:checked]:border-green-600">
                            <input type="radio" name="delivery_zone" value="near_dhaka" class="accent-green-600 w-5 h-5 shrink-0">
                            <span class="flex-1 text-sm sm:text-base">ঢাকার পার্শ্ববর্তী</span>
                            <span class="font-bold text-base sm:text-lg whitespace-nowrap" style="font-family:Arial,Helvetica,sans-serif">৳100</span>
                        </label>
                        <label class="flex items-center gap-3 px-4 py-3 rounded-lg cursor-pointer border bg-gray-100 has-[:checked]:bg-green-600 has-[:checked]:text-white has-[:checked]:border-green-600">
                            <input type="radio" name="delivery_zone" value="inside_dhaka" class="accent-green-600 w-5 h-5 shrink-0">
                            <span class="flex-1 text-sm sm:text-base">ঢাকার ভিতরে</span>
                            <span class="font-bold text-base sm:text-lg whitespace-nowrap" style="font-family:Arial,Helvetica,sans-serif">৳80</span>
                        </label>
                    </div>
                </div>

                @php $selectedPayment = old('payment_method', array_key_first($paymentMethods)); @endphp

                @if(count($paymentMethods) > 1)
                    <div>
                        <label class="block text-sm font-medium mb-2">পেমেন্ট মেথড</label>
                        <div class="space-y-2">
                            @foreach($paymentMethods as $key => $method)
                                <label class="flex items-center justify-between px-4 py-3 rounded cursor-pointer border bg-gray-100
                                              has-[:checked]:bg-green-600 has-[:checked]:text-white">
                                    <span>{{ $method['label'] }}</span>
                                    <input type="radio" name="payment_method" value="{{ $key }}"
                                           data-label="{{ $method['label'] }}"
                                           @if($method['number']) data-number="{{ $method['number'] }}" data-type="{{ $method['type'] }}" @endif
                                           @checked($selectedPayment === $key) class="accent-green-600">
                                </label>
                            @endforeach
                        </div>

                        {{-- bKash/Nagad/Rocket বাছলে নম্বর ও TrxID এর ঘর দেখায় (JS নিচে) --}}
                        <div id="payment-box" class="hidden mt-3 border border-yellow-300 rounded p-4 bg-yellow-50 text-sm space-y-3">
                            <p>
                                আপনার <span class="font-bold" id="pay-label"></span> থেকে
                                <span class="font-bold" id="pay-type"></span> করে
                                <span class="font-bold text-red-600">৳ <span id="pay-amount"></span></span> টাকা এই নম্বরে পাঠান:
                            </p>
                            <p class="text-xl font-bold select-all" id="pay-number"></p>

                            <div>
                                <label class="block text-sm font-medium mb-1">যে নম্বর থেকে টাকা পাঠিয়েছেন <span class="text-red-500">*</span></label>
                                <input type="text" name="payment_sender_number" value="{{ old('payment_sender_number') }}"
                                       placeholder="01XXXXXXXXX"
                                       class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1">TrxID (ট্রানজেকশন আইডি) <span class="text-red-500">*</span></label>
                                <input type="text" name="payment_trx_id" value="{{ old('payment_trx_id') }}"
                                       placeholder="যেমন: 8N7A6D5EE7" autocomplete="off"
                                       class="w-full border rounded px-3 py-2 uppercase focus:outline-none focus:ring-2 focus:ring-green-500">
                                <p class="text-xs text-gray-500 mt-1">টাকা পাঠানোর পর SMS/অ্যাপে TrxID পাবেন। ঠিক না হলে অর্ডার কনফার্ম হবে না।</p>
                            </div>
                        </div>
                    </div>
                @else
                    <input type="hidden" name="payment_method" value="{{ array_key_first($paymentMethods) }}">
                @endif

                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded">
                    অর্ডার কনফার্ম করুন
                </button>
            </form>
        </div>

        {{-- Right: order summary (মোবাইল-ফ্রেন্ডলি কার্ড, পরিমাণ + / − সহ) --}}
        <div class="bg-white rounded-lg shadow-sm p-4 sm:p-6 self-start" id="order-summary">
            <h2 class="font-bold text-base mb-3">আপনার অর্ডার</h2>

            <div id="cart-rows" class="space-y-3">
                @foreach($cart as $item)
                    <div class="cart-row border rounded-lg p-3" data-id="{{ $item['id'] }}" data-price="{{ $item['price'] }}">
                        <div class="flex items-center gap-3 pb-2 border-b">
                            <img src="{{ $item['image'] }}" alt="" class="w-14 h-14 object-cover rounded shrink-0">
                            <div class="font-medium text-sm leading-snug min-w-0">{{ $item['name'] }}</div>
                        </div>
                        <div class="flex justify-between items-center py-2 text-sm border-b">
                            <span class="text-gray-500">Price</span>
                            <span class="font-semibold">{{ number_format($item['price'], 2) }} টাকা</span>
                        </div>
                        <div class="flex justify-between items-center py-2 text-sm border-b">
                            <span class="text-gray-500">Quantity</span>
                            <div class="inline-flex items-stretch rounded overflow-hidden border">
                                <button type="button" class="q-minus w-9 h-9 bg-blue-600 text-white text-lg font-bold leading-none" aria-label="কমান">−</button>
                                <input type="number" min="1" value="{{ $item['quantity'] }}" inputmode="numeric" class="q-input w-12 text-center border-0 focus:ring-0 focus:outline-none font-semibold">
                                <button type="button" class="q-plus w-9 h-9 bg-blue-600 text-white text-lg font-bold leading-none" aria-label="বাড়ান">+</button>
                            </div>
                        </div>
                        <div class="flex justify-between items-center py-2 text-sm border-b">
                            <span class="text-gray-500">Total</span>
                            <span class="font-bold row-total">{{ number_format($item['price'] * $item['quantity'], 0) }} টাকা</span>
                        </div>
                        <div class="flex justify-between items-center pt-2 text-sm">
                            <span class="text-gray-500">Remove</span>
                            <button type="button" class="row-remove text-gray-400 hover:text-red-600 p-1" aria-label="সরান">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.35 9m-4.78 0L9.26 9m9.97-3.21c.34.05.68.11 1.02.17m-1.02-.17L18.16 19.67a2.25 2.25 0 01-2.24 2.08H8.08a2.25 2.25 0 01-2.24-2.08L4.77 5.79m14.46 0a48.1 48.1 0 00-3.48-.4m-12 .57c.34-.06.68-.12 1.02-.17m0 0a48.11 48.11 0 013.48-.4m7.5 0v-.92c0-1.18-.91-2.16-2.09-2.2a51.96 51.96 0 00-3.32 0c-1.18.04-2.09 1.02-2.09 2.2v.92m7.5 0a48.67 48.67 0 00-7.5 0"/></svg>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="space-y-2 text-sm mt-4">
                <div class="flex justify-between">
                    <span>Sub-Total</span>
                    <span id="sum-sub">{{ number_format($subTotal, 0) }} টাকা</span>
                </div>
                <div class="flex justify-between">
                    <span>Delivery Charges</span>
                    <span id="delivery-charge-label">150 টাকা</span>
                </div>
                <div class="flex justify-between text-red-600 font-bold text-base border-t pt-2">
                    <span>Total Amount</span>
                    <span id="sum-total">{{ number_format($subTotal + 150, 0) }} টাকা</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        let subTotal = {{ $subTotal }};
        const charges = { outside_dhaka: 150, near_dhaka: 100, inside_dhaka: 80 };
        const fmt = n => Math.round(n).toLocaleString('en-US');
        const csrf = '{{ csrf_token() }}';
        const cartUrl = '{{ route('cart.index') }}';
        const upUrl = id => '{{ url('/cart/update') }}/' + id;
        const rmUrl = id => '{{ url('/cart/remove') }}/' + id;

        function curCharge() {
            const z = document.querySelector('input[name="delivery_zone"]:checked');
            return z ? charges[z.value] : 150;
        }

        function renderTotals() {
            const ch = curCharge();
            document.getElementById('sum-sub').innerText = fmt(subTotal) + ' টাকা';
            document.getElementById('delivery-charge-label').innerText = ch + ' টাকা';
            document.getElementById('sum-total').innerText = fmt(subTotal + ch) + ' টাকা';
            if (typeof syncPaymentBox === 'function') syncPaymentBox();
        }

        function recalcFromRows() {
            subTotal = 0;
            document.querySelectorAll('.cart-row').forEach(row => {
                const q = Math.max(1, parseInt(row.querySelector('.q-input').value, 10) || 1);
                const t = parseFloat(row.dataset.price) * q;
                row.querySelector('.row-total').innerText = fmt(t) + ' টাকা';
                subTotal += t;
            });
            renderTotals();
        }

        function saveQty(row, q) {
            fetch(upUrl(row.dataset.id), {
                method: 'PATCH', credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ quantity: q })
            }).catch(() => {});
        }

        document.querySelectorAll('.cart-row').forEach(row => {
            const input = row.querySelector('.q-input');
            const set = v => { input.value = Math.max(1, v || 1); recalcFromRows(); saveQty(row, parseInt(input.value, 10)); };
            row.querySelector('.q-minus').addEventListener('click', () => set((parseInt(input.value, 10) || 1) - 1));
            row.querySelector('.q-plus').addEventListener('click', () => set((parseInt(input.value, 10) || 1) + 1));
            input.addEventListener('change', () => set(parseInt(input.value, 10)));
            row.querySelector('.row-remove').addEventListener('click', () => {
                fetch(rmUrl(row.dataset.id), {
                    method: 'DELETE', credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                }).catch(() => {});
                row.remove();
                if (!document.querySelector('.cart-row')) { window.location.href = cartUrl; return; }
                recalcFromRows();
            });
        });

        document.querySelectorAll('input[name="delivery_zone"]').forEach(r => r.addEventListener('change', renderTotals));

        // --- bKash / Nagad / Rocket ম্যানুয়াল পেমেন্ট বক্স ---
        const payBox = document.getElementById('payment-box');

        function syncPaymentBox() {
            if (!payBox) return;

            const selected = document.querySelector('input[name="payment_method"]:checked');
            const isMobile = !!(selected && selected.dataset.number);

            payBox.classList.toggle('hidden', !isMobile);
            // লুকানো অবস্থায় ঘরগুলো disabled — COD অর্ডারে এগুলো সাবমিট বা required হবে না
            payBox.querySelectorAll('input').forEach(i => { i.disabled = !isMobile; i.required = isMobile; });

            if (!isMobile) return;

            const zone = document.querySelector('input[name="delivery_zone"]:checked');
            document.getElementById('pay-label').innerText = selected.dataset.label;
            document.getElementById('pay-type').innerText = selected.dataset.type;
            document.getElementById('pay-number').innerText = selected.dataset.number;
            document.getElementById('pay-amount').innerText = fmt(subTotal + charges[zone.value]);
        }

        document.querySelectorAll('input[name="payment_method"], input[name="delivery_zone"]')
            .forEach(r => r.addEventListener('change', syncPaymentBox));
        syncPaymentBox();

        // --- অসম্পূর্ণ চেকআউট সেভ (ফোন নম্বর দেওয়ার পর, অর্ডার না করে চলে গেলে ফলো-আপের জন্য) ---
        (function () {
            const form = document.querySelector('form[action="{{ route('checkout.store') }}"]');
            if (!form) return;
            let timer = null, last = '';

            function send() {
                const data = new FormData(form);
                const phone = (data.get('customer_phone') || '').toString().replace(/\D+/g, '');
                if (phone.length < 11) return;

                const body = new URLSearchParams();
                ['_token', 'customer_name', 'customer_phone', 'customer_address', 'delivery_zone'].forEach(k => body.append(k, data.get(k) || ''));
                const key = body.toString();
                if (key === last) return;
                last = key;

                fetch('{{ route('checkout.capture') }}', {
                    method: 'POST', body: body, keepalive: true, credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).catch(() => {});
            }

            ['customer_name', 'customer_phone', 'customer_address'].forEach(n => {
                const el = form.elements[n];
                if (el) el.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(send, 1200); });
            });
            document.querySelectorAll('input[name="delivery_zone"]').forEach(r => r.addEventListener('change', send));
            document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') send(); });
            window.addEventListener('pagehide', send);
        })();
    </script>

    @push('fb_page_events')
        fbq('track', 'InitiateCheckout', {!! json_encode([
            'content_ids' => collect($cart)->pluck('id')->map(fn ($id) => (string) $id)->values()->all(),
            'content_type' => 'product',
            'num_items' => collect($cart)->sum('quantity'),
            'value' => (float) $subTotal,
            'currency' => 'BDT',
        ]) !!}, {eventID: '{{ $fbEventId }}'});
    @endpush
@endsection

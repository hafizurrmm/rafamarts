@php($record = $getRecord())
<div class="ord-cell">
    <div class="ord-total">{{ \App\Support\Bn::taka($record->total_amount) }}</div>
    <div class="ord-sub">
        @if($record->isMobilePayment())
            {{ $record->paymentLabel() }} ({{ $record->payment_verified ? 'পরিশোধিত' : 'যাচাই বাকি' }})
        @else
            ক্যাশ অন ডেলিভারি
        @endif
    </div>
</div>

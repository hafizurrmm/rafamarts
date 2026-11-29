<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\Widget;

/** চলমান অর্ডার এখন কোথায় — আমাদের হাতে / কুরিয়ারের হাতে / ফেরতের পথে */
class LiveOrders extends Widget
{
    protected static ?int $sort = -8;

    protected static string $view = 'filament.widgets.live-orders';

    protected int | string | array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $open = ['pending', 'processing', 'on_hold'];

        $stat = function ($q) {
            return ['count' => (int) $q->count(), 'amount' => (float) $q->sum('total_amount')];
        };

        // আমাদের হাতে
        $confirmPending = $stat(Order::where('status', 'pending')->whereNull('courier_name'));
        $bookingPending = $stat(Order::whereIn('status', ['processing', 'on_hold'])->whereNull('courier_name'));

        // কুরিয়ারের হাতে (বুকিং হয়ে গেছে, এখনো চূড়ান্ত হয়নি)
        $withCourier = fn () => Order::whereIn('status', $open)->whereNotNull('courier_name');
        $pickupPending = $stat($withCourier()->where(fn ($q) => $q->whereNull('courier_status')->orWhereIn('courier_status', ['sent', 'hold'])));
        $inTransit = $stat($withCourier()->where('courier_status', 'in_transit'));

        // ফেরতের পথে
        $returning = $stat(Order::whereIn('status', $open)->whereNotNull('courier_name')->whereIn('courier_status', ['returned', 'partial_delivered', 'cancelled']));

        $total = max(1, $confirmPending['count'] + $bookingPending['count'] + $pickupPending['count'] + $inTransit['count'] + $returning['count']);
        $real = $total === 1 && ! ($confirmPending['count'] + $bookingPending['count'] + $pickupPending['count'] + $inTransit['count'] + $returning['count']) ? 0 : $total;

        $ring = fn (array $s, string $label, string $color, string $track) => $s + ['label' => $label, 'color' => $color, 'track' => $track, 'pct' => round(($s['count'] / $total) * 100)];

        return [
            'total' => $real,
            'groups' => [
                ['title' => 'আমাদের হাতে', 'bg' => '#fff7e8', 'fg' => '#a16207', 'items' => [
                    $ring($confirmPending, 'কনফার্ম বাকি', '#f59e0b', '#fde9c4'),
                    $ring($bookingPending, 'বুকিং বাকি', '#f59e0b', '#fde9c4'),
                ], 'flex' => 2],
                ['title' => 'কুরিয়ারের হাতে', 'bg' => '#eaf5fd', 'fg' => '#0369a1', 'items' => [
                    $ring($pickupPending, 'পিকআপ বাকি', '#0ea5e9', '#cde9f9'),
                    $ring($inTransit, 'পথে আছে', '#0ea5e9', '#cde9f9'),
                ], 'flex' => 2],
                ['title' => 'ফেরতের পথে', 'bg' => '#fdecec', 'fg' => '#b91c1c', 'items' => [
                    $ring($returning, 'ফেরত আসছে', '#dc2626', '#f9cdcd'),
                ], 'flex' => 1],
            ],
        ];
    }
}

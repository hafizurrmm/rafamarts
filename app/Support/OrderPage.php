<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;

/**
 * অর্ডার ও ডেলিভারির প্রতিটি পেজের (সব, পেন্ডিং, কনফার্ম, বাতিল, বুকিং বাকি, পিকআপ বাকি, পথে আছে,
 * ডেলিভারি হয়েছে, ফেরত) শিরোনাম, স্কোপ, ট্যাব ও উপরের ৪টি কার্ডের হিসাব এক জায়গায়।
 */
class OrderPage
{
    public const META = [
        'all' => ['সব অর্ডার', 'সব স্ট্যাটাসের অর্ডার এক জায়গায়', 'অর্ডার'],
        'pending' => ['পেন্ডিং অর্ডার', 'কল করে যাচাই করুন, তারপর কনফার্ম করুন', 'অর্ডার'],
        'confirm' => ['কনফার্ম অর্ডার', 'প্যাকিং করে কুরিয়ার বুকিংয়ে পাঠান', 'অর্ডার'],
        'cancelled' => ['বাতিল অর্ডার', 'বাতিলের কারণ দেখুন, সম্ভব হলে আবার চালু করুন', 'অর্ডার'],
        'booking' => ['বুকিং বাকি', 'কুরিয়ার বেছে পার্সেল বুক করুন', 'ডেলিভারি'],
        'pickup' => ['পিকআপ বাকি', 'বুক করা পার্সেল কুরিয়ারের হাতে তুলে দিন', 'ডেলিভারি'],
        'transit' => ['পথে আছে', 'পার্সেলের অবস্থান ও দেরি নজরে রাখুন', 'ডেলিভারি'],
        'delivered' => ['ডেলিভারি হয়েছে', 'সফল ডেলিভারি ও COD পেমেন্টের হিসাব মেলান', 'ডেলিভারি'],
        'returned' => ['ফেরত', 'ফেরত পার্সেল গ্রহণ করে স্টক আপডেট করুন', 'ডেলিভারি'],
    ];

    public static function title(string $key): string
    {
        return self::META[$key][0];
    }

    public static function subtitle(string $key): string
    {
        return self::META[$key][1];
    }

    public static function group(string $key): string
    {
        return self::META[$key][2];
    }

    /** পেজের মূল স্কোপ */
    public static function scope(Builder $q, string $key): Builder
    {
        return match ($key) {
            'pending' => $q->where('status', 'pending'),
            'confirm' => $q->where('status', 'processing')->whereNull('courier_name'),
            'cancelled' => $q->where('status', 'cancelled'),
            'booking' => $q->stage('booking_pending'),
            'pickup' => $q->stage('pickup_pending'),
            'transit' => $q->stage('in_transit'),
            'delivered' => $q->where(fn ($w) => $w->where('status', 'completed')->orWhere('courier_status', 'like', '%deliver%')),
            'returned' => $q->where(fn ($w) => $w->where('status', 'returned')
                ->orWhere(fn ($x) => $x->stage('returning'))),
            default => $q,
        };
    }

    /** একটি পেজের বেস কুয়েরি (ট্যাব/কার্ডের গণনার জন্য) */
    public static function base(string $key): Builder
    {
        return self::scope(Order::query(), $key);
    }

    public static function isLate(Order $o): bool
    {
        return $o->created_at && $o->created_at->lt(now()->subDays(3));
    }

    public static function isCod(Order $o): bool
    {
        return ! $o->isMobilePayment();
    }

    /** [ট্যাব কী => [লেবেল, কুয়েরি-ক্লোজার]] — প্রথমটি সবসময় "সব" */
    public static function tabs(string $key): array
    {
        $all = ['all' => ['সব', fn (Builder $query) => $query]];

        return $all + match ($key) {
            'all' => collect(Order::SOURCES)->mapWithKeys(fn ($label, $k) => [$k => [$label, fn (Builder $query) => $query->where('source', $k)]])->all(),
            'pending' => [
                'no_call' => ['কল হয়নি', fn (Builder $query) => $query->whereNull('call_status')],
                'no_answer' => ['কল ধরেনি', fn (Builder $query) => $query->where('call_status', 'no_answer')],
                'callback' => ['পরে জানাবে', fn (Builder $query) => $query->where('call_status', 'callback')],
            ],
            'confirm' => ['unpacked' => ['প্যাকিং বাকি', fn (Builder $query) => $query->whereNull('packed_at')]],
            'cancelled' => collect(Order::CANCEL_REASONS)->mapWithKeys(fn ($label, $k) => [$k => [$label, fn (Builder $query) => $query->where('cancel_reason', $k)]])->all(),
            'booking' => ['dhaka' => ['ঢাকার ভেতরে', fn (Builder $query) => $query->where('delivery_zone', 'inside_dhaka')]],
            'pickup' => ['nolabel' => ['লেবেল বাকি', fn (Builder $query) => $query->whereNull('label_printed_at')]],
            'transit' => [
                'ontime' => ['ডেলিভারিতে বের হয়েছে', fn (Builder $query) => $query->where('created_at', '>=', now()->subDays(3))],
                'late' => ['দেরি হচ্ছে', fn (Builder $query) => $query->where('created_at', '<', now()->subDays(3))],
            ],
            'delivered' => ['unsettled' => ['পেমেন্ট বাকি', fn (Builder $query) => $query->whereNull('payment_settled_at')->where(fn ($w) => $w->whereNull('payment_method')->orWhere('payment_method', 'cod'))]],
            'returned' => ['unreceived' => ['রিসিভ বাকি', fn (Builder $query) => $query->whereNull('return_received_at')]],
            default => [],
        };
    }

    /** উপরের ৪টি কার্ড: [লেবেল, মান, নিচের ছোট লেখা] */
    public static function stats(string $key): array
    {
        $b = fn () => self::base($key);
        $n = fn (Builder $q) => Bn::num($q->count());
        $sum = fn (Builder $q) => Bn::taka($q->sum('total_amount'));
        $cod = fn (Builder $q) => $q->where(fn ($w) => $w->whereNull('payment_method')->orWhere('payment_method', 'cod'));

        if ($key === 'abandoned') {
            $a = fn () => \App\Models\AbandonedCheckout::whereNull('recovered_at');

            return [
                ['ইনকমপ্লিট', Bn::num($a()->count()), 'ফলো-আপযোগ্য'],
                ['সম্ভাব্য বিক্রি', Bn::taka($a()->sum('total_amount')), Bn::num($a()->count()) . 'টি কার্ট'],
                ['যোগাযোগ বাকি', Bn::num($a()->whereNull('contacted_at')->count()), 'আজই করুন'],
                ['যোগাযোগ হয়েছে', Bn::num($a()->whereNotNull('contacted_at')->count()), 'উত্তরের অপেক্ষা'],
            ];
        }

        return match ($key) {
            'pending' => [
                ['পেন্ডিং', $n($b()), 'যাচাই বাকি'],
                ['পেন্ডিং ভ্যালু', $sum($b()), Bn::num($b()->count()) . 'টি অর্ডার'],
                ['এখনো কল হয়নি', $n($b()->whereNull('call_status')), 'আগে এগুলো দেখুন'],
                ['কল ধরেনি', $n($b()->where('call_status', 'no_answer')), 'আবার কল করুন'],
            ],
            'confirm' => [
                ['কনফার্ম', $n($b()), 'প্যাকিং বাকি ' . Bn::num($b()->whereNull('packed_at')->count())],
                ['ভ্যালু', $sum($b()), Bn::num($b()->count()) . 'টি অর্ডার'],
                ['স্টক সমস্যা', Bn::num(self::stockIssues($b())), self::stockIssues($b()) ? 'স্টক দেখে নিন' : 'সব পণ্য আছে'],
                ['অগ্রিম পেমেন্ট', $n($b()->whereIn('payment_method', Order::MOBILE_PAYMENT_METHODS)), 'বিকাশ/নগদ/ব্যাংক'],
            ],
            'cancelled' => [
                ['বাতিল', $n($b()), 'এই তালিকায়'],
                ['বাতিল ভ্যালু', $sum($b()), Bn::num($b()->count()) . 'টি অর্ডার'],
                ['দাম নিয়ে আপত্তি', $n($b()->where('cancel_reason', 'price')), 'অফার দিতে পারেন'],
                ['ডুপ্লিকেট', $n($b()->where('cancel_reason', 'duplicate')), 'একই নম্বরের পুনরাবৃত্তি'],
            ],
            'booking' => [
                ['বুকিং বাকি', $n($b()), 'বুক করার অপেক্ষায়'],
                ['COD অ্যামাউন্ট', Bn::taka($cod($b())->sum('total_amount')), 'সংগ্রহ হবে'],
                ['আনুমানিক চার্জ', Bn::taka($b()->sum('delivery_charge')), 'ডেলিভারি চার্জ'],
                ['ঠিকানা সমস্যা', $n($b()->whereRaw('length(customer_address) < 10')), 'ঠিকানা ছোট/অসম্পূর্ণ'],
            ],
            'pickup' => [
                ['পিকআপ বাকি', $n($b()), 'রেডি পার্সেল'],
                ['COD অ্যামাউন্ট', Bn::taka($cod($b())->sum('total_amount')), 'সংগ্রহ হবে'],
                ['লেবেল প্রিন্ট বাকি', $n($b()->whereNull('label_printed_at')), 'হ্যান্ডওভারের আগে'],
                ['দেরি হচ্ছে', $n($b()->where('created_at', '<', now()->subDays(2))), 'দ্রুত হ্যান্ডওভার করুন'],
            ],
            'transit' => [
                ['পথে আছে', $n($b()), 'পার্সেল'],
                ['COD অ্যামাউন্ট', Bn::taka($cod($b())->sum('total_amount')), 'আদায় বাকি'],
                ['ডেলিভারিতে বের হয়েছে', $n($b()->where('created_at', '>=', now()->subDays(3))), 'সময়ের মধ্যে আছে'],
                ['দেরি হচ্ছে', $n($b()->where('created_at', '<', now()->subDays(3))), 'কুরিয়ারে খোঁজ নিন'],
            ],
            'delivered' => [
                ['ডেলিভারি হয়েছে', $n($b()), 'এই তালিকায়'],
                ['ডেলিভারি ভ্যালু', $sum($b()), Bn::num($b()->count()) . 'টি অর্ডার'],
                ['কুরিয়ারে পাওনা', Bn::taka($cod($b())->whereNull('payment_settled_at')->sum('total_amount')), 'চার্জ বাদের আগে'],
                ['হাতে পেয়েছেন', Bn::taka($cod($b())->whereNotNull('payment_settled_at')->sum('total_amount')), 'পেমেন্ট মিলেছে'],
            ],
            'returned' => [
                ['ফেরত', $n($b()), 'এই তালিকায়'],
                ['ফেরত ভ্যালু', $sum($b()), Bn::num($b()->count()) . 'টি অর্ডার'],
                ['রিসিভ বাকি', $n($b()->whereNull('return_received_at')), 'কুরিয়ারের কাছে'],
                ['স্টকে ফেরত', $n($b()->whereNotNull('return_received_at')), 'রিসিভ হয়েছে'],
            ],
            default => [
                ['মোট অর্ডার', Bn::num(Order::count()), 'সব স্ট্যাটাস মিলিয়ে'],
                ['মোট অর্ডার ভ্যালু', Bn::taka(Order::sum('total_amount')), 'বাতিল ও ফেরতসহ'],
                ['প্রসেসিং বাকি', Bn::num(Order::whereIn('status', ['pending', 'processing'])->count()), 'পেন্ডিং ' . Bn::num(Order::where('status', 'pending')->count()) . ', কনফার্ম ' . Bn::num(Order::where('status', 'processing')->count())],
                ['ডেলিভারি চলছে', Bn::num(Order::stage('booking_pending')->count() + Order::stage('pickup_pending')->count() + Order::stage('in_transit')->count()), 'বুকিং থেকে পথে'],
            ],
        };
    }

    /** যেসব অর্ডারের কোনো আইটেমের স্টক কম */
    private static function stockIssues(Builder $q): int
    {
        return $q->whereHas('items', fn ($i) => $i->whereHas('product', fn ($p) => $p->whereColumn('products.stock', '<', 'order_items.quantity')))->count();
    }

    /** স্ট্যাটাসের বাংলা লেবেল ও রঙ (সব-অর্ডার পেজের ব্যাজ) */
    public static function statusBadge(Order $o): array
    {
        if ($o->status === 'cancelled') {
            return ['বাতিল', 'danger'];
        }
        if ($o->status === 'returned') {
            return ['ফেরত', 'danger'];
        }
        if ($o->status === 'completed' || str_contains((string) $o->courier_status, 'deliver')) {
            return ['ডেলিভারি হয়েছে', 'success'];
        }
        if (filled($o->courier_name)) {
            return match ($o->courier_status) {
                'in_transit' => ['পথে আছে', 'info'],
                'returned', 'partial_delivered', 'cancelled' => ['ফেরত আসছে', 'danger'],
                default => ['পিকআপ বাকি', 'info'],
            };
        }

        return match ($o->status) {
            'processing' => $o->packed_at ? ['বুকিং বাকি', 'info'] : ['কনফার্ম', 'info'],
            'on_hold' => ['অন হোল্ড', 'warning'],
            default => ['পেন্ডিং', 'warning'],
        };
    }
}

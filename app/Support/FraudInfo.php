<?php

namespace App\Support;

use App\Models\Blacklist;
use App\Models\Order;
use App\Services\SteadfastService;
use Illuminate\Support\Facades\Cache;

/** একটা ফোন নম্বরের ডেলিভারি/রিটার্ন হিস্ট্রি — অর্ডার লিস্টের "Courier Rate" ও Fraud Checker এর জন্য */
class FraudInfo
{
    private static array $memo = [];

    /** নিজের দোকানের হিস্ট্রি (সস্তা — প্রতি অনুরোধে একবারই) */
    public static function local(?string $phone): array
    {
        $phone = trim((string) $phone);

        return self::$memo[$phone] ??= (function () use ($phone) {
            $rows = Order::where('customer_phone', $phone)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
            $total = (int) $rows->sum();
            $completed = (int) ($rows['completed'] ?? 0);
            $cancelled = (int) (($rows['cancelled'] ?? 0) + ($rows['returned'] ?? 0));
            $finished = $completed + $cancelled;

            return [
                'total' => $total,
                'completed' => $completed,
                'cancelled' => $cancelled,
                'pending' => $total - $finished,
                'success_rate' => $finished > 0 ? (int) round($completed / $finished * 100) : null,
            ];
        })();
    }

    public static function blacklist(?string $phone): ?Blacklist
    {
        return Blacklist::where('phone_number', trim((string) $phone))->first();
    }

    /** Steadfast নেটওয়ার্ক ফ্রড স্কোর — ১০ মিনিট ক্যাশ; [data|null, error|null] */
    public static function steadfast(?string $phone): array
    {
        $service = app(SteadfastService::class);

        if (! $service->isConfigured()) {
            return [null, 'Steadfast চালু/কনফিগার করা নেই — শুধু নিজের স্টোরের হিস্ট্রি দেখানো হচ্ছে। Settings > কুরিয়ার API তে Steadfast চালু করলে নেটওয়ার্ক-ওয়াইড ফ্রড স্কোরও দেখা যাবে।'];
        }

        $phone = trim((string) $phone);
        $cached = Cache::get('fraud:sf:' . $phone);

        if (is_array($cached)) {
            return $cached;
        }

        $r = $service->checkFraud($phone);
        $out = $r['success'] ? [$r['data'], null] : [null, $r['message']];

        if ($r['success']) {
            Cache::put('fraud:sf:' . $phone, $out, now()->addMinutes(10)); // শুধু সফল উত্তর ক্যাশ হয়
        }

        return $out;
    }

    /**
     * পেন্ডিং অর্ডারে দেখানোর "কুরিয়ার রেট": Steadfast নেটওয়ার্ক ডেলিভারি রেশিও থাকলে সেটা,
     * না থাকলে নিজের দোকানের সাকসেস রেট।  [শতাংশ|null, সোর্স লেবেল, রঙ(success|warning|danger|gray), নিচের ছোট লেখা]
     */
    public static function rate(?string $phone): array
    {
        $local = self::local($phone);
        $blocked = self::blacklist($phone)?->is_active ?? false;

        [$sf] = Cache::has('fraud:sf-fail:' . trim((string) $phone)) ? [null, null] : self::steadfast($phone);

        if (! $sf && ! Cache::has('fraud:sf-fail:' . trim((string) $phone)) && app(SteadfastService::class)->isConfigured()) {
            Cache::put('fraud:sf-fail:' . trim((string) $phone), 1, now()->addMinutes(2)); // API ব্যর্থ হলে ২ মিনিট আর চেষ্টা নয়
        }

        $pct = null;
        $src = '';
        $sub = '';

        if ($sf && ($sf['delivery_ratio'] ?? null) !== null) {
            $pct = (int) round($sf['delivery_ratio']);
            $src = 'Steadfast';
            $sub = 'ক্যান্সেল ' . Bn::num((int) round($sf['cancellation_ratio'] ?? 0)) . '%';
        } elseif ($local['success_rate'] !== null) {
            $pct = $local['success_rate'];
            $src = 'নিজের স্টোর';
            $sub = Bn::num($local['completed']) . '/' . Bn::num($local['completed'] + $local['cancelled']) . ' সফল';
        }

        if ($local['total'] > 0 && $src === 'Steadfast') {
            $sub .= ' · আগে ' . Bn::num($local['total']) . 'টি অর্ডার';
        }

        $color = match (true) {
            $blocked => 'danger',
            $pct === null => 'gray',
            $pct >= 80 => 'success',
            $pct >= 60 => 'warning',
            default => 'danger',
        };

        return [$pct, $blocked ? 'ব্ল্যাকলিস্টেড' : ($src ?: 'নতুন কাস্টমার'), $color, $sub];
    }
}

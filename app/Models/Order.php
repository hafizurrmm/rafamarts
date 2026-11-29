<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number', 'user_id',
        'customer_name', 'customer_phone', 'customer_address', 'customer_note', 'customer_ip', 'ip_location', 'ip_country_code', 'ip_isp',
        'sub_total', 'delivery_charge', 'discount', 'total_amount',
        'delivery_zone', 'status', 'payment_status', 'payment_method',
        'payment_trx_id', 'payment_sender_number', 'payment_verified',
        'courier_name', 'consignment_id', 'tracking_code',
        'courier_order_id', 'courier_status', 'courier_response', 'courier_synced_at',
        'call_status', 'source', 'cancel_reason', 'packed_at', 'label_printed_at', 'return_received_at', 'payment_settled_at',
    ];

    protected $casts = [
        'sub_total' => 'decimal:2',
        'delivery_charge' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'payment_verified' => 'boolean',
        'courier_synced_at' => 'datetime',
        'packed_at' => 'datetime',
        'label_printed_at' => 'datetime',
        'return_received_at' => 'datetime',
        'payment_settled_at' => 'datetime',
    ];

    public const SOURCES = ['website' => 'ওয়েবসাইট', 'facebook' => 'ফেসবুক', 'whatsapp' => 'হোয়াটসঅ্যাপ', 'phone' => 'ফোন'];

    public const CANCEL_REASONS = ['price' => 'দাম বেশি', 'duplicate' => 'ডুপ্লিকেট', 'no_answer' => 'ফোন ধরেনি', 'wrong_address' => 'ভুল ঠিকানা', 'other' => 'অন্যান্য'];

    public const PAYMENT_LABELS = [
        'cod' => 'Cash on Delivery',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'rocket' => 'Rocket',
        'bank' => 'ব্যাংক ট্রান্সফার',
    ];

    // ম্যানুয়াল (TrxID দিয়ে যাচাই করা) মোবাইল ব্যাংকিং মেথড
    public const MOBILE_PAYMENT_METHODS = ['bkash', 'nagad', 'rocket', 'bank'];

    /**
     * চেকআউটে এই মুহূর্তে কোন কোন পেমেন্ট মেথড দেখাবে (Store Settings অনুযায়ী)।
     * [key => ['label' => ..., 'number' => ..., 'type' => ...]]
     * কিছুই চালু না থাকলে চেকআউট যেন ভেঙে না যায়, তাই COD ফলব্যাক।
     */
    public static function availablePaymentMethods(): array
    {
        $cod = ['label' => 'ক্যাশ অন ডেলিভারি (COD)', 'number' => null, 'type' => null];
        $methods = [];

        if ((bool) Setting::get('cod_enabled', true)) {
            $methods['cod'] = $cod;
        }

        foreach (self::MOBILE_PAYMENT_METHODS as $key) {
            if (! (bool) Setting::get("{$key}_enabled", false)) {
                continue;
            }

            // ব্যাংকে "নম্বর" এর জায়গায় অ্যাকাউন্টের পুরো বিবরণ (একাধিক লাইন) থাকে
            $number = trim((string) Setting::get($key === 'bank' ? 'bank_details' : "{$key}_number"));

            if ($number === '') {
                continue; // নম্বর না থাকলে কাস্টমার কোথায় টাকা পাঠাবে? তাই দেখাবো না
            }

            $methods[$key] = [
                'label' => self::PAYMENT_LABELS[$key],
                'number' => $number,
                'type' => $key === 'bank'
                    ? 'Bank Transfer'
                    : (Setting::get("{$key}_type", 'send_money') === 'payment' ? 'Payment' : 'Send Money'),
            ];
        }

        return $methods ?: ['cod' => $cod];
    }

    public function isMobilePayment(): bool
    {
        return in_array($this->payment_method, self::MOBILE_PAYMENT_METHODS, true);
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_LABELS[$this->payment_method] ?? strtoupper((string) $this->payment_method);
    }

    // Bangla-friendly delivery zone => charge map (matches the screenshot)
    public const DELIVERY_CHARGES = [
        'inside_dhaka' => 80,
        'near_dhaka' => 100,
        'outside_dhaka' => 150,
    ];

    public const STAGES = [
        'booking_pending' => 'বুকিং বাকি',
        'pickup_pending' => 'পিকআপ বাকি',
        'in_transit' => 'পথে আছে',
        'returning' => 'ফেরত আসছে',
    ];

    /** ডেলিভারির ধাপ অনুযায়ী অর্ডার (ড্যাশবোর্ডের "চলমান অর্ডার" এর একই হিসাব) */
    public function scopeStage($query, string $stage)
    {
        $open = ['pending', 'processing', 'on_hold'];

        return match ($stage) {
            'booking_pending' => $query->whereIn('status', ['processing', 'on_hold'])->whereNull('courier_name'),
            'pickup_pending' => $query->whereIn('status', $open)->whereNotNull('courier_name')
                ->where(fn ($q) => $q->whereNull('courier_status')->orWhereIn('courier_status', ['sent', 'hold'])),
            'in_transit' => $query->whereIn('status', $open)->whereNotNull('courier_name')->where('courier_status', 'in_transit'),
            'returning' => $query->whereIn('status', $open)->whereNotNull('courier_name')->whereIn('courier_status', ['returned', 'partial_delivered', 'cancelled']),
            default => $query,
        };
    }

    /** ডেলিভারি জোনের লেবেল */
    public const ZONE_LABELS = [
        'outside_dhaka' => 'ঢাকার বাহিরে',
        'near_dhaka' => 'ঢাকার পার্শ্ববর্তী',
        'inside_dhaka' => 'ঢাকার ভিতরে',
    ];

    /** সব জোন ও চার্জ (সেটিংস অনুযায়ী) — পুরনো অর্ডার/অসম্পূর্ণ চেকআউট মেলানোর জন্য */
    public static function allDeliveryCharges(): array
    {
        $out = [];
        foreach (self::DELIVERY_CHARGES as $zone => $default) {
            $v = Setting::get("delivery_{$zone}_charge");
            $out[$zone] = ($v === null || $v === '') ? $default : (float) $v;
        }

        return $out;
    }

    /** চেকআউটে যেসব জোন চালু আছে => চার্জ। সব বন্ধ থাকলে সবগুলো চালু ধরা হয় */
    public static function deliveryCharges(): array
    {
        $all = self::allDeliveryCharges();
        $on = array_filter($all, fn ($c, $zone) => (bool) Setting::get("delivery_{$zone}_enabled", true), ARRAY_FILTER_USE_BOTH);

        return $on ?: $all;
    }

    protected static function booted(): void
    {
        // ক্যাশ অন ডেলিভারি: আলাদা পেমেন্ট স্ট্যাটাস ম্যানুয়ালি না বদলে অর্ডার "completed" হলেই paid ধরা হয়।
        // (রেভিনিউ স্ট্যাটস payment_status এর উপর নির্ভর করে, তাই কলামটা ভেতরে সিঙ্ক থাকে।)
        static::saving(function (Order $order) {
            if ($order->isDirty('status') || ! $order->exists) {
                $order->payment_status = $order->status === 'completed' ? 'paid' : 'unpaid';
            }
        });

        static::creating(function (Order $order) {
            if (empty($order->order_number)) {
                $order->order_number = 'ORD-' . strtoupper(Str::random(8));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Recompute sub_total from current order items, then total_amount
     * from sub_total + delivery_charge - discount. Called automatically
     * whenever an OrderItem is saved/deleted (see OrderItem::booted()),
     * and can also be called manually after editing delivery_charge/discount.
     */
    public function recalculateTotals(): void
    {
        $subTotal = $this->items()->sum('line_total');
        $total = max(0, $subTotal + (float) $this->delivery_charge - (float) $this->discount);

        $this->updateQuietly([
            'sub_total' => $subTotal,
            'total_amount' => $total,
        ]);
    }
}

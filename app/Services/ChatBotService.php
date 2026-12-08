<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Messenger / WhatsApp এ কাস্টমারের মেসেজের উত্তর দেয় AI (Claude বা OpenAI) দিয়ে।
 * AI দাম/স্টক নিজে থেকে বলে না — টুল দিয়ে ডাটাবেস থেকে নেয়। অর্ডার সবসময় "পেন্ডিং" হয়ে ঢোকে, অ্যাডমিন যাচাই করে কনফার্ম করে।
 */
class ChatBotService
{
    private const HISTORY_LIMIT = 12;

    public static function enabled(): bool
    {
        return (bool) Setting::get('bot_enabled', false) && filled(Setting::get('bot_api_key'));
    }

    /** একটি আসা টেক্সট মেসেজ সামলানো (channel: messenger|whatsapp) */
    public static function handle(string $channel, string $externalId, string $text, ?string $name = null): void
    {
        if (! self::enabled()) {
            return;
        }

        $conv = ChatConversation::firstOrCreate(['channel' => $channel, 'external_id' => $externalId], ['customer_name' => $name]);
        $history = $conv->history ?? [];
        $history[] = ['role' => 'user', 'text' => mb_substr($text, 0, 1500)];
        $history = array_slice($history, -self::HISTORY_LIMIT);

        // মানুষ দায়িত্ব নিলে বট কিছু বলে না, শুধু মেসেজ জমা থাকে
        if ($conv->human_mode) {
            $conv->update(['history' => $history, 'last_message_at' => now()]);

            return;
        }

        try {
            $reply = self::complete($history, $conv);
        } catch (\Throwable $e) {
            report($e);
            $reply = 'দুঃখিত, এই মুহূর্তে একটু সমস্যা হচ্ছে। একজন প্রতিনিধি শীঘ্রই আপনার সাথে যোগাযোগ করবেন।';
            $conv->human_mode = true;
            self::tellAdmin("⚠️ বট উত্তর দিতে পারেনি ({$channel}: {$externalId}). মেসেজ: " . mb_substr($text, 0, 200));
        }

        $reply = trim($reply) !== '' ? trim($reply) : 'একটু বুঝিয়ে বলবেন?';
        $history[] = ['role' => 'assistant', 'text' => $reply];
        $conv->update(['history' => array_slice($history, -self::HISTORY_LIMIT), 'last_message_at' => now(), 'human_mode' => $conv->human_mode]);

        self::send($channel, $externalId, $reply);
    }

    // ───────────────────────── AI কল ─────────────────────────

    private static function system(): string
    {
        $store = Setting::get('site_name', config('shop.name'));
        $zones = collect(Order::deliveryCharges())->map(fn ($c, $z) => (Order::ZONE_LABELS[$z] ?? $z) . ': ৳' . (int) $c)->implode(', ');
        $custom = trim((string) Setting::get('bot_instructions', ''));

        return <<<TXT
আপনি "{$store}" অনলাইন দোকানের বিক্রয় সহকারী। কাস্টমার মেসেজ করে পণ্যের তথ্য জানতে ও অর্ডার দিতে চায়।
নিয়ম:
- সবসময় বাংলায়, ছোট ও ভদ্রভাবে উত্তর দিন (কাস্টমার ইংরেজি/বাংলিশে লিখলেও বাংলায় উত্তর)। ইমোজি কম।
- পণ্যের দাম, স্টক, লিংক কখনো অনুমান করবেন না — search_products টুল দিয়ে দেখে বলুন। না পেলে সৎভাবে বলুন যে পাওয়া যায়নি।
- ডেলিভারি চার্জ: {$zones}। পেমেন্ট শুধু ক্যাশ অন ডেলিভারি (কাস্টমার পণ্য হাতে পেয়ে টাকা দেবে)।
- অর্ডার নিতে এগুলো জেনে নিন: নাম, মোবাইল নম্বর, পূর্ণ ঠিকানা, কোন জোন (ঢাকার ভিতরে/পার্শ্ববর্তী/বাহিরে), কোন পণ্য কয়টা। তারপর সব তথ্য ও মোট টাকা একসাথে দেখিয়ে জিজ্ঞেস করুন "কনফার্ম করব?"। কাস্টমার স্পষ্টভাবে হ্যাঁ বললেই place_order টুল চালান, তার আগে নয়।
- অর্ডার হয়ে গেলে অর্ডার নম্বর জানান এবং বলুন আমাদের প্রতিনিধি কল করে নিশ্চিত করবেন।
- রিফান্ড, অভিযোগ, বিশেষ অনুরোধ, দাম নিয়ে দরদাম, বা আপনি নিশ্চিত নন এমন কিছু হলে handoff_to_human টুল চালিয়ে বলুন প্রতিনিধি শীঘ্রই যোগাযোগ করবেন।
- দোকানের বাইরের বিষয়ে কথা বলবেন না।
{$custom}
TXT;
    }

    private static function tools(): array
    {
        return [
            [
                'name' => 'search_products',
                'description' => 'নাম/কীওয়ার্ড দিয়ে প্রোডাক্ট খুঁজে লাইভ দাম, স্টক ও লিংক আনে। খালি query দিলে জনপ্রিয় কিছু প্রোডাক্ট দেয়।',
                'schema' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string', 'description' => 'পণ্যের নাম বা কীওয়ার্ড']], 'required' => ['query']],
            ],
            [
                'name' => 'place_order',
                'description' => 'কাস্টমার কনফার্ম করার পর অর্ডার তৈরি করে (পেন্ডিং অবস্থায়, ক্যাশ অন ডেলিভারি)।',
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'customer_name' => ['type' => 'string'],
                        'customer_phone' => ['type' => 'string', 'description' => 'বাংলাদেশি মোবাইল নম্বর, যেমন 01712345678'],
                        'customer_address' => ['type' => 'string', 'description' => 'পূর্ণ ঠিকানা'],
                        'delivery_zone' => ['type' => 'string', 'enum' => ['inside_dhaka', 'near_dhaka', 'outside_dhaka']],
                        'items' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['product_id' => ['type' => 'integer'], 'quantity' => ['type' => 'integer']], 'required' => ['product_id', 'quantity']]],
                    ],
                    'required' => ['customer_name', 'customer_phone', 'customer_address', 'delivery_zone', 'items'],
                ],
            ],
            [
                'name' => 'handoff_to_human',
                'description' => 'কথোপকথন মানুষ প্রতিনিধির কাছে হস্তান্তর করে; এরপর বট আর উত্তর দেবে না।',
                'schema' => ['type' => 'object', 'properties' => ['reason' => ['type' => 'string']], 'required' => ['reason']],
            ],
        ];
    }

    private static function complete(array $history, ChatConversation $conv): string
    {
        return Setting::get('bot_provider', 'anthropic') === 'openai'
            ? self::completeOpenAi($history, $conv)
            : self::completeAnthropic($history, $conv);
    }

    private static function completeAnthropic(array $history, ChatConversation $conv): string
    {
        $messages = array_map(fn ($m) => ['role' => $m['role'], 'content' => $m['text']], $history);
        $tools = array_map(fn ($t) => ['name' => $t['name'], 'description' => $t['description'], 'input_schema' => $t['schema']], self::tools());

        for ($round = 0; $round < 5; $round++) {
            $res = Http::withHeaders([
                'x-api-key' => Setting::get('bot_api_key'),
                'anthropic-version' => '2023-06-01',
            ])->timeout(40)->post('https://api.anthropic.com/v1/messages', [
                'model' => Setting::get('bot_model') ?: 'claude-haiku-4-5',
                'max_tokens' => 700,
                'system' => self::system(),
                'tools' => $tools,
                'messages' => $messages,
            ])->throw()->json();

            $blocks = $res['content'] ?? [];

            if (($res['stop_reason'] ?? '') !== 'tool_use') {
                return collect($blocks)->where('type', 'text')->pluck('text')->implode("\n");
            }

            $messages[] = ['role' => 'assistant', 'content' => $blocks];
            $results = [];
            foreach ($blocks as $b) {
                if (($b['type'] ?? '') === 'tool_use') {
                    $results[] = ['type' => 'tool_result', 'tool_use_id' => $b['id'], 'content' => json_encode(self::runTool($b['name'], $b['input'] ?? [], $conv), JSON_UNESCAPED_UNICODE)];
                }
            }
            $messages[] = ['role' => 'user', 'content' => $results];
        }

        return 'একটু অপেক্ষা করুন, একজন প্রতিনিধি আপনাকে সাহায্য করবেন।';
    }

    private static function completeOpenAi(array $history, ChatConversation $conv): string
    {
        $messages = [['role' => 'system', 'content' => self::system()]];
        foreach ($history as $m) {
            $messages[] = ['role' => $m['role'], 'content' => $m['text']];
        }
        $tools = array_map(fn ($t) => ['type' => 'function', 'function' => ['name' => $t['name'], 'description' => $t['description'], 'parameters' => $t['schema']]], self::tools());

        for ($round = 0; $round < 5; $round++) {
            $res = Http::withToken(Setting::get('bot_api_key'))->timeout(40)->post('https://api.openai.com/v1/chat/completions', [
                'model' => Setting::get('bot_model') ?: 'gpt-4o-mini',
                'max_tokens' => 700,
                'tools' => $tools,
                'messages' => $messages,
            ])->throw()->json();

            $msg = $res['choices'][0]['message'] ?? [];

            if (empty($msg['tool_calls'])) {
                return (string) ($msg['content'] ?? '');
            }

            $messages[] = $msg;
            foreach ($msg['tool_calls'] as $call) {
                $args = json_decode($call['function']['arguments'] ?? '{}', true) ?: [];
                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $call['id'],
                    'content' => json_encode(self::runTool($call['function']['name'], $args, $conv), JSON_UNESCAPED_UNICODE),
                ];
            }
        }

        return 'একটু অপেক্ষা করুন, একজন প্রতিনিধি আপনাকে সাহায্য করবেন।';
    }

    // ───────────────────────── টুল ─────────────────────────

    private static function runTool(string $name, array $args, ChatConversation $conv): array
    {
        try {
            return match ($name) {
                'search_products' => self::toolSearch((string) ($args['query'] ?? '')),
                'place_order' => self::toolOrder($args, $conv),
                'handoff_to_human' => self::toolHandoff((string) ($args['reason'] ?? ''), $conv),
                default => ['error' => 'অজানা টুল'],
            };
        } catch (\Throwable $e) {
            report($e);

            return ['error' => 'টুল চালাতে সমস্যা হয়েছে'];
        }
    }

    private static function toolSearch(string $query): array
    {
        $q = Product::query()->where('is_active', true);

        if (($query = trim($query)) !== '') {
            $q->where(function ($w) use ($query) {
                $w->where('name', 'like', "%{$query}%")->orWhere('sku', 'like', "%{$query}%");
                foreach (preg_split('/\s+/u', $query) as $word) {
                    if (mb_strlen($word) >= 3) {
                        $w->orWhere('name', 'like', "%{$word}%");
                    }
                }
            });
        } else {
            $q->orderByDesc('is_flash_sale');
        }

        $rows = $q->limit(6)->get()->map(fn (Product $p) => [
            'product_id' => $p->id,
            'name' => $p->name,
            'price' => (int) $p->price,
            'regular_price' => $p->compare_price ? (int) $p->compare_price : null,
            'in_stock' => $p->stock === null || $p->stock > 0,
            'stock_left' => $p->stock,
            'url' => route('products.show', $p->slug),
        ])->all();

        return $rows ? ['products' => $rows] : ['products' => [], 'note' => 'এই নামে কিছু পাওয়া যায়নি'];
    }

    private static function toolOrder(array $a, ChatConversation $conv): array
    {
        // একই কথোপকথনে ১০ মিনিটের মধ্যে ডুপ্লিকেট অর্ডার ঠেকানো
        if ($conv->last_order_id && ($last = Order::find($conv->last_order_id)) && $last->created_at->gt(now()->subMinutes(10))) {
            return ['ok' => true, 'order_number' => $last->order_number, 'total' => (int) $last->total_amount, 'note' => 'এই অর্ডার আগেই নেওয়া হয়েছে'];
        }

        $phone = preg_replace('/\D/', '', (string) ($a['customer_phone'] ?? ''));
        $phone = preg_replace('/^(?:880|0088)/', '0', $phone);
        $name = trim((string) ($a['customer_name'] ?? ''));
        $address = trim((string) ($a['customer_address'] ?? ''));
        $zones = Order::deliveryCharges();
        $zone = $a['delivery_zone'] ?? null;

        if (! preg_match('/^01[3-9]\d{8}$/', $phone)) {
            return ['error' => 'মোবাইল নম্বর সঠিক নয় (১১ ডিজিট, 01 দিয়ে শুরু)। কাস্টমারের কাছ থেকে আবার নিন।'];
        }
        if (mb_strlen($name) < 2 || mb_strlen($address) < 10) {
            return ['error' => 'নাম বা ঠিকানা অসম্পূর্ণ। পূর্ণ ঠিকানা (এলাকা, থানা, জেলা) নিন।'];
        }
        if (! isset($zones[$zone])) {
            return ['error' => 'ডেলিভারি জোন সঠিক নয়। উপলব্ধ: ' . implode(', ', array_keys($zones))];
        }
        if (\App\Models\Blacklist::where('phone_number', $phone)->where('is_active', true)->exists()) {
            self::tellAdmin("🚫 ব্ল্যাকলিস্টেড নম্বর ({$phone}) চ্যাটে অর্ডার দিতে চেয়েছে।");
            $conv->update(['human_mode' => true]);

            return ['error' => 'এই অর্ডার এখন নেওয়া যাচ্ছে না। কাস্টমারকে বলুন প্রতিনিধি যোগাযোগ করবেন।'];
        }

        $lines = [];
        $sub = 0;
        foreach (array_slice((array) ($a['items'] ?? []), 0, 10) as $it) {
            $qty = max(1, min(10, (int) ($it['quantity'] ?? 1)));
            $p = Product::where('is_active', true)->find((int) ($it['product_id'] ?? 0));
            if (! $p) {
                return ['error' => 'একটি পণ্য পাওয়া যায়নি। search_products দিয়ে আবার দেখুন।'];
            }
            if ($p->stock !== null && $p->stock < $qty) {
                return ['error' => "\"{$p->name}\" এর স্টক মাত্র {$p->stock}টি।"];
            }
            $lines[] = [$p, $qty];
            $sub += (float) $p->price * $qty; // দাম সবসময় ডাটাবেস থেকে, AI এর কথা থেকে নয়
        }
        if (! $lines) {
            return ['error' => 'কোনো পণ্য দেওয়া হয়নি।'];
        }

        $charge = (float) $zones[$zone];

        $order = DB::transaction(function () use ($conv, $name, $phone, $address, $zone, $sub, $charge, $lines) {
            $order = Order::create([
                'customer_name' => $name,
                'customer_phone' => $phone,
                'customer_address' => $address,
                'customer_note' => 'চ্যাটবট (' . $conv->channel . ') থেকে',
                'sub_total' => $sub,
                'delivery_charge' => $charge,
                'total_amount' => $sub + $charge,
                'delivery_zone' => $zone,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'payment_method' => 'cod',
                'payment_verified' => false,
                'source' => $conv->channel === 'whatsapp' ? 'whatsapp' : 'facebook',
            ]);

            foreach ($lines as [$p, $qty]) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $p->id,
                    'product_name' => $p->name,
                    'price' => $p->price,
                    'quantity' => $qty,
                    'line_total' => $p->price * $qty,
                ]);
            }

            return $order;
        });

        $conv->update(['last_order_id' => $order->id, 'customer_name' => $name]);

        try {
            $admins = User::where('role', 'admin')->get();
            if ($admins->isNotEmpty()) {
                Notification::make()
                    ->title('🤖 চ্যাটবট থেকে নতুন অর্ডার')
                    ->body($order->order_number . ' — ' . $name . ' (' . $phone . ') — ৳' . number_format($order->total_amount, 0))
                    ->icon('heroicon-o-chat-bubble-left-right')->iconColor('success')
                    ->actions([NotificationAction::make('view')->label('অর্ডার দেখুন')->button()
                        ->url(\App\Filament\Resources\OrderResource::getUrl('edit', ['record' => $order]))])
                    ->sendToDatabase($admins);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            TelegramService::notifyNewOrder($order->fresh('items'));
        } catch (\Throwable $e) {
            report($e);
        }

        return ['ok' => true, 'order_number' => $order->order_number, 'total' => (int) $order->total_amount, 'delivery_charge' => (int) $charge];
    }

    private static function toolHandoff(string $reason, ChatConversation $conv): array
    {
        $conv->update(['human_mode' => true]);
        self::tellAdmin("🙋 চ্যাটে মানুষ দরকার ({$conv->channel}" . ($conv->customer_name ? ", {$conv->customer_name}" : '') . ")\nকারণ: " . mb_substr($reason, 0, 300) . "\nঅ্যাডমিন > চ্যাট কথোপকথন থেকে দেখুন।");

        return ['ok' => true, 'note' => 'প্রতিনিধিকে জানানো হয়েছে; কাস্টমারকে বলুন শীঘ্রই যোগাযোগ করবেন।'];
    }

    // ───────────────────────── পাঠানো ─────────────────────────

    public static function send(string $channel, string $to, string $text): void
    {
        foreach (mb_str_split($text, 1800) as $chunk) {
            try {
                if ($channel === 'whatsapp') {
                    Http::withToken((string) Setting::get('wa_token'))->timeout(20)
                        ->post('https://graph.facebook.com/v21.0/' . Setting::get('wa_phone_id') . '/messages', [
                            'messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'text', 'text' => ['body' => $chunk],
                        ])->throw();
                } else {
                    Http::timeout(20)->post('https://graph.facebook.com/v21.0/me/messages?access_token=' . urlencode((string) Setting::get('fb_page_token')), [
                        'recipient' => ['id' => $to], 'messaging_type' => 'RESPONSE', 'message' => ['text' => $chunk],
                    ])->throw();
                }
            } catch (\Throwable $e) {
                Log::warning('chatbot send failed: ' . $e->getMessage());
            }
        }
    }

    private static function tellAdmin(string $text): void
    {
        try {
            if (Setting::get('telegram_enabled') && ($t = Setting::get('telegram_bot_token')) && ($c = Setting::get('telegram_chat_id'))) {
                Http::timeout(10)->post("https://api.telegram.org/bot{$t}/sendMessage", ['chat_id' => $c, 'text' => $text]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

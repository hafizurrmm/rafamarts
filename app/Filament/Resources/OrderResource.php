<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers\ItemsRelationManager;
use App\Models\Blacklist;
use App\Models\Order;
use App\Models\Setting;
use App\Services\BahokService;
use App\Services\PathaoService;
use App\Services\RedXService;
use App\Services\SteadfastService;
use App\Support\Bn;
use App\Support\FraudInfo;
use App\Support\OrderPage;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationLabel = 'অর্ডার';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?int $navigationSort = 2;

    public const STATUS_OPTIONS = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'on_hold' => 'On Hold',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'returned' => 'Returned',
    ];

    public const COURIER_STATUS_OPTIONS = [
        'sent' => 'Sent to courier',
        'in_transit' => 'In transit',
        'delivered' => 'Delivered',
        'partial_delivered' => 'Partial delivered',
        'returned' => 'Returned',
        'hold' => 'On hold',
        'cancelled' => 'Cancelled',
    ];

    /**
     * Live-updates the (disabled, display-only) total_amount field in the form
     * as delivery_charge/discount change, using the record's existing sub_total.
     * The actual persisted value is recomputed again in EditOrder::mutateFormDataBeforeSave().
     */
    protected static function recalculateTotalPreview(callable $set, callable $get, ?Order $record): void
    {
        $subTotal = (float) ($record?->sub_total ?? 0);
        $delivery = (float) ($get('delivery_charge') ?? 0);
        $discount = (float) ($get('discount') ?? 0);

        $set('total_amount', max(0, $subTotal + $delivery - $discount));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Placeholder::make('fraud_alert')
                ->label('')
                ->content(function (?Order $record) {
                    if (!$record || !Setting::get('fraud_alert_high_return', true)) {
                        return null;
                    }

                    $entry = Blacklist::where('phone_number', $record->customer_phone)->first();

                    if (!$entry || $entry->return_count < 1) {
                        return null;
                    }

                    return "⚠️ সতর্কতা: এই কাস্টমারের ({$entry->phone_number}) পূর্ববর্তী রিটার্ন হিস্ট্রি আছে — {$entry->return_count} বার। কারণ: " . ($entry->reason ?? 'উল্লেখ নেই');
                })
                ->visible(fn (?Order $record) => $record && Blacklist::where('phone_number', $record->customer_phone)->where('return_count', '>=', 1)->exists())
                ->extraAttributes(['class' => 'text-danger-600 font-semibold']),

            // Live own-store delivery-success rate for this customer — computed fresh
            // from Order history every time the edit page opens (cheap, indexed query,
            // see customer_phone index in the performance migration). The deeper
            // network-wide Steadfast check lives on the separate Fraud Checker page
            // (Settings > Fraud Checker) rather than here, since that's an external
            // API call best kept on-demand instead of on every single order page load.
            Forms\Components\Placeholder::make('fraud_history')
                ->label('')
                ->content(function (?Order $record) {
                    if (!$record) {
                        return null;
                    }

                    $orders = Order::where('customer_phone', $record->customer_phone)
                        ->where('id', '!=', $record->id)
                        ->get();

                    $total = $orders->count();

                    if ($total === 0) {
                        return 'ℹ️ এই নম্বর থেকে এটাই প্রথম অর্ডার।';
                    }

                    $completed = $orders->where('status', 'completed')->count();
                    $cancelled = $orders->whereIn('status', ['cancelled', 'returned'])->count();
                    $finished = $completed + $cancelled;
                    $rate = $finished > 0 ? (int) round($completed / $finished * 100) : null;

                    $rateText = $rate !== null ? "{$rate}% সাকসেস রেট" : 'এখনো কোনো অর্ডার সম্পন্ন/ক্যান্সেল হয়নি';

                    return "📊 এই নম্বরের আগের {$total}টা অর্ডার — {$completed}টা ডেলিভারি সম্পন্ন, {$cancelled}টা ক্যান্সেল ({$rateText})। সম্পূর্ণ নেটওয়ার্ক-ওয়াইড ফ্রড চেকের জন্য Settings > Fraud Checker ব্যবহার করুন।";
                })
                ->visible(fn (?Order $record) => $record !== null)
                ->extraAttributes(['class' => 'text-gray-600 text-sm']),

            Forms\Components\Section::make('Customer Info')->schema([
                Forms\Components\TextInput::make('order_number')->disabled(),
                Forms\Components\TextInput::make('customer_name')->required(),
                Forms\Components\TextInput::make('customer_phone')->required(),
                Forms\Components\Textarea::make('customer_address')->required()->columnSpanFull(),
                Forms\Components\Textarea::make('customer_note')->columnSpanFull(),
                Forms\Components\TextInput::make('customer_ip')->label('Customer IP')->disabled()->dehydrated(false),
                Forms\Components\TextInput::make('ip_location')->label('IP লোকেশন')->disabled()->dehydrated(false)
                    ->helperText(fn (?Order $record) => $record?->ip_country_code && $record->ip_country_code !== 'BD' ? '⚠ বাংলাদেশের বাইরের IP — সতর্ক থাকুন' : null),
            ])->columns(2),

            Forms\Components\Section::make('Order Status')->schema([
                Forms\Components\Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'processing' => 'Processing',
                        'on_hold' => 'On Hold',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                        'returned' => 'Returned',
                    ])
                    ->required(),

                Forms\Components\TextInput::make('sub_total')
                    ->numeric()->prefix('৳')
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('অর্ডার আইটেম থেকে অটো-ক্যালকুলেট হয়'),

                Forms\Components\TextInput::make('delivery_charge')
                    ->numeric()->prefix('৳')
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn ($state, callable $set, callable $get, ?Order $record) =>
                        static::recalculateTotalPreview($set, $get, $record)
                    ),

                Forms\Components\TextInput::make('discount')
                    ->label('ডিসকাউন্ট')
                    ->numeric()->prefix('৳')
                    ->default(0)
                    ->live()
                    ->afterStateUpdated(fn ($state, callable $set, callable $get, ?Order $record) =>
                        static::recalculateTotalPreview($set, $get, $record)
                    ),

                Forms\Components\TextInput::make('total_amount')
                    ->numeric()->prefix('৳')
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Sub-Total + Delivery − Discount'),
            ])->columns(3),

            // bKash/Nagad/Rocket ম্যানুয়াল পেমেন্ট — শুধু মোবাইল পেমেন্টের অর্ডারে দেখায়
            Forms\Components\Section::make('Payment Info')
                ->schema([
                    Forms\Components\Placeholder::make('payment_method_label')
                        ->label('পেমেন্ট মেথড')
                        ->content(fn (?Order $record) => $record?->paymentLabel() ?? '—'),
                    Forms\Components\TextInput::make('payment_trx_id')->label('TrxID')->disabled()->dehydrated(false),
                    Forms\Components\TextInput::make('payment_sender_number')->label('প্রেরকের নম্বর')->disabled()->dehydrated(false),
                    Forms\Components\Toggle::make('payment_verified')
                        ->label('পেমেন্ট যাচাই হয়েছে')
                        ->inline(false)
                        ->helperText('bKash/Nagad/Rocket অ্যাপে TrxID ও টাকার পরিমাণ মিলিয়ে অন করুন। যাচাইয়ের আগে কুরিয়ারে পাঠাবেন না।'),
                ])
                ->columns(4)
                ->visible(fn (?Order $record) => $record?->isMobilePayment() ?? false),

            Forms\Components\Section::make('Courier Info')
                ->schema([
                    Forms\Components\Select::make('courier_name')
                        ->label('কুরিয়ার সিলেক্ট করুন')
                        ->options([
                            'steadfast' => 'Steadfast',
                            'pathao' => 'Pathao',
                            'redx' => 'RedX',
                            'bahok' => 'Bahok',
                        ])
                        ->placeholder('কোনোটি নয়')
                        ->live(),

                    Forms\Components\TextInput::make('consignment_id')->label('Consignment ID')->disabled(),
                    Forms\Components\TextInput::make('tracking_code')->label('Tracking Code')->disabled(),
                    Forms\Components\TextInput::make('courier_status')->label('Courier Status')->disabled(),
                ])
                ->columns(4),
        ]);
    }

    public static function pageKey(): string
    {
        return 'all';
    }

    public static function getEloquentQuery(): Builder
    {
        return OrderPage::scope(parent::getEloquentQuery(), static::pageKey());
    }

    public static function courierService(?string $courier): object
    {
        return match ($courier) {
            'pathao' => app(PathaoService::class),
            'redx' => app(RedXService::class),
            'bahok' => app(BahokService::class),
            default => app(SteadfastService::class),
        };
    }

    public static function defaultCourier(): ?string
    {
        return collect(['steadfast', 'pathao', 'redx', 'bahok'])->first(fn ($c) => (bool) Setting::get($c . '_enabled', false));
    }

    public static function csvResponse(\Illuminate\Support\Collection $records)
    {
        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel এ বাংলা ঠিকমতো দেখাতে
            fputcsv($out, ['Order', 'Date', 'Customer', 'Phone', 'Address', 'Total', 'Payment', 'Status', 'Courier', 'Courier Status', 'Consignment']);
            foreach ($records as $o) {
                fputcsv($out, [
                    $o->order_number, $o->created_at?->format('Y-m-d H:i'), $o->customer_name, $o->customer_phone,
                    $o->customer_address, $o->total_amount, $o->paymentLabel(), $o->status,
                    $o->courier_name, $o->courier_status, $o->consignment_id,
                ]);
            }
            fclose($out);
        }, 'orders-' . now()->format('Ymd-His') . '.csv');
    }

    /** একটি অর্ডার কুরিয়ারে বুক করে; সফল হলে true */
    public static function bookOne(Order $order, string $courier): bool
    {
        if (filled($order->consignment_id) || filled($order->courier_order_id)) {
            Notification::make()->title('এই অর্ডার আগেই কুরিয়ারে পাঠানো হয়েছে')->warning()->send();

            return false;
        }

        $result = static::courierService($courier)->createOrder($order);

        Notification::make()
            ->title($result['success'] ? ucfirst($courier) . ' এ বুক হয়েছে' : ($result['message'] ?? 'বুকিং ব্যর্থ'))
            ->color($result['success'] ? 'success' : 'danger')
            ->send();

        return (bool) $result['success'];
    }

    protected static function pageColumns(string $key): array
    {
        $cols = [
            Tables\Columns\ViewColumn::make('order_info')
                ->label('অর্ডার')
                ->view('filament.tables.columns.order-info')
                ->searchable(['order_number'])
                ->sortable(['created_at'])
                ->extraCellAttributes(['class' => 'c-order']),
            Tables\Columns\ViewColumn::make('customer_info')
                ->label('কাস্টমার')
                ->view('filament.tables.columns.customer-info')
                ->searchable(['customer_name', 'customer_phone', 'customer_address', 'customer_ip', 'payment_trx_id'])
                ->extraCellAttributes(['class' => 'c-customer']),
            Tables\Columns\ViewColumn::make('product_info')
                ->label('পণ্য')
                ->view('filament.tables.columns.order-product')
                ->extraCellAttributes(['class' => 'c-product']),
            Tables\Columns\ViewColumn::make('total_info')
                ->label('মোট')
                ->view('filament.tables.columns.order-total')
                ->sortable(['total_amount'])
                ->extraCellAttributes(['class' => 'c-total']),
        ];

        $badge = fn (string $name, string $label, \Closure $state, \Closure $color) => Tables\Columns\TextColumn::make($name)
            ->label($label)->badge()->state($state)->color($color)->extraCellAttributes(['class' => 'c-status']);
        $text = fn (string $name, string $label, \Closure $state) => Tables\Columns\TextColumn::make($name)
            ->label($label)->state($state)->extraCellAttributes(['class' => 'c-extra']);
        $courierText = fn (Order $o) => $o->courier_name ? ucfirst($o->courier_name) : '—';

        return array_merge($cols, match ($key) {
            'pending' => [
                $badge('call_badge', 'কল স্ট্যাটাস',
                    fn (Order $o) => match ($o->call_status) { 'no_answer' => 'কল ধরেনি', 'callback' => 'পরে জানাবে', default => 'কল হয়নি' },
                    fn (Order $o) => match ($o->call_status) { 'no_answer' => 'danger', 'callback' => 'info', default => 'warning' }),
                $text('history', 'কাস্টমার হিস্ট্রি', fn (Order $o) => ($o->prior_orders ?? 0) > 0 ? 'আগে ' . Bn::num($o->prior_orders) . 'টি অর্ডার' : 'নতুন কাস্টমার'),
            ],
            'confirm' => [
                $badge('pack_badge', 'প্যাকিং', fn (Order $o) => $o->packed_at ? 'প্যাক হয়েছে' : 'প্যাকিং বাকি', fn (Order $o) => $o->packed_at ? 'success' : 'warning'),
                $text('confirmed_at', 'কনফার্ম করেছেন', fn (Order $o) => Bn::when($o->updated_at)),
            ],
            'cancelled' => [
                $badge('reason_badge', 'বাতিলের কারণ', fn (Order $o) => Order::CANCEL_REASONS[$o->cancel_reason] ?? 'কারণ উল্লেখ নেই', fn (Order $o) => $o->cancel_reason === 'duplicate' ? 'info' : 'danger'),
                $text('cancelled_at', 'বাতিলের সময়', fn (Order $o) => Bn::when($o->updated_at)),
            ],
            'booking' => [
                $badge('courier_badge', 'কুরিয়ার', fn (Order $o) => $o->courier_name ? ucfirst($o->courier_name) : 'বাছাই করুন', fn (Order $o) => $o->courier_name ? 'info' : 'warning'),
                $text('charge_info', 'জোন ও চার্জ', fn (Order $o) => (Order::ZONE_LABELS[$o->delivery_zone] ?? '—') . ' · ' . Bn::taka($o->delivery_charge)),
            ],
            'pickup' => [
                $badge('courier_badge', 'কুরিয়ার', fn (Order $o) => $courierText($o), fn () => 'info'),
                $text('track_id', 'ট্র্যাকিং আইডি', fn (Order $o) => $o->tracking_code ?: ($o->consignment_id ?: '—')),
            ],
            'transit' => [
                $badge('transit_badge', 'বর্তমান অবস্থা', fn (Order $o) => OrderPage::isLate($o) ? 'দেরি হচ্ছে' : 'ডেলিভারিতে বের হয়েছে', fn (Order $o) => OrderPage::isLate($o) ? 'danger' : 'success'),
                $text('courier_text', 'কুরিয়ার', fn (Order $o) => $courierText($o)),
            ],
            'delivered' => [
                $badge('cod_badge', 'COD পেমেন্ট',
                    fn (Order $o) => ! OrderPage::isCod($o) ? 'পরিশোধিত' : ($o->payment_settled_at ? 'পেমেন্ট পেয়েছি' : 'পেমেন্ট বাকি'),
                    fn (Order $o) => (! OrderPage::isCod($o) || $o->payment_settled_at) ? 'success' : 'warning'),
                $text('courier_text', 'কুরিয়ার', fn (Order $o) => $courierText($o)),
            ],
            'returned' => [
                $badge('reason_badge', 'ফেরতের কারণ', fn (Order $o) => Order::CANCEL_REASONS[$o->cancel_reason] ?? 'কারণ উল্লেখ নেই', fn () => 'danger'),
                $text('parcel_state', 'পার্সেল অবস্থা', fn (Order $o) => $o->return_received_at ? 'রিসিভ হয়েছে' : 'রিসিভ বাকি'),
            ],
            default => [
                $badge('status_badge', 'স্ট্যাটাস', fn (Order $o) => OrderPage::statusBadge($o)[0], fn (Order $o) => OrderPage::statusBadge($o)[1]),
                $text('source_text', 'সোর্স', fn (Order $o) => Order::SOURCES[$o->source] ?? 'ওয়েবসাইট'),
            ],
        });
    }

    protected static function pageActions(string $key): array
    {
        $btn = fn (Tables\Actions\Action $a) => $a->button()->color('gray')->extraAttributes(['class' => 'ord-btn']);

        $detail = Tables\Actions\EditAction::make()->label('বিস্তারিত')->icon(null)->button()->color('gray')->extraAttributes(['class' => 'ord-btn']);

        $call = $btn(Tables\Actions\Action::make('call')->label('কল করুন')
            ->url(fn (Order $r) => 'tel:' . preg_replace('/[^0-9+]/', '', (string) $r->customer_phone)));

        $verify = $btn(Tables\Actions\Action::make('verify')->label('যাচাই করুন')
            ->modalHeading(fn (Order $r) => 'যাচাই — ' . $r->order_number)
            ->form([
                Forms\Components\Select::make('result')->label('কলের ফলাফল')->required()->live()->options([
                    'confirm' => 'কনফার্ম করুন', 'no_answer' => 'কল ধরেনি', 'callback' => 'পরে জানাবে', 'cancel' => 'বাতিল করুন',
                ]),
                Forms\Components\Select::make('reason')->label('বাতিলের কারণ')->options(Order::CANCEL_REASONS)
                    ->visible(fn (\Filament\Forms\Get $get) => $get('result') === 'cancel')
                    ->required(fn (\Filament\Forms\Get $get) => $get('result') === 'cancel'),
            ])
            ->action(function (Order $r, array $data) {
                match ($data['result']) {
                    'confirm' => $r->update(['status' => 'processing', 'call_status' => null]),
                    'cancel' => $r->update(['status' => 'cancelled', 'cancel_reason' => $data['reason']]),
                    default => $r->update(['call_status' => $data['result']]),
                };
                Notification::make()->title('আপডেট হয়েছে')->success()->send();
            }));

        $pack = $btn(Tables\Actions\Action::make('pack')->label('প্যাক সম্পন্ন')
            ->visible(fn (Order $r) => $r->packed_at === null)
            ->action(fn (Order $r) => $r->update(['packed_at' => now()])));

        $book = $btn(Tables\Actions\Action::make('book')->label('বুক করুন')
            ->visible(fn (Order $r) => blank($r->courier_order_id) && blank($r->consignment_id))
            ->modalHeading('কোন কুরিয়ারে বুক করবেন?')
            ->form([Forms\Components\Select::make('courier')->label('কুরিয়ার')->required()
                ->options(['steadfast' => 'Steadfast', 'pathao' => 'Pathao', 'redx' => 'RedX', 'bahok' => 'Bahok'])
                ->default(fn (Order $r) => $r->courier_name ?: static::defaultCourier())])
            ->action(fn (Order $r, array $data) => static::bookOne($r, $data['courier'])));

        $handover = $btn(Tables\Actions\Action::make('handover')->label('হ্যান্ডওভার')->requiresConfirmation()
            ->modalDescription('পার্সেল কুরিয়ারের হাতে তুলে দিয়েছেন?')
            ->action(function (Order $r) {
                $r->update(['courier_status' => 'in_transit', 'label_printed_at' => $r->label_printed_at ?? now()]);
                Notification::make()->title('পথে আছে তালিকায় গেছে')->success()->send();
            }));

        $track = $btn(Tables\Actions\Action::make('track')->label('ট্র্যাক করুন')
            ->action(function (Order $r) {
                if (blank($r->courier_name)) {
                    Notification::make()->title('কুরিয়ার সেট করা নেই')->warning()->send();

                    return;
                }
                static::courierService($r->courier_name)->checkStatus($r);
                Notification::make()->title('কুরিয়ার স্ট্যাটাস: ' . ($r->fresh()->courier_status ?: 'অজানা'))->info()->send();
            }));

        $invoice = $btn(Tables\Actions\Action::make('invoice')->label('ইনভয়েস')
            ->url(fn (Order $r) => route('admin.orders.invoice.view', $r), shouldOpenInNewTab: true));

        $settle = $btn(Tables\Actions\Action::make('settle')->label('পেমেন্ট পেয়েছি')
            ->visible(fn (Order $r) => OrderPage::isCod($r) && $r->payment_settled_at === null)
            ->requiresConfirmation()
            ->action(fn (Order $r) => $r->update(['payment_settled_at' => now()])));

        $reopen = $btn(Tables\Actions\Action::make('reopen')->label('আবার চালু')->requiresConfirmation()
            ->action(function (Order $r) {
                $r->update(['status' => 'pending', 'cancel_reason' => null, 'call_status' => null]);
                Notification::make()->title('পেন্ডিং অর্ডারে ফিরেছে')->success()->send();
            }));

        $receive = $btn(Tables\Actions\Action::make('receive')->label('রিসিভ করুন')
            ->visible(fn (Order $r) => $r->return_received_at === null)
            ->requiresConfirmation()->modalDescription('ফেরত পার্সেল হাতে পেয়েছেন?')
            ->action(function (Order $r) {
                $r->update(['status' => 'returned', 'return_received_at' => now()]);
                Notification::make()->title('রিসিভ হয়েছে')->success()->send();
            }));

        $primary = match ($key) {
            'pending' => [$call, $verify],
            'confirm' => [$pack, $book],
            'cancelled' => [$reopen],
            'booking' => [$book],
            'pickup' => [$handover],
            'transit' => [$track],
            'delivered' => [$settle, $invoice],
            'returned' => [$receive],
            default => [$detail],
        };

        $menu = Tables\Actions\ActionGroup::make(array_filter([
            $key === 'all' ? null : Tables\Actions\EditAction::make('edit_more')->label('বিস্তারিত / এডিট'),
            Tables\Actions\Action::make('fraud_details')
                ->label('ফ্রড চেক')->icon('heroicon-o-shield-check')
                ->modalHeading(fn (Order $record) => 'কাস্টমার যাচাই — ' . $record->customer_phone)
                ->modalContent(function (Order $record) {
                    [$steadfastData, $steadfastError] = FraudInfo::steadfast($record->customer_phone);

                    return view('filament.modals.fraud-details', [
                        'localStats' => FraudInfo::local($record->customer_phone),
                        'blacklistEntry' => FraudInfo::blacklist($record->customer_phone),
                        'steadfastData' => $steadfastData,
                        'steadfastError' => $steadfastError,
                    ]);
                })
                ->modalWidth('4xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('বন্ধ করুন'),
            Tables\Actions\Action::make('verify_payment')
                ->label('পেমেন্ট যাচাই হয়েছে')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (Order $record) => $record->isMobilePayment() && ! $record->payment_verified)
                ->requiresConfirmation()
                ->modalHeading('পেমেন্ট যাচাই করুন')
                ->modalDescription(fn (Order $record) => "{$record->paymentLabel()} — TrxID: {$record->payment_trx_id}, প্রেরক: {$record->payment_sender_number}, পরিমাণ: ৳" . number_format((float) $record->total_amount, 0) . '। অ্যাপে মিলিয়ে দেখেছেন?')
                ->action(function (Order $record) {
                    $record->update(['payment_verified' => true]);

                    Notification::make()->title('পেমেন্ট যাচাই হয়েছে')->success()->send();
                }),

            Tables\Actions\Action::make('block_customer')->label(fn (Order $record) => Blacklist::isBlocked((string) $record->customer_phone) ? 'আনব্লক' : 'ব্লক করুন')
                // ব্লক না থাকলে লাল "ব্লক" আইকন; ব্লক থাকলে সবুজ "আনব্লক" (খোলা তালা) আইকন
                ->icon(fn (Order $record) => Blacklist::isBlocked((string) $record->customer_phone) ? 'heroicon-o-lock-open' : 'heroicon-o-no-symbol')
                
                ->color(fn (Order $record) => Blacklist::isBlocked((string) $record->customer_phone) ? 'success' : 'danger')
                ->tooltip(fn (Order $record) => Blacklist::isBlocked((string) $record->customer_phone) ? 'ব্লক করা আছে — আনব্লক করুন' : 'কাস্টমার ব্লক করুন')
                ->requiresConfirmation()
                ->modalHeading(fn (Order $record) => Blacklist::isBlocked((string) $record->customer_phone) ? 'কাস্টমার আনব্লক করবেন?' : 'কাস্টমার ব্লক করবেন?')
                ->modalDescription(fn (Order $record) => $record->customer_phone . ' — ব্লক করলে এই নম্বর ব্ল্যাকলিস্টে যাবে।')
                ->action(function (Order $record) {
                    $phone = (string) $record->customer_phone;
                    $entry = Blacklist::where('phone_number', $phone)->first();

                    if ($entry && $entry->is_active) {
                        $entry->update(['is_active' => false]);
                        Notification::make()->title('আনব্লক করা হয়েছে')->success()->send();

                        return;
                    }

                    Blacklist::updateOrCreate(
                        ['phone_number' => $phone],
                        ['name' => $record->customer_name, 'reason' => 'অর্ডার লিস্ট থেকে ব্লক ('. $record->order_number .')', 'is_active' => true]
                    );
                    Notification::make()->title('কাস্টমার ব্লক করা হয়েছে')->warning()->send();
                }),

            in_array($key, ['delivered']) ? null : Tables\Actions\Action::make('invoice_more')->label('ইনভয়েস')->icon('heroicon-o-document-text')
                ->url(fn (Order $r) => route('admin.orders.invoice.view', $r), shouldOpenInNewTab: true),
            Tables\Actions\DeleteAction::make(),
        ]));

        return [...$primary, $menu];
    }

    public static function table(Table $table): Table
    {
        $key = static::pageKey();

        return $table
        // আইটেম/প্রোডাক্ট ছবি eager-load (N+1 এড়াতে) + এই নম্বরের আগের অর্ডার সংখ্যা ("New Customer" ব্যাজের জন্য)
        ->modifyQueryUsing(fn ($query) => $query
            ->with('items.product')
            ->addSelect([
                'orders.*',
                'prior_orders' => \App\Models\Order::query()
                    ->from('orders as o2')
                    ->selectRaw('count(*)')
                    ->whereColumn('o2.customer_phone', 'orders.customer_phone')
                    ->whereColumn('o2.id', '<', 'orders.id'),
            ])
        )
        ->columns(static::pageColumns($key))
        ->defaultSort('created_at', 'desc')
        ->searchPlaceholder('অর্ডার নম্বর, নাম বা ফোন দিয়ে খুঁজুন')
        ->filters(array_filter([
            $key === 'all' ? Tables\Filters\SelectFilter::make('status')->label('স্ট্যাটাস')->placeholder('সব স্ট্যাটাস')->options(self::STATUS_OPTIONS) : null,
            Tables\Filters\SelectFilter::make('period')->label('সময়')->placeholder('সব সময়')
                ->options(['today' => 'আজ', '7' => 'শেষ ৭ দিন', '30' => 'শেষ ৩০ দিন', 'month' => 'এই মাস'])
                ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                    'today' => $query->whereDate('orders.created_at', today()),
                    '7' => $query->where('orders.created_at', '>=', now()->subDays(7)),
                    '30' => $query->where('orders.created_at', '>=', now()->subDays(30)),
                    'month' => $query->where('orders.created_at', '>=', now()->startOfMonth()),
                    default => $query,
                }),
            Tables\Filters\SelectFilter::make('courier_name')->label('কুরিয়ার')->placeholder('সব কুরিয়ার')
                ->options(['steadfast' => 'Steadfast', 'pathao' => 'Pathao', 'redx' => 'RedX', 'bahok' => 'Bahok']),
        ]), layout: \Filament\Tables\Enums\FiltersLayout::AboveContent)
        ->actions(static::pageActions($key))
        ->bulkActions([
            // অর্ডার সিলেক্ট করলে উপরে এই অ্যাকশনগুলো আসে
            Tables\Actions\BulkAction::make('bulk_status')
                ->label('অর্ডার স্ট্যাটাস আপডেট')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->form([
                    Forms\Components\Select::make('status')
                        ->label('নতুন স্ট্যাটাস')
                        ->options(self::STATUS_OPTIONS)
                        ->required(),
                ])
                ->action(function (\Illuminate\Support\Collection $records, array $data) {
                    // একে একে save() — যাতে অর্ডার মডেলের observer/ইভেন্ট (নোটিফিকেশন ইত্যাদি) চলে
                    $records->each(fn (Order $o) => $o->update(['status' => $data['status']]));

                    Notification::make()->title($records->count() . 'টি অর্ডারের স্ট্যাটাস আপডেট হয়েছে')->success()->send();
                })
                ->deselectRecordsAfterCompletion(),

            Tables\Actions\BulkAction::make('bulk_courier_status')
                ->label('কুরিয়ার স্ট্যাটাস আপডেট')
                ->icon('heroicon-o-truck')
                ->color('info')
                ->form([
                    Forms\Components\Select::make('courier_status')
                        ->label('কুরিয়ার স্ট্যাটাস')
                        ->options(self::COURIER_STATUS_OPTIONS)
                        ->required(),
                ])
                ->action(function (\Illuminate\Support\Collection $records, array $data) {
                    $records->each(fn (Order $o) => $o->update(['courier_status' => $data['courier_status']]));

                    Notification::make()->title($records->count() . 'টি অর্ডারের কুরিয়ার স্ট্যাটাস আপডেট হয়েছে')->success()->send();
                })
                ->deselectRecordsAfterCompletion(),

            Tables\Actions\BulkAction::make('bulk_send_courier')
                ->label('কুরিয়ারে পাঠান')
                ->icon('heroicon-o-truck')
                ->color('info')
                ->modalHeading('কোন কুরিয়ারে পাঠাবেন?')
                ->modalSubmitActionLabel('পাঠান')
                ->form([
                    Forms\Components\Select::make('courier')
                        ->label('কুরিয়ার সিলেক্ট করুন')
                        ->options([
                            'steadfast' => 'Steadfast',
                            'pathao' => 'Pathao',
                            'redx' => 'RedX',
                            'bahok' => 'Bahok',
                        ])
                        ->default(fn () => collect(['steadfast', 'pathao', 'redx', 'bahok'])->first(fn ($c) => (bool) Setting::get($c . '_enabled', false)))
                        ->required(),
                ])
                ->action(fn (\Illuminate\Support\Collection $records, array $data) => self::bulkSendToCourier($records, $data['courier']))
                ->deselectRecordsAfterCompletion(),

            Tables\Actions\BulkAction::make('bulk_check_status')
                ->label('কুরিয়ার স্ট্যাটাস চেক')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(function (\Illuminate\Support\Collection $records) {
                    $done = 0;
                    foreach ($records->filter(fn (Order $o) => filled($o->courier_name)) as $o) {
                        $service = match ($o->courier_name) {
                            'pathao' => app(PathaoService::class),
                            'redx' => app(RedXService::class),
                            'bahok' => app(BahokService::class),
                            default => app(SteadfastService::class),
                        };
                        $service->checkStatus($o);
                        $done++;
                    }

                    Notification::make()->title($done . 'টি অর্ডারের কুরিয়ার স্ট্যাটাস আপডেট করা হয়েছে')->success()->send();
                })
                ->deselectRecordsAfterCompletion(),

            Tables\Actions\BulkAction::make('bulk_invoice')
                ->label('Invoice Print')
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->action(fn (\Illuminate\Support\Collection $records) => redirect()->route('admin.orders.invoices', ['ids' => $records->pluck('id')->implode(',')]))
                ->deselectRecordsAfterCompletion(),

            Tables\Actions\BulkAction::make('bulk_pos_invoice')
                ->label('POS Invoice Print')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->action(fn (\Illuminate\Support\Collection $records) => redirect()->route('admin.orders.invoices.pos', ['ids' => $records->pluck('id')->implode(',')]))
                ->deselectRecordsAfterCompletion(),

            Tables\Actions\BulkAction::make('bulk_export')
                ->label('CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function (\Illuminate\Support\Collection $records) {
                    return response()->streamDownload(function () use ($records) {
                        $out = fopen('php://output', 'w');
                        fwrite($out, "\xEF\xBB\xBF"); // Excel এ বাংলা ঠিকমতো দেখাতে
                        fputcsv($out, ['Order', 'Date', 'Customer', 'Phone', 'Address', 'Total', 'Payment', 'Status', 'Courier', 'Courier Status', 'Consignment']);
                        foreach ($records as $o) {
                            fputcsv($out, [
                                $o->order_number, $o->created_at?->format('Y-m-d H:i'), $o->customer_name, $o->customer_phone,
                                $o->customer_address, $o->total_amount, $o->paymentLabel(), $o->status,
                                $o->courier_name, $o->courier_status, $o->consignment_id,
                            ]);
                        }
                        fclose($out);
                    }, 'orders-' . now()->format('Ymd-His') . '.csv');
                }),

            Tables\Actions\DeleteBulkAction::make()->label('')->iconButton()->tooltip('Delete selected'),
        ])
        ->checkIfRecordIsSelectableUsing(fn () => true);
    }

    /** সিলেক্ট করা অর্ডারগুলো কুরিয়ারে পাঠায়; আগেই পাঠানো থাকলে বাদ দেয় */
    public static function bulkSendToCourier(\Illuminate\Support\Collection $records, string $courier): void
    {
        $service = match ($courier) {
            'pathao' => app(PathaoService::class),
            'redx' => app(RedXService::class),
            'bahok' => app(BahokService::class),
            default => app(SteadfastService::class),
        };

        $ok = 0;
        $skipped = 0;
        $failed = [];

        foreach ($records as $order) {
            if (filled($order->consignment_id) || filled($order->courier_order_id)) {
                $skipped++;
                continue;
            }

            $result = $service->createOrder($order);
            if ($result['success']) {
                $ok++;
            } else {
                $failed[] = $order->order_number . ': ' . ($result['message'] ?? 'ব্যর্থ');
            }
        }

        $n = Notification::make()
            ->title(ucfirst($courier) . " এ {$ok}টি পাঠানো হয়েছে" . ($skipped ? ", {$skipped}টি আগেই পাঠানো ছিল" : '') . ($failed ? ', ' . count($failed) . 'টি ব্যর্থ' : ''))
            ->color($failed ? ($ok ? 'warning' : 'danger') : 'success');

        if ($failed) {
            $n->body(implode("\n", array_slice($failed, 0, 5)));
        }

        $n->send();
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    /**
     * "অর্ডার" অভিভাবক আইটেম সবসময় active ধরা হয়, যাতে Filament সাব-মেনুগুলো সবসময় রেন্ডার করে
     * (খোলা/বন্ধ করে সাইডবারের জাভাস্ক্রিপ্ট)। সাব-ক্লাস (যেমন ডেলিভারি হয়েছে) নিজের স্বাভাবিক নিয়মে চলে।
     */
    public static function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();

        if (static::class !== self::class) {
            return $items;
        }

        return array_map(fn ($item) => $item->isActiveWhen(fn () => true), $items);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Pages;

use App\Filament\Resources\DeliveredOrderResource;
use App\Models\CourierPayment;
use App\Models\Order;
use App\Models\Setting;
use App\Support\Bn;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class CourierReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'কুরিয়ার হিসাব';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?string $navigationParentItem = 'খরচ';

    protected static ?int $navigationSort = 8;

    protected static string $view = 'filament.pages.courier-report';

    public string $period = '7';

    public const COURIERS = ['steadfast' => 'Steadfast', 'pathao' => 'Pathao', 'redx' => 'RedX', 'bahok' => 'Bahok'];

    public function getHeading(): string
    {
        return 'কুরিয়ার হিসাব';
    }

    public function getSubheading(): ?string
    {
        [$from, $to] = $this->range();

        return 'COD আদায়, চার্জ ও পেমেন্টের হিসাব · ' . ($from ? Bn::num($from->format('j')) . ' – ' : '') . Bn::num($to->format('j')) . ' ' . $this->monthName($to) . ' ' . Bn::num($to->format('Y'));
    }

    private function monthName(Carbon $d): string
    {
        return ['', 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'][(int) $d->format('n')];
    }

    /** [শুরু|null, শেষ] */
    private function range(): array
    {
        $now = now('Asia/Dhaka');

        return match ($this->period) {
            'today' => [$now->copy()->startOfDay(), $now],
            '30' => [$now->copy()->subDays(29)->startOfDay(), $now],
            'month' => [$now->copy()->startOfMonth(), $now],
            'all' => [null, $now],
            default => [$now->copy()->subDays(6)->startOfDay(), $now],
        };
    }

    public static function rates(): array
    {
        return [
            'inside_dhaka' => (float) Setting::get('cr_inside', 80),
            'near_dhaka' => (float) Setting::get('cr_near', 100),
            'outside_dhaka' => (float) Setting::get('cr_outside', 130),
            'cod_pct' => (float) Setting::get('cr_cod_pct', 1),
            'return_pct' => (float) Setting::get('cr_return_pct', 50),
        ];
    }

    /** একটি অর্ডারের অবস্থা: delivered | returned | transit | null (হিসাবের বাইরে) */
    private function state(Order $o): ?string
    {
        if ($o->status === 'cancelled' && blank($o->courier_status)) {
            return null;
        }
        if (in_array($o->courier_status, ['returned', 'partial_delivered', 'cancelled'], true) || $o->status === 'returned') {
            return 'returned';
        }
        if ($o->status === 'completed' || str_contains((string) $o->courier_status, 'deliver')) {
            return 'delivered';
        }

        return 'transit';
    }

    protected function getViewData(): array
    {
        $rates = self::rates();
        [$from, $to] = $this->range();

        $orders = Order::query()
            ->whereNotNull('courier_name')
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from->copy()->timezone(config('app.timezone'))))
            ->latest()->limit(1000)->get();

        $payments = CourierPayment::query()
            ->when($from, fn ($q) => $q->whereDate('paid_at', '>=', $from->toDateString()))
            ->get()->groupBy('courier_name')->map->sum('amount');

        $parcels = [];
        $byCourier = [];

        foreach ($orders as $o) {
            $state = $this->state($o);
            if (! $state) {
                continue;
            }

            $c = $o->courier_name;
            $byCourier[$c] ??= ['parcels' => 0, 'delivered' => 0, 'returned' => 0, 'transit' => 0, 'cod' => 0, 'fee' => 0, 'transit_cod' => 0];
            $isCod = ! $o->isMobilePayment();
            $cod = $isCod ? (float) $o->total_amount : 0.0;
            $delivery = $state === 'transit' ? 0.0 : ($rates[$o->delivery_zone] ?? $rates['outside_dhaka']);
            $codFee = $state === 'delivered' ? round($cod * $rates['cod_pct'] / 100, 2) : 0.0;
            $returnFee = $state === 'returned' ? round($delivery * $rates['return_pct'] / 100, 2) : 0.0;
            $net = match ($state) {
                'delivered' => $cod - $delivery - $codFee,
                'returned' => -($delivery + $returnFee),
                default => null,
            };

            $row = &$byCourier[$c];
            $row['parcels']++;
            $row[$state]++;
            if ($state === 'delivered') {
                $row['cod'] += $cod;
            }
            if ($state === 'transit') {
                $row['transit_cod'] += $cod;
            }
            $row['fee'] += $delivery + $codFee + $returnFee;
            unset($row);

            $parcels[] = [
                'order' => $o,
                'courier' => $c,
                'state' => $state,
                'label' => \App\Support\OrderPage::statusBadge($o),
                'cod' => $cod,
                'delivery' => $delivery,
                'codFee' => $codFee,
                'returnFee' => $returnFee,
                'net' => $net,
            ];
        }

        $rows = [];
        foreach ($byCourier as $c => $r) {
            $r['net'] = $r['cod'] - $r['fee'];
            $r['received'] = (float) ($payments[$c] ?? 0);
            $r['due'] = $r['net'] - $r['received'];
            $r['status'] = match (true) {
                $r['delivered'] + $r['returned'] === 0 => ['চলমান', 'info'],
                $r['net'] < 0 => ['পরের বিলে কাটবে', 'danger'],
                $r['due'] > 0.5 => ['পেমেন্ট বাকি', 'warning'],
                default => ['মিলেছে', 'success'],
            };
            $r['courier'] = $c;
            $rows[$c] = $r;
        }
        // যে কুরিয়ারে শুধু পেমেন্ট এন্ট্রি আছে অথচ এই সময়ে পার্সেল নেই তাও দেখাই
        ksort($rows);

        $tot = fn (string $k) => array_sum(array_column($rows, $k));

        return [
            'rows' => $rows,
            'parcels' => array_slice($parcels, 0, 100),
            'cards' => [
                ['আদায় হওয়া COD', Bn::taka($tot('cod')), Bn::num($tot('delivered')) . 'টি ডেলিভারি পার্সেল', ''],
                ['মোট কুরিয়ার কর্তন', Bn::taka($tot('fee')), 'ডেলিভারি, COD ও রিটার্ন চার্জ', 'red'],
                ['নিট পাওনা', Bn::taka($tot('net')), 'আদায় − কর্তন', 'blue'],
                ['হাতে পেয়েছেন', Bn::taka($tot('received')), 'বাকি ' . Bn::taka(max(0, $tot('net') - $tot('received'))), 'green'],
                ['আদায় হতে পারে', Bn::taka($tot('transit_cod')), Bn::num($tot('transit')) . 'টি চলমান পার্সেলের COD', 'amber'],
            ],
            'totals' => [
                'parcels' => $tot('parcels'), 'delivered' => $tot('delivered'), 'returned' => $tot('returned'), 'transit' => $tot('transit'),
                'cod' => $tot('cod'), 'fee' => $tot('fee'), 'net' => $tot('net'), 'received' => $tot('received'),
            ],
        ];
    }

    public function detailUrl(string $courier): string
    {
        return DeliveredOrderResource::getUrl('index', ['tableFilters' => ['courier_name' => ['value' => $courier]]]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rates')->label('চার্জ রেট')->color('gray')
                ->modalHeading('কুরিয়ার চার্জের হিসাবের রেট')
                ->modalDescription('এই রেট দিয়ে প্রতিটি পার্সেলের কর্তন হিসাব হয়। আপনার কুরিয়ারের চুক্তি অনুযায়ী বদলান।')
                ->fillForm(fn () => self::rates())
                ->form([
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('inside_dhaka')->label('ঢাকার ভিতরে (৳)')->numeric()->required(),
                        Forms\Components\TextInput::make('near_dhaka')->label('ঢাকার পার্শ্ববর্তী (৳)')->numeric()->required(),
                        Forms\Components\TextInput::make('outside_dhaka')->label('ঢাকার বাহিরে (৳)')->numeric()->required(),
                    ]),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\TextInput::make('cod_pct')->label('COD চার্জ (%)')->numeric()->required(),
                        Forms\Components\TextInput::make('return_pct')->label('রিটার্ন চার্জ (ডেলিভারি চার্জের %)')->numeric()->required(),
                    ]),
                ])
                ->action(function (array $data) {
                    Setting::set('cr_inside', $data['inside_dhaka']);
                    Setting::set('cr_near', $data['near_dhaka']);
                    Setting::set('cr_outside', $data['outside_dhaka']);
                    Setting::set('cr_cod_pct', $data['cod_pct']);
                    Setting::set('cr_return_pct', $data['return_pct']);
                    Notification::make()->title('রেট সেভ হয়েছে')->success()->send();
                }),

            Action::make('export')->label('এক্সপোর্ট')->color('gray')
                ->action(function () {
                    $d = $this->getViewData();

                    return response()->streamDownload(function () use ($d) {
                        $out = fopen('php://output', 'w');
                        fwrite($out, "\xEF\xBB\xBF");
                        fputcsv($out, ['Courier', 'Parcels', 'Delivered', 'Returned', 'In transit', 'COD collected', 'Deductions', 'Net', 'Received', 'Due']);
                        foreach ($d['rows'] as $r) {
                            fputcsv($out, [ucfirst($r['courier']), $r['parcels'], $r['delivered'], $r['returned'], $r['transit'], $r['cod'], $r['fee'], $r['net'], $r['received'], $r['due']]);
                        }
                        fclose($out);
                    }, 'courier-hisab-' . now()->format('Ymd') . '.csv');
                }),

            Action::make('payment')->label('+ পেমেন্ট এন্ট্রি')
                ->modalHeading('কুরিয়ার থেকে পাওয়া টাকার এন্ট্রি')
                ->mountUsing(fn (Forms\Form $form, array $arguments) => $form->fill([
                    'courier_name' => $arguments['courier'] ?? null,
                    'amount' => $arguments['amount'] ?? null,
                    'paid_at' => now('Asia/Dhaka')->toDateString(),
                ]))
                ->form([
                    Forms\Components\Select::make('courier_name')->label('কুরিয়ার')->options(self::COURIERS)->required(),
                    Forms\Components\TextInput::make('amount')->label('টাকার পরিমাণ')->numeric()->prefix('৳')->required()->minValue(1),
                    Forms\Components\DatePicker::make('paid_at')->label('তারিখ')->required(),
                    Forms\Components\TextInput::make('note')->label('নোট (ঐচ্ছিক)'),
                ])
                ->action(function (array $data) {
                    CourierPayment::create($data);
                    Notification::make()->title('পেমেন্ট এন্ট্রি হয়েছে')->success()->send();
                }),
        ];
    }
}

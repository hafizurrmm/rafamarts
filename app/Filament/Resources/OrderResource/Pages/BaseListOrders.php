<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Filament\Widgets\OrderPageStats;
use App\Models\Order;
use App\Support\OrderPage;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/** অর্ডার/ডেলিভারির সব তালিকা-পেজের সাধারণ অংশ: শিরোনাম, ট্যাব, কার্ড, উপরের বাটন */
abstract class BaseListOrders extends ListRecords
{
    protected function key(): string
    {
        return static::getResource()::pageKey();
    }

    public function getHeading(): string
    {
        return OrderPage::title($this->key());
    }

    public function getSubheading(): ?string
    {
        return OrderPage::subtitle($this->key());
    }

    public function getBreadcrumbs(): array
    {
        return ['' => OrderPage::group($this->key()) . ' / ' . OrderPage::title($this->key())];
    }

    protected function getHeaderWidgets(): array
    {
        return [OrderPageStats::make(['page' => $this->key()])];
    }

    public function getTabs(): array
    {
        $tabs = [];

        foreach (OrderPage::tabs($this->key()) as $k => [$label, $scope]) {
            $count = $scope(static::getResource()::getEloquentQuery())->count();

            // বাতিলের কারণ-ট্যাব: খালি হলে দেখাবো না
            if ($this->key() === 'cancelled' && $k !== 'all' && $count === 0) {
                continue;
            }

            $tabs[$k] = Tab::make($label)->badge($count)->modifyQueryUsing($scope);
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'all';
    }

    protected function getHeaderActions(): array
    {
        $export = Actions\Action::make('export')->label('এক্সপোর্ট')->color('gray')
            ->action(fn () => OrderResource::csvResponse($this->getFilteredSortedTableQuery()->get()));

        return array_filter([$export, $this->primaryAction()]);
    }

    protected function primaryAction(): ?Actions\Action
    {
        $res = static::getResource();
        $couriers = ['steadfast' => 'Steadfast', 'pathao' => 'Pathao', 'redx' => 'RedX', 'bahok' => 'Bahok'];

        return match ($this->key()) {
            'all' => Actions\Action::make('new_order')->label('+ নতুন অর্ডার')
                ->url(OrderResource::getUrl('create')),

            'pending' => ($phone = OrderPage::base('pending')->whereNull('call_status')->oldest()->value('customer_phone'))
                ? Actions\Action::make('start_call')->label('কল শুরু করুন')->url('tel:' . preg_replace('/[^0-9+]/', '', $phone))
                : null,

            'confirm' => ($ids = OrderPage::base('confirm')->whereNull('packed_at')->pluck('id')->implode(','))
                ? Actions\Action::make('packing_list')->label('প্যাকিং লিস্ট প্রিন্ট')
                    ->url(route('admin.orders.invoices', ['ids' => $ids]), shouldOpenInNewTab: true)
                : null,

            'booking' => Actions\Action::make('bulk_book')->label('বাল্ক বুকিং')
                ->modalHeading('সব বুকিং-বাকি অর্ডার কুরিয়ারে পাঠান')
                ->form([Forms\Components\Select::make('courier')->label('কুরিয়ার')->options($couriers)->required()->default(fn () => OrderResource::defaultCourier())])
                ->action(fn (array $data) => OrderResource::bulkSendToCourier(OrderPage::base('booking')->get(), $data['courier'])),

            'pickup' => Actions\Action::make('pickup_request')->label('লেবেল প্রিন্ট')
                ->action(function () {
                    $orders = OrderPage::base('pickup')->get();
                    Order::whereIn('id', $orders->pluck('id'))->whereNull('label_printed_at')->update(['label_printed_at' => now()]);

                    return redirect()->route('admin.orders.invoices', ['ids' => $orders->pluck('id')->implode(',')]);
                }),

            'transit' => Actions\Action::make('sync')->label('স্ট্যাটাস সিঙ্ক')
                ->action(function () {
                    $n = 0;
                    foreach (OrderPage::base('transit')->whereNotNull('courier_name')->get() as $o) {
                        OrderResource::courierService($o->courier_name)->checkStatus($o);
                        $n++;
                    }
                    Notification::make()->title($n . 'টি অর্ডারের স্ট্যাটাস আপডেট হয়েছে')->success()->send();
                }),

            'delivered' => Actions\Action::make('settle_all')->label('পেমেন্ট মিলিয়ে নিন')->requiresConfirmation()
                ->modalDescription('তালিকার সব COD অর্ডারের টাকা কুরিয়ার থেকে পেয়েছেন বলে চিহ্নিত হবে।')
                ->action(function () {
                    $n = OrderPage::base('delivered')->whereNull('payment_settled_at')
                        ->where(fn ($w) => $w->whereNull('payment_method')->orWhere('payment_method', 'cod'))
                        ->update(['payment_settled_at' => now()]);
                    Notification::make()->title($n . 'টি অর্ডারের পেমেন্ট মিলেছে')->success()->send();
                }),

            'cancelled' => Actions\Action::make('reason_report')->label('কারণ রিপোর্ট')
                ->modalSubmitAction(false)->modalCancelActionLabel('বন্ধ করুন')
                ->modalContent(function () {
                    $rows = OrderPage::base('cancelled')->selectRaw('cancel_reason, count(*) c')->groupBy('cancel_reason')->pluck('c', 'cancel_reason');
                    $html = '<ul style="display:grid;gap:.5rem">';
                    foreach ($rows as $reason => $c) {
                        $html .= '<li style="display:flex;justify-content:space-between"><span>' . e(Order::CANCEL_REASONS[$reason] ?? 'কারণ উল্লেখ নেই') . '</span><b>' . \App\Support\Bn::num($c) . 'টি</b></li>';
                    }

                    return new HtmlString($html . '</ul>');
                }),

            'returned' => Actions\Action::make('scan')->label('পার্সেল স্ক্যান')
                ->form([Forms\Components\TextInput::make('code')->label('অর্ডার নম্বর / ট্র্যাকিং আইডি')->required()->autofocus()])
                ->action(function (array $data) {
                    $code = trim($data['code']);
                    $o = OrderPage::base('returned')->where(fn ($w) => $w->where('order_number', $code)->orWhere('order_number', 'ORD-' . $code)
                        ->orWhere('tracking_code', $code)->orWhere('consignment_id', $code))->first();

                    if (! $o) {
                        Notification::make()->title('এই কোডে কোনো ফেরত অর্ডার পাওয়া যায়নি')->danger()->send();

                        return;
                    }

                    $o->update(['status' => 'returned', 'return_received_at' => now()]);
                    Notification::make()->title($o->order_number . ' রিসিভ হয়েছে')->success()->send();
                }),

            default => null,
        };
    }
}

<?php

namespace App\Filament\Resources\AbandonedCheckoutResource\Pages;

use App\Filament\Resources\AbandonedCheckoutResource;
use App\Filament\Widgets\OrderPageStats;
use App\Models\AbandonedCheckout;
use App\Services\OrderAlertService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListAbandonedCheckouts extends ListRecords
{
    protected static string $resource = AbandonedCheckoutResource::class;

    public function getHeading(): string
    {
        return 'ইনকমপ্লিট অর্ডার';
    }

    public function getSubheading(): ?string
    {
        return 'চেকআউট শেষ করেননি, ফলো-আপ করে বিক্রি ফিরিয়ে আনুন';
    }

    public function getBreadcrumbs(): array
    {
        return ['' => 'অর্ডার / ইনকমপ্লিট অর্ডার'];
    }

    protected function getHeaderWidgets(): array
    {
        return [OrderPageStats::make(['page' => 'abandoned'])];
    }

    public function getTabs(): array
    {
        $open = fn () => AbandonedCheckout::whereNull('recovered_at');

        return [
            'all' => Tab::make('সব')->badge($open()->count())->modifyQueryUsing(fn (Builder $query) => $query->whereNull('recovered_at')),
            'new' => Tab::make('যোগাযোগ বাকি')->badge($open()->whereNull('contacted_at')->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('recovered_at')->whereNull('contacted_at')),
            'contacted' => Tab::make('যোগাযোগ হয়েছে')->badge($open()->whereNotNull('contacted_at')->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('recovered_at')->whereNotNull('contacted_at')),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'all';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export')->label('এক্সপোর্ট')->color('gray')
                ->action(fn () => response()->streamDownload(function () {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['Name', 'Phone', 'Total', 'Last seen']);
                    foreach ($this->getFilteredSortedTableQuery()->get() as $c) {
                        fputcsv($out, [$c->customer_name, $c->customer_phone, $c->total_amount, $c->last_seen_at]);
                    }
                    fclose($out);
                }, 'incomplete-' . now()->format('Ymd-His') . '.csv')),

            Actions\Action::make('remind')->label('রিমাইন্ডার পাঠান')->requiresConfirmation()
                ->modalDescription('যোগাযোগ-বাকি সব কাস্টমারকে SMS রিমাইন্ডার যাবে।')
                ->action(function () {
                    if (! OrderAlertService::ready('sms')) {
                        Notification::make()->title('আগে স্টোর সেটিংসে SMS চালু করে API দিন')->warning()->send();

                        return;
                    }

                    $n = 0;
                    foreach (AbandonedCheckout::whereNull('recovered_at')->whereNull('contacted_at')->get() as $c) {
                        if (OrderAlertService::reminder($c)) {
                            $c->update(['contacted_at' => now()]);
                            $n++;
                        }
                    }
                    Notification::make()->title($n . 'জনকে রিমাইন্ডার পাঠানো হয়েছে')->success()->send();
                }),
        ];
    }
}

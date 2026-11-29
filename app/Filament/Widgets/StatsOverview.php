<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = -9;

    protected int | string | array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 6;
    }

    protected function getStats(): array
    {
        $S = \App\Support\SalesStats::class;
        $from = now()->startOfMonth();
        $to = now()->endOfMonth();
        $p = $S::lastMonthSamePeriod();

        $m = $S::month();
        $pct = $S::pct($m['revenue'], $p['revenue']);
        $monthOrders = Order::whereBetween('created_at', [$from, $to]);
        $cancelled = (clone $monthOrders)->where('status', 'cancelled')->count();
        $delivered = (clone $monthOrders)->where('status', 'completed')->count();
        $returned = (clone $monthOrders)->where('status', 'returned')->count();
        $finished = $delivered + $returned;
        $successRate = $finished > 0 ? round(($delivered / $finished) * 100, 1) : null;
        $totalMonth = (clone $monthOrders)->count();

        $pf = $S::profit($from, $to);
        $noCost = $pf['items'] > 0 && $pf['missing'] === $pf['items'];

        $days = collect($S::days(14));
        $deliveredByDay = Order::where('status', 'completed')
            ->whereDate('created_at', '>=', now()->subDays(13)->toDateString())
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');
        $deliveredSeries = collect(range(13, 0))->map(fn ($i) => (int) ($deliveredByDay[now()->subDays($i)->toDateString()] ?? 0))->all();

        return [
            Stat::make('এই মাসের মোট আয়', $S::taka($m['revenue']))
                ->description($pct === null ? 'বাতিল ও রিটার্ন বাদে' : abs($pct) . '% ' . ($pct >= 0 ? 'বেশি' : 'কম') . ' গত মাসের তুলনায়')
                ->descriptionIcon($pct === null ? 'heroicon-m-banknotes' : ($pct >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down'))
                ->chart($days->pluck('revenue')->all())
                ->color($pct === null || $pct >= 0 ? 'warning' : 'danger'),

            Stat::make('অর্ডার এসেছে', $totalMonth)
                ->description('এই মাসে')
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->chart($days->pluck('orders')->all())
                ->url(\App\Filament\Resources\OrderResource::getUrl())
                ->color('primary'),

            Stat::make('বাতিল অর্ডার', $cancelled)
                ->description('এই মাসে')
                ->descriptionIcon('heroicon-m-x-circle')
                ->url(\App\Filament\Resources\OrderResource::getUrl() . '?tableFilters[status][value]=cancelled')
                ->color('danger'),

            Stat::make('ডেলিভারি হয়েছে', $delivered)
                ->description('এই মাসে')
                ->descriptionIcon('heroicon-m-truck')
                ->chart($deliveredSeries)
                ->color('success'),

            Stat::make('সফল ডেলিভারি', $successRate === null ? '—' : $successRate . '%')
                ->description($delivered . 'টি ডেলিভারি · ' . $returned . 'টি ফেরত')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color($successRate === null || $successRate >= 80 ? 'success' : ($successRate >= 60 ? 'warning' : 'danger')),

            Stat::make('এই মাসের লাভ', $S::taka($pf['net']))
                ->description($noCost ? 'প্রোডাক্টে ক্রয়মূল্য দিন' : 'মোট লাভ ' . $S::taka($pf['gross']) . ' − খরচ ' . $S::taka($pf['expenses']))
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color($pf['net'] >= 0 ? 'warning' : 'danger'),
        ];
    }
}

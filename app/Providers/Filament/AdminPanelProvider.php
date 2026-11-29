<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\RecentOrdersTable;
use App\Filament\Widgets\SalesChart;
use App\Filament\Widgets\QuickActions;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->brandName(function () {
                try {
                    return \App\Models\Setting::get('site_name') ?: config('shop.name');
                } catch (\Throwable $e) {
                    return config('shop.name');
                }
            })
            ->id('admin')
            ->path('admin')
            ->login()
            ->databaseNotifications()
            ->databaseNotificationsPolling('10s')
            ->colors([
                'primary' => \App\Support\Ui::adminTheme() === 'emerald' ? Color::Emerald : Color::Sky,
            ])
            ->navigationGroups([
                NavigationGroup::make('ই-কমার্স')->collapsible(false),
                NavigationGroup::make('ওয়েবসাইট')->collapsible(false),
                NavigationGroup::make('সেটিংস')->collapsible(false),
                NavigationGroup::make('রিপোর্ট')->collapsible(false),
            ])
            ->navigationItems([
                // অর্ডারের সাব-মেনু (পেন্ডিং, ডেলিভারি, ইনকমপ্লিট আলাদা রিসোর্স থেকে আসে)
                NavigationItem::make('সব অর্ডার')
                    ->group('ই-কমার্স')->parentItem('অর্ডার')->sort(1)
                    ->url(fn () => \App\Filament\Resources\OrderResource::getUrl('index'))
                    ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.orders.*') && ! request()->has('tableFilters')),
                NavigationItem::make('কনফার্ম অর্ডার')
                    ->group('ই-কমার্স')->parentItem('অর্ডার')->sort(3)
                    ->badge(fn () => (string) \App\Models\Order::where('status', 'processing')->count() ?: null)
                    ->url(fn () => \App\Filament\Resources\OrderResource::getUrl('index') . '?tableFilters[status][value]=processing')
                    ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.orders.*') && request('tableFilters.status.value') === 'processing'),
                NavigationItem::make('বাতিল অর্ডার')
                    ->group('ই-কমার্স')->parentItem('অর্ডার')->sort(6)
                    ->url(fn () => \App\Filament\Resources\OrderResource::getUrl('index') . '?tableFilters[status][value]=cancelled')
                    ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.orders.*') && request('tableFilters.status.value') === 'cancelled'),

                // ডেলিভারি (প্যারেন্ট) ও তার সাব-মেনু
                NavigationItem::make('ডেলিভারি')
                    ->icon('heroicon-o-truck')->group('ই-কমার্স')->sort(3)
                    ->url(fn () => \App\Filament\Resources\OrderResource::getUrl('index') . '?tableFilters[stage][value]=booking_pending')
                    ->isActiveWhen(fn () => true), // সাব-মেনু সবসময় রেন্ডার হয়; খোলা/বন্ধ জাভাস্ক্রিপ্টে
                NavigationItem::make('বুকিং বাকি')
                    ->group('ই-কমার্স')->parentItem('ডেলিভারি')->sort(1)
                    ->badge(fn () => ($c = \App\Models\Order::stage('booking_pending')->count()) ? (string) $c : null, 'warning')
                    ->url(fn () => \App\Filament\Resources\OrderResource::getUrl('index') . '?tableFilters[stage][value]=booking_pending')
                    ->isActiveWhen(fn () => request('tableFilters.stage.value') === 'booking_pending'),
                NavigationItem::make('পিকআপ বাকি')
                    ->group('ই-কমার্স')->parentItem('ডেলিভারি')->sort(2)
                    ->badge(fn () => ($c = \App\Models\Order::stage('pickup_pending')->count()) ? (string) $c : null, 'warning')
                    ->url(fn () => \App\Filament\Resources\OrderResource::getUrl('index') . '?tableFilters[stage][value]=pickup_pending')
                    ->isActiveWhen(fn () => request('tableFilters.stage.value') === 'pickup_pending'),
                NavigationItem::make('পথে আছে')
                    ->group('ই-কমার্স')->parentItem('ডেলিভারি')->sort(3)
                    ->url(fn () => \App\Filament\Resources\OrderResource::getUrl('index') . '?tableFilters[stage][value]=in_transit')
                    ->isActiveWhen(fn () => request('tableFilters.stage.value') === 'in_transit'),
                NavigationItem::make('ফেরত')
                    ->group('ই-কমার্স')->parentItem('ডেলিভারি')->sort(5)
                    ->url(fn () => \App\Filament\Resources\OrderResource::getUrl('index') . '?tableFilters[status][value]=returned')
                    ->isActiveWhen(fn () => request('tableFilters.status.value') === 'returned'),

                // প্রোডাক্টের সাব-মেনু
                NavigationItem::make('সব প্রোডাক্ট')
                    ->group('ই-কমার্স')->parentItem('প্রোডাক্ট')->sort(1)
                    ->url(fn () => \App\Filament\Resources\ProductResource::getUrl('index'))
                    ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.products.index', 'filament.admin.resources.products.edit')),
                NavigationItem::make('নতুন প্রোডাক্ট যোগ')
                    ->group('ই-কমার্স')->parentItem('প্রোডাক্ট')->sort(2)
                    ->url(fn () => \App\Filament\Resources\ProductResource::getUrl('create'))
                    ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.products.create')),

                NavigationItem::make('স্টোরফ্রন্ট')
                    ->icon('heroicon-o-building-storefront')
                    ->group('ই-কমার্স')
                    ->sort(1)
                    ->url('/', shouldOpenInNewTab: true),
            ])
            ->maxContentWidth(MaxWidth::Full)
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.hooks.admin-style'))
            ->renderHook(PanelsRenderHook::PAGE_START, fn () => view('filament.hooks.subscription-banner'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                \App\Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                \App\Filament\Widgets\WelcomeBanner::class,
                StatsOverview::class,
                \App\Filament\Widgets\TopProducts::class,
                \App\Filament\Widgets\CategoryRevenue::class,
                RecentOrdersTable::class,
                SalesChart::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                \App\Http\Middleware\SubscriptionGuard::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

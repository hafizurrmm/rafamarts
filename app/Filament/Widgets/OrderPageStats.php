<?php

namespace App\Filament\Widgets;

use App\Support\OrderPage;
use Filament\Widgets\Widget;

/** অর্ডার/ডেলিভারি পেজের উপরের ৪টি কার্ড — কোন পেজ তা `page` প্রপার্টি দিয়ে আসে */
class OrderPageStats extends Widget
{
    protected static bool $isDiscovered = false;

    protected static string $view = 'filament.widgets.order-page-stats';

    protected int | string | array $columnSpan = 'full';

    public string $page = 'all';

    protected function getViewData(): array
    {
        return ['cards' => OrderPage::stats($this->page)];
    }
}

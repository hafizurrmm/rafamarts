<?php

namespace App\Filament\Resources\CancelledOrderResource\Pages;

use App\Filament\Resources\CancelledOrderResource;
use App\Filament\Resources\OrderResource\Pages\BaseListOrders;

class ListCancelledOrders extends BaseListOrders
{
    protected static string $resource = CancelledOrderResource::class;
}

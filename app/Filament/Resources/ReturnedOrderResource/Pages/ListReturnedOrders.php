<?php

namespace App\Filament\Resources\ReturnedOrderResource\Pages;

use App\Filament\Resources\ReturnedOrderResource;
use App\Filament\Resources\OrderResource\Pages\BaseListOrders;

class ListReturnedOrders extends BaseListOrders
{
    protected static string $resource = ReturnedOrderResource::class;
}

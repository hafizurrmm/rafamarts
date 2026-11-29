<?php

namespace App\Filament\Resources\DeliveredOrderResource\Pages;

use App\Filament\Resources\DeliveredOrderResource;
use App\Filament\Resources\OrderResource\Pages\BaseListOrders;

class ListDeliveredOrders extends BaseListOrders
{
    protected static string $resource = DeliveredOrderResource::class;
}

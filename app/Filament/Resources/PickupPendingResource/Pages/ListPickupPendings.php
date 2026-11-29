<?php

namespace App\Filament\Resources\PickupPendingResource\Pages;

use App\Filament\Resources\PickupPendingResource;
use App\Filament\Resources\OrderResource\Pages\BaseListOrders;

class ListPickupPendings extends BaseListOrders
{
    protected static string $resource = PickupPendingResource::class;
}

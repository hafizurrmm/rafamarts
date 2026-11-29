<?php

namespace App\Filament\Resources\IncompleteOrderResource\Pages;

use App\Filament\Resources\IncompleteOrderResource;
use App\Filament\Resources\OrderResource\Pages\BaseListOrders;

class ListIncompleteOrders extends BaseListOrders
{
    protected static string $resource = IncompleteOrderResource::class;
}

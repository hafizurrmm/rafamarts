<?php

namespace App\Filament\Resources\BookingPendingResource\Pages;

use App\Filament\Resources\BookingPendingResource;
use App\Filament\Resources\OrderResource\Pages\BaseListOrders;

class ListBookingPendings extends BaseListOrders
{
    protected static string $resource = BookingPendingResource::class;
}

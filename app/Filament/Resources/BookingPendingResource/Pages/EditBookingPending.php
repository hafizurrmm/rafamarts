<?php

namespace App\Filament\Resources\BookingPendingResource\Pages;

use App\Filament\Resources\BookingPendingResource;
use App\Filament\Resources\OrderResource\Pages\EditOrder;

class EditBookingPending extends EditOrder
{
    protected static string $resource = BookingPendingResource::class;
}

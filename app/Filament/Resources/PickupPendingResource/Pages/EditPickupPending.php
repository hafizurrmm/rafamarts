<?php

namespace App\Filament\Resources\PickupPendingResource\Pages;

use App\Filament\Resources\PickupPendingResource;
use App\Filament\Resources\OrderResource\Pages\EditOrder;

class EditPickupPending extends EditOrder
{
    protected static string $resource = PickupPendingResource::class;
}

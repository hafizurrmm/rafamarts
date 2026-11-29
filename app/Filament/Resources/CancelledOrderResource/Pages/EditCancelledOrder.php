<?php

namespace App\Filament\Resources\CancelledOrderResource\Pages;

use App\Filament\Resources\CancelledOrderResource;
use App\Filament\Resources\OrderResource\Pages\EditOrder;

class EditCancelledOrder extends EditOrder
{
    protected static string $resource = CancelledOrderResource::class;
}

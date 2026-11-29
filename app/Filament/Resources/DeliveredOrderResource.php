<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeliveredOrderResource\Pages;

/** "ডেলিভারি হয়েছে" — completed বা কুরিয়ার স্ট্যাটাসে ডেলিভার্ড। */
class DeliveredOrderResource extends OrderResource
{
    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'ডেলিভারি হয়েছে';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?string $navigationParentItem = 'ডেলিভারি';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'delivered-orders';

    public static function pageKey(): string
    {
        return 'delivered';
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeliveredOrders::route('/'),
            'edit' => Pages\EditDeliveredOrder::route('/{record}/edit'),
        ];
    }
}

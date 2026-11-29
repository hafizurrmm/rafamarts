<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IncompleteOrderResource\Pages;

/** "পেন্ডিং অর্ডার" — কনফার্ম হয়নি এমন অর্ডার। টেবিল OrderResource থেকে আসে। */
class IncompleteOrderResource extends OrderResource
{
    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';

    protected static ?string $navigationLabel = 'পেন্ডিং অর্ডার';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?string $navigationParentItem = 'অর্ডার';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'incomplete-orders';

    public static function pageKey(): string
    {
        return 'pending';
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIncompleteOrders::route('/'),
            'edit' => Pages\EditIncompleteOrder::route('/{record}/edit'),
        ];
    }
}

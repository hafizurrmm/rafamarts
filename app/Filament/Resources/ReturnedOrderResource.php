<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReturnedOrderResource\Pages;
use App\Models\Order;

/** "ফেরত" পেজ — OrderResource এর টেবিল/ফর্ম পুনর্ব্যবহার করে, শুধু স্কোপ ও মেনু আলাদা */
class ReturnedOrderResource extends OrderResource
{
    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-left';

    protected static ?string $navigationLabel = 'ফেরত';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?string $navigationParentItem = 'ডেলিভারি';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'returned-orders';

    public static function pageKey(): string
    {
        return 'returned';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReturnedOrders::route('/'),
            'edit' => Pages\EditReturnedOrder::route('/{record}/edit'),
        ];
    }
}

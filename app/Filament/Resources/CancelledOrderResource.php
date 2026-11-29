<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CancelledOrderResource\Pages;
use App\Models\Order;

/** "বাতিল অর্ডার" পেজ — OrderResource এর টেবিল/ফর্ম পুনর্ব্যবহার করে, শুধু স্কোপ ও মেনু আলাদা */
class CancelledOrderResource extends OrderResource
{
    protected static ?string $navigationIcon = 'heroicon-o-x-circle';

    protected static ?string $navigationLabel = 'বাতিল অর্ডার';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?string $navigationParentItem = 'অর্ডার';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'cancelled-orders';

    public static function pageKey(): string
    {
        return 'cancelled';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCancelledOrders::route('/'),
            'edit' => Pages\EditCancelledOrder::route('/{record}/edit'),
        ];
    }
}

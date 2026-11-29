<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConfirmOrderResource\Pages;
use App\Models\Order;

/** "কনফার্ম অর্ডার" পেজ — OrderResource এর টেবিল/ফর্ম পুনর্ব্যবহার করে, শুধু স্কোপ ও মেনু আলাদা */
class ConfirmOrderResource extends OrderResource
{
    protected static ?string $navigationIcon = 'heroicon-o-check-badge';

    protected static ?string $navigationLabel = 'কনফার্ম অর্ডার';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?string $navigationParentItem = 'অর্ডার';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'confirm-orders';

    public static function pageKey(): string
    {
        return 'confirm';
    }

    public static function getNavigationBadge(): ?string
    {
        $c = Order::where('status','processing')->whereNull('courier_name')->count();

        return $c ? (string) $c : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConfirmOrders::route('/'),
            'edit' => Pages\EditConfirmOrder::route('/{record}/edit'),
        ];
    }
}

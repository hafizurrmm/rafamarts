<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PickupPendingResource\Pages;
use App\Models\Order;

/** "পিকআপ বাকি" পেজ — OrderResource এর টেবিল/ফর্ম পুনর্ব্যবহার করে, শুধু স্কোপ ও মেনু আলাদা */
class PickupPendingResource extends OrderResource
{
    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationLabel = 'পিকআপ বাকি';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?string $navigationParentItem = 'ডেলিভারি';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'pickup-pending';

    public static function pageKey(): string
    {
        return 'pickup';
    }

    public static function getNavigationBadge(): ?string
    {
        $c = Order::stage('pickup_pending')->count();

        return $c ? (string) $c : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPickupPendings::route('/'),
            'edit' => Pages\EditPickupPending::route('/{record}/edit'),
        ];
    }
}

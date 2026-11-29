<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InTransitResource\Pages;
use App\Models\Order;

/** "পথে আছে" পেজ — OrderResource এর টেবিল/ফর্ম পুনর্ব্যবহার করে, শুধু স্কোপ ও মেনু আলাদা */
class InTransitResource extends OrderResource
{
    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'পথে আছে';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?string $navigationParentItem = 'ডেলিভারি';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'in-transit';

    public static function pageKey(): string
    {
        return 'transit';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInTransits::route('/'),
            'edit' => Pages\EditInTransit::route('/{record}/edit'),
        ];
    }
}

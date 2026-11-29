<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BookingPendingResource\Pages;
use App\Models\Order;

/** "বুকিং বাকি" পেজ — OrderResource এর টেবিল/ফর্ম পুনর্ব্যবহার করে, শুধু স্কোপ ও মেনু আলাদা */
class BookingPendingResource extends OrderResource
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'বুকিং বাকি';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?string $navigationParentItem = 'ডেলিভারি';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'booking-pending';

    public static function pageKey(): string
    {
        return 'booking';
    }

    public static function getNavigationBadge(): ?string
    {
        $c = Order::stage('booking_pending')->count();

        return $c ? (string) $c : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookingPendings::route('/'),
            'edit' => Pages\EditBookingPending::route('/{record}/edit'),
        ];
    }
}

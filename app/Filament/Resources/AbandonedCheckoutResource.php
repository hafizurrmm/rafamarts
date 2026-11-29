<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AbandonedCheckoutResource\Pages;
use App\Models\AbandonedCheckout;
use App\Support\Bn;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * চেকআউটে ফোন নম্বর দিয়ে অর্ডার না করে চলে যাওয়া কাস্টমারদের তালিকা (Abandoned Cart)।
 * শুধু দেখা, ফোন/WhatsApp করা, "যোগাযোগ হয়েছে" চিহ্ন দেওয়া ও মুছে ফেলা যায়।
 */
class AbandonedCheckoutResource extends Resource
{
    protected static ?string $model = AbandonedCheckout::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'ইনকমপ্লিট অর্ডার';

    protected static ?string $modelLabel = 'অসম্পূর্ণ চেকআউট';

    protected static ?string $pluralModelLabel = 'অসম্পূর্ণ চেকআউট';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?string $navigationParentItem = 'অর্ডার';

    protected static ?int $navigationSort = 7;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::whereNull('recovered_at')->whereNull('contacted_at')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        $btn = fn (Tables\Actions\Action $a) => $a->button()->color('gray')->extraAttributes(['class' => 'ord-btn']);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->orderByDesc('last_seen_at'))
            ->searchPlaceholder('নাম বা ফোন দিয়ে খুঁজুন')
            ->columns([
                Tables\Columns\ViewColumn::make('cart_info')->label('অর্ডার')
                    ->view('filament.tables.columns.abandoned-info')
                    ->searchable(['customer_name', 'customer_phone'])
                    ->sortable(['last_seen_at'])
                    ->extraCellAttributes(['class' => 'c-order']),
                Tables\Columns\ViewColumn::make('customer_info')->label('কাস্টমার')
                    ->view('filament.tables.columns.abandoned-customer')
                    ->extraCellAttributes(['class' => 'c-customer']),
                Tables\Columns\TextColumn::make('items')->label('পণ্য')
                    ->state(fn (AbandonedCheckout $r) => ($c = collect($r->cart))->isEmpty() ? '—'
                        : \Illuminate\Support\Str::limit($c->first()['name'] ?? '', 30) . ' × ' . Bn::num($c->first()['quantity'] ?? 1) . ($c->count() > 1 ? ' + আরও ' . Bn::num($c->count() - 1) . 'টি' : ''))
                    ->extraCellAttributes(['class' => 'c-product']),
                Tables\Columns\TextColumn::make('total_amount')->label('মোট')
                    ->formatStateUsing(fn ($state) => Bn::taka($state))
                    ->weight('bold')->sortable()
                    ->extraCellAttributes(['class' => 'c-total']),
                Tables\Columns\TextColumn::make('stopped_at')->label('কোথায় থেমেছেন')->badge()
                    ->state(fn (AbandonedCheckout $r) => filled($r->customer_address) ? 'পেমেন্ট ধাপে' : 'ঠিকানা ধাপে')
                    ->color(fn (AbandonedCheckout $r) => filled($r->customer_address) ? 'info' : 'warning')
                    ->extraCellAttributes(['class' => 'c-status']),
                Tables\Columns\TextColumn::make('followup')->label('ফলো-আপ')
                    ->state(fn (AbandonedCheckout $r) => match (true) {
                        $r->recovered_at !== null => 'অর্ডার হয়েছে',
                        $r->contacted_at !== null => 'যোগাযোগ হয়েছে',
                        default => 'বাকি',
                    })
                    ->extraCellAttributes(['class' => 'c-extra']),
            ])
            ->filters([])
            ->actions([
                $btn(Tables\Actions\Action::make('followup_btn')->label('ফলো-আপ')
                    ->url(fn (AbandonedCheckout $r) => 'tel:' . $r->customer_phone)),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('whatsapp')->label('WhatsApp')->icon('heroicon-o-chat-bubble-left-right')
                        ->url(fn (AbandonedCheckout $r) => $r->whatsappUrl(), shouldOpenInNewTab: true),
                    Tables\Actions\Action::make('contacted')->label('যোগাযোগ হয়েছে')->icon('heroicon-o-check')
                        ->visible(fn (AbandonedCheckout $r) => $r->recovered_at === null && $r->contacted_at === null)
                        ->action(function (AbandonedCheckout $r) {
                            $r->update(['contacted_at' => now()]);
                            Notification::make()->title('চিহ্নিত করা হয়েছে')->success()->send();
                        }),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('এখনো কোনো অসম্পূর্ণ চেকআউট নেই')
            ->emptyStateDescription('কাস্টমার চেকআউটে ফোন নম্বর দিয়ে অর্ডার না করে চলে গেলে এখানে দেখা যাবে।')
            ->poll('60s');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAbandonedCheckouts::route('/'),
        ];
    }
}

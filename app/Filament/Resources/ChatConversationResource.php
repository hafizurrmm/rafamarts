<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ChatConversationResource\Pages;
use App\Models\ChatConversation;
use App\Services\ChatBotService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** বটের সাথে কাস্টমারের চ্যাট দেখা; "মানুষ নিয়ে নিন" দিলে বট ঐ কথোপকথনে চুপ থাকে */
class ChatConversationResource extends Resource
{
    protected static ?string $model = ChatConversation::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'চ্যাট কথোপকথন';

    protected static ?string $navigationGroup = 'ই-কমার্স';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'চ্যাট কথোপকথন';

    protected static ?string $pluralModelLabel = 'চ্যাট কথোপকথন';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Toggle::make('human_mode')->label('মানুষ উত্তর দিচ্ছে (বট বন্ধ)'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_message_at', 'desc')
            ->poll('30s')
            ->searchPlaceholder('নাম বা আইডি দিয়ে খুঁজুন')
            ->emptyStateHeading('এখনো কোনো চ্যাট আসেনি')
            ->emptyStateDescription('কাস্টমার Messenger বা WhatsApp এ মেসেজ করলে এখানে দেখা যাবে। চ্যাটবট সেটিংসে চালু করে Meta সংযোগ দিন।')
            ->columns([
                Tables\Columns\TextColumn::make('channel')->label('চ্যানেল')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'whatsapp' ? 'WhatsApp' : 'Messenger'),
                Tables\Columns\TextColumn::make('customer_name')->label('কাস্টমার')->placeholder('—')->description(fn (ChatConversation $r) => $r->external_id)->searchable(['customer_name', 'external_id']),
                Tables\Columns\TextColumn::make('last_text')->label('শেষ মেসেজ')
                    ->state(fn (ChatConversation $r) => collect($r->history ?? [])->last()['text'] ?? '—')->limit(60)->wrap(),
                Tables\Columns\IconColumn::make('human_mode')->label('মানুষ')->boolean(),
                Tables\Columns\TextColumn::make('last_message_at')->label('সময়')->since()->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('read')->label('চ্যাট দেখুন')->icon('heroicon-o-eye')
                    ->modalHeading(fn (ChatConversation $r) => 'চ্যাট — ' . ($r->customer_name ?: $r->external_id))
                    ->modalSubmitAction(false)->modalCancelActionLabel('বন্ধ করুন')
                    ->modalContent(fn (ChatConversation $r) => view('filament.modals.chat-history', ['conv' => $r])),
                Tables\Actions\Action::make('reply')->label('উত্তর দিন')->icon('heroicon-o-paper-airplane')
                    ->form([Forms\Components\Textarea::make('text')->label('মেসেজ')->required()->rows(3)])
                    ->action(function (ChatConversation $r, array $data) {
                        ChatBotService::send($r->channel, $r->external_id, $data['text']);
                        $h = $r->history ?? [];
                        $h[] = ['role' => 'assistant', 'text' => '[অ্যাডমিন] ' . $data['text']];
                        $r->update(['history' => array_slice($h, -12), 'human_mode' => true, 'last_message_at' => now()]);
                        Notification::make()->title('পাঠানো হয়েছে (বট এখন এই চ্যাটে বন্ধ)')->success()->send();
                    }),
                Tables\Actions\Action::make('toggle')
                    ->label(fn (ChatConversation $r) => $r->human_mode ? 'বট আবার চালু' : 'মানুষ নিয়ে নিন')
                    ->icon('heroicon-o-arrows-right-left')->color('gray')
                    ->action(fn (ChatConversation $r) => $r->update(['human_mode' => ! $r->human_mode])),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListChatConversations::route('/')];
    }
}

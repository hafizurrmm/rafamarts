<?php

namespace App\Filament\Pages;

/** Store Settings এর "চ্যাটবট" অংশ — আলাদা মেনু পেজ */
class ChatBotSettings extends StoreSettings
{
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'চ্যাটবট সেটিংস';

    protected static ?string $title = 'চ্যাটবট (Messenger / WhatsApp)';

    protected static ?int $navigationSort = 19;

    protected static function visibleTabs(): array
    {
        return ['chatbot'];
    }
}

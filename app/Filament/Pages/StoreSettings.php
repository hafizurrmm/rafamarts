<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class StoreSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'স্টোর সেটিংস';

    protected static ?string $navigationGroup = 'সেটিংস';

    protected static ?int $navigationSort = 10;

    protected static string $view = 'filament.pages.settings-form';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            // Store Branding
            'site_name' => Setting::get('site_name', config('shop.name')),
            'site_logo' => Setting::get('site_logo'),
            'site_favicon' => Setting::get('site_favicon'),
            'banner_type' => Setting::get('banner_type', 'static'),
            'banner_image' => Setting::get('banner_image'),
            'banner_images' => Setting::getArray('banner_images'),
            'banner_eyebrow' => Setting::get('banner_eyebrow'),
            'banner_heading' => Setting::get('banner_heading'),
            'banner_heading_highlight' => Setting::get('banner_heading_highlight'),
            'banner_subtext' => Setting::get('banner_subtext'),
            'banner_button_text' => Setting::get('banner_button_text'),
            'banner_button_url' => Setting::get('banner_button_url', '#all-products'),
            'banner_bg_color' => Setting::get('banner_bg_color', '#ffffff'),
            'banner_text_color' => Setting::get('banner_text_color', '#0f2a43'),
            'banner_height_desktop' => Setting::get('banner_height_desktop', 445),
            'banner_height_mobile' => Setting::get('banner_height_mobile', 240),
            'banner_font_desktop' => Setting::get('banner_font_desktop', 4.2),
            'banner_font_mobile' => Setting::get('banner_font_mobile', 2.3),
            'hotline_number' => Setting::get('hotline_number'),
            'whatsapp_number' => Setting::get('whatsapp_number'),
            'facebook_url' => Setting::get('facebook_url'),
            'container_width' => Setting::get('container_width', '1280'),
            'instagram_url' => Setting::get('instagram_url'),
            'youtube_url' => Setting::get('youtube_url'),
            'tiktok_url' => Setting::get('tiktok_url'),
            'contact_email' => Setting::get('contact_email'),
            'contact_address' => Setting::get('contact_address'),
            'footer_about' => Setting::get('footer_about'),
            'footer_payments' => Setting::get('footer_payments', 'বিকাশ, নগদ, রকেট, ক্যাশ অন ডেলিভারি'),
            'features_enabled' => (bool) Setting::get('features_enabled', true),
            'admin_theme' => \App\Support\Ui::adminTheme(),
            'ui_wishlist' => \App\Support\Ui::on('wishlist'),
            'txt_search' => Setting::get('txt_search'),
            'txt_call_order' => Setting::get('txt_call_order'),
            'txt_track_order' => Setting::get('txt_track_order'),
            'txt_track_short' => Setting::get('txt_track_short'),
            'txt_tab_desc' => Setting::get('txt_tab_desc'),
            'txt_tab_return' => Setting::get('txt_tab_return'),
            'ui_return_policy' => \App\Support\Ui::on('return_policy'),
            'btn_card_order' => Setting::get('btn_card_order'),
            'btn_add_cart' => Setting::get('btn_add_cart'),
            'btn_buy_now' => Setting::get('btn_buy_now'),
            'btn_whatsapp' => Setting::get('btn_whatsapp'),
            'btn_call' => Setting::get('btn_call'),
            'ui_cart' => \App\Support\Ui::on('cart'),
            'ui_track' => \App\Support\Ui::on('track'),
            'ui_categories' => \App\Support\Ui::on('categories'),
            'ui_flash_sale' => \App\Support\Ui::on('flash_sale'),
            'feature_items' => Setting::featureItems(),
            'customer_login_enabled' => (bool) Setting::get('customer_login_enabled', true),
            'site_description' => Setting::get('site_description'),
            'product_return_policy' => Setting::get('product_return_policy'),

            // Facebook Pixel & Conversions API (CAPI)
            'fb_enabled' => (bool) Setting::get('fb_enabled', false),
            'fb_pixel_id' => Setting::get('fb_pixel_id'),
            'fb_access_token' => Setting::get('fb_access_token'),
            'fb_test_event_code' => Setting::get('fb_test_event_code'),

            // চ্যাটবট (Messenger / WhatsApp)
            'bot_enabled' => (bool) Setting::get('bot_enabled', false),
            'bot_provider' => Setting::get('bot_provider', 'anthropic'),
            'bot_api_key' => Setting::get('bot_api_key'),
            'bot_model' => Setting::get('bot_model'),
            'bot_instructions' => Setting::get('bot_instructions'),
            'bot_verify_token' => Setting::get('bot_verify_token') ?: \Illuminate\Support\Str::random(24),
            'fb_app_secret' => Setting::get('fb_app_secret'),
            'fb_page_token' => Setting::get('fb_page_token'),
            'wa_token' => Setting::get('wa_token'),
            'wa_phone_id' => Setting::get('wa_phone_id'),

            // Google Tag Manager
            'gtm_enabled' => (bool) Setting::get('gtm_enabled', false),
            'gtm_id' => Setting::get('gtm_id'),

            // Payment Gateway (COD only for now — placeholders for future SSLCommerz/Stripe)
            'cod_enabled' => (bool) Setting::get('cod_enabled', true),
            'sslcommerz_enabled' => (bool) Setting::get('sslcommerz_enabled', false),
            'sslcommerz_store_id' => Setting::get('sslcommerz_store_id'),
            'sslcommerz_store_password' => Setting::get('sslcommerz_store_password'),

            'bank_enabled' => (bool) Setting::get('bank_enabled', false),
            'bank_details' => Setting::get('bank_details'),
            'delivery_outside_dhaka_enabled' => (bool) Setting::get('delivery_outside_dhaka_enabled', true),
            'delivery_outside_dhaka_charge' => Setting::get('delivery_outside_dhaka_charge', 150),
            'delivery_near_dhaka_enabled' => (bool) Setting::get('delivery_near_dhaka_enabled', true),
            'delivery_near_dhaka_charge' => Setting::get('delivery_near_dhaka_charge', 100),
            'delivery_inside_dhaka_enabled' => (bool) Setting::get('delivery_inside_dhaka_enabled', true),
            'delivery_inside_dhaka_charge' => Setting::get('delivery_inside_dhaka_charge', 80),
            // Manual mobile banking (bKash / Nagad / Rocket)
            'bkash_enabled' => (bool) Setting::get('bkash_enabled', false),
            'bkash_number' => Setting::get('bkash_number'),
            'bkash_type' => Setting::get('bkash_type', 'send_money'),
            'nagad_enabled' => (bool) Setting::get('nagad_enabled', false),
            'nagad_number' => Setting::get('nagad_number'),
            'nagad_type' => Setting::get('nagad_type', 'send_money'),
            'rocket_enabled' => (bool) Setting::get('rocket_enabled', false),
            'rocket_number' => Setting::get('rocket_number'),
            'rocket_type' => Setting::get('rocket_type', 'send_money'),

            // AI & SMS
            'sms_enabled' => (bool) Setting::get('sms_enabled', false),
            'sms_api_key' => Setting::get('sms_api_key'),
            'sms_sender_id' => Setting::get('sms_sender_id'),
            'ai_call_enabled' => (bool) Setting::get('ai_call_enabled', false),
            'sms_api_url' => Setting::get('sms_api_url'),
            'sms_method' => Setting::get('sms_method'),
            'sms_body' => Setting::get('sms_body'),
            'sms_message' => Setting::get('sms_message'),
            'call_api_url' => Setting::get('call_api_url'),
            'call_api_key' => Setting::get('call_api_key'),
            'call_caller_id' => Setting::get('call_caller_id'),
            'call_method' => Setting::get('call_method'),
            'call_body' => Setting::get('call_body'),

            // Telegram order notification
            'telegram_enabled' => (bool) Setting::get('telegram_enabled', false),
            'telegram_bot_token' => Setting::get('telegram_bot_token'),
            'telegram_chat_id' => Setting::get('telegram_chat_id'),
            'telegram_connect_code' => Setting::get('telegram_connect_code'),

            // Security & Fraud
            'fraud_alert_high_return' => (bool) Setting::get('fraud_alert_high_return', true),
            'fraud_auto_block_repeat_orders' => (bool) Setting::get('fraud_auto_block_repeat_orders', true),

            // Theme & Typography
            'primary_color' => Setting::get('primary_color', '#16a34a'),
            'secondary_color' => Setting::get('secondary_color', '#0f172a'),
            'body_bg_color' => Setting::get('body_bg_color', '#f9fafb'),
            'product_image_height' => Setting::get('product_image_height', 'auto'),
            'product_title_font_size' => Setting::get('product_title_font_size', '0.875rem'),
            'product_price_font_size' => Setting::get('product_price_font_size', '1rem'),
            'product_button_font_size' => Setting::get('product_button_font_size', '0.875rem'),
            'product_compare_price_font_size' => Setting::get('product_compare_price_font_size', '0.75rem'),
            'section_heading_font_size' => Setting::get('section_heading_font_size', '1.5rem'),

            // Grid layout
            'flash_sale_ends_at' => Setting::get('flash_sale_ends_at'),
            'flash_sale_columns' => Setting::get('flash_sale_columns', 5),
            'all_products_columns' => Setting::get('all_products_columns', 5),
            'all_products_rows' => Setting::get('all_products_rows', 3),
        ]);
    }

    /** এই পেজে কোন কোন ট্যাব দেখাবে (সাবক্লাস পেজগুলো নিজের ট্যাব বেছে নেয়) */
    protected static function visibleTabs(): array
    {
        return ['general', 'branding', 'theme', 'product'];
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Settings')
                ->tabs(array_values(array_intersect_key([

                    'general' => Forms\Components\Tabs\Tab::make('সাধারণ সেটিংস')
                        ->icon('heroicon-o-adjustments-horizontal')
                        ->schema([
                            Forms\Components\Section::make('অ্যাডমিন প্যানেলের থিম')
                                ->description('শুধু অ্যাডমিন প্যানেলের রং ও সাইডবারের ডিজাইন বদলায়; কাস্টমারের সাইটে প্রভাব পড়ে না। সেভ করার পর পেজ রিফ্রেশ করুন।')
                                ->schema([
                                    Forms\Components\Radio::make('admin_theme')
                                        ->label('থিম')
                                        ->options([
                                            'ocean' => 'Ocean — নীল-টিল গ্র্যাডিয়েন্ট সাইডবার, কমলা অ্যাকসেন্ট (ডিফল্ট)',
                                            'emerald' => 'Emerald — গাঢ় সবুজ সাইডবার',
                                        ])
                                        ->default('ocean')
                                        ->inline(false),
                                ]),
                            Forms\Components\Section::make('সাইটের কন্টেইনার প্রস্থ')
                                ->description('হেডার, মেনু, পেজের কনটেন্ট ও ফুটার — সবকিছুর সর্বোচ্চ প্রস্থ। বড় মনিটরে সাইট কত চওড়া দেখাবে তা এখান থেকে ঠিক করুন। মোবাইলে কোনো পরিবর্তন হয় না।')
                                ->schema([
                                    Forms\Components\Select::make('container_width')
                                        ->label('কন্টেইনার প্রস্থ')
                                        ->native(false)
                                        ->options([
                                            '1152' => 'সংকীর্ণ — ১১৫২px',
                                            '1280' => 'স্ট্যান্ডার্ড — ১২৮০px (ডিফল্ট)',
                                            '1440' => 'চওড়া — ১৪৪০px',
                                            '1536' => 'অতি চওড়া — ১৫৩৬px',
                                            '100%' => 'ফুল উইডথ (পুরো স্ক্রিন)',
                                        ])
                                        ->default('1280')
                                        ->selectablePlaceholder(false),
                                ]),
                            Forms\Components\Section::make('সাইটের কোন অংশ দেখাবে / লুকাবে')
                                ->description('বন্ধ করলে ওই অংশ কাস্টমারের সাইট থেকে সম্পূর্ণ লুকিয়ে যাবে (হেডার, মোবাইল মেনু ও সংশ্লিষ্ট পেজসহ)।')
                                ->columns(2)
                                ->schema([
                                    Forms\Components\Toggle::make('ui_wishlist')->label('পছন্দের তালিকা (Favorite)')->helperText('হেডার ও মোবাইল মেনুর আইকন, প্রোডাক্টের হার্ট বাটন এবং পছন্দের পেজ।')->inline(false),
                                    Forms\Components\Toggle::make('ui_cart')->label('কার্ট আইকন')->helperText('শুধু হেডার ও মোবাইল মেনুর কার্ট আইকন লুকাবে; অর্ডার ও চেকআউট চালু থাকবে।')->inline(false),
                                    Forms\Components\Toggle::make('customer_login_enabled')->label('সাইন ইন / কাস্টমার একাউন্ট')->helperText('বন্ধ করলে সাইন ইন আইকন এবং /login, /register, /account বন্ধ হবে।')->inline(false),
                                    Forms\Components\Toggle::make('ui_track')->label('অর্ডার ট্র্যাকিং')->helperText('মোবাইল মেনু, ফুটার ও অন্যান্য লিংকসহ /track-order পেজ।')->inline(false),
                                    Forms\Components\Toggle::make('ui_categories')->label('ব্যানারের নিচের ক্যাটাগরি স্লাইডার')->inline(false),
                                    Forms\Components\Toggle::make('features_enabled')->label('ব্যানারের নিচের ফিচার স্ট্রিপ')->helperText('লেখা ও আইকন বদলাতে স্টোর ব্র্যান্ডিং ট্যাব দেখুন।')->inline(false),
                                    Forms\Components\Toggle::make('ui_flash_sale')->label('ফ্ল্যাশ সেল সেকশন')->inline(false),
                                ]),

                            Forms\Components\Section::make('সাইটের লেখা (টেক্সট)')
                                ->description('হেডার, ফুটার ও মোবাইল মেনুর লেখা নিজের মতো বদলান। খালি রাখলে ডিফল্ট লেখা থাকবে।')
                                ->columns(2)
                                ->schema([
                                    Forms\Components\TextInput::make('txt_search')->label('সার্চ বক্সের লেখা')->placeholder('পণ্য, ব্র্যান্ড এবং আরও খুঁজুন...'),
                                    Forms\Components\TextInput::make('txt_call_order')->label('হেডারের কল লেখা (হটলাইনের উপরে)')->placeholder('অর্ডার করতে কল করুন'),
                                    Forms\Components\TextInput::make('txt_track_order')->label('অর্ডার ট্র্যাক লেখা (ফুটার, ট্র্যাক পেজ)')->placeholder('অর্ডার ট্র্যাক করুন'),
                                    Forms\Components\TextInput::make('txt_track_short')->label('মোবাইল মেনুর ট্র্যাক লেখা (ছোট)')->placeholder('অর্ডার ট্র্যাক'),
                                ]),
                        ]),

                    'branding' => Forms\Components\Tabs\Tab::make('স্টোর ব্র্যান্ডিং')
                        ->icon('heroicon-o-building-storefront')
                        ->schema([
                            Forms\Components\TextInput::make('site_name')->label('Site Name')->required(),
                            Forms\Components\FileUpload::make('site_logo')->label('Site Logo')->image()->directory('settings')->imageEditor(),
                            Forms\Components\FileUpload::make('site_favicon')
                                ->label('Favicon (ব্রাউজার ট্যাব আইকন)')
                                ->image()
                                ->directory('settings')
                                ->helperText('বর্গাকার ছবি ভালো হয় (যেমন 512x512px)। খালি রাখলে Site Logo, সেটাও না থাকলে ডিফল্ট আইকন দেখাবে।'),

                            Forms\Components\Radio::make('banner_type')
                                ->label('হোমপেজ ব্যানার')
                                ->options([
                                    'static' => 'স্ট্যাটিক (একটাই ছবি)',
                                    'slider' => 'স্লাইড (একাধিক ছবি ঘুরে ঘুরে দেখাবে)',
                                    'split' => 'Static Banner',
                                ])
                                ->default('static')
                                ->live()
                                ->columnSpanFull(),

                            Forms\Components\FileUpload::make('banner_image')
                                ->label('Banner Image')
                                ->helperText(fn (callable $get) => $get('banner_type') === 'split' ? 'পুরো ব্যানারের ব্যাকগ্রাউন্ড ছবি দিন — বাম পাশ ফাঁকা/টেক্সট-ছাড়া রাখুন। বাম পাশের লেখা নিচের ঘরগুলো থেকে ছবির উপরে বসবে।' : null)
                                ->image()->directory('settings')->imageEditor()
                                ->visible(fn (callable $get) => in_array($get('banner_type'), ['static', 'split'], true)),

                            Forms\Components\Section::make('ব্যানারের বাম পাশের লেখা')
                                ->visible(fn (callable $get) => $get('banner_type') === 'split')
                                ->columnSpanFull()
                                ->columns(4)
                                ->schema([
                                    Forms\Components\TextInput::make('banner_eyebrow')->label('ছোট লেখা (উপরে)')->placeholder('YOUR ONE-STOP ONLINE SHOP')->columnSpan(2),
                                    Forms\Components\TextInput::make('banner_button_text')->label('বাটনের লেখা')->placeholder('SHOP NOW')->helperText('খালি রাখলে বাটন দেখাবে না')->columnSpan(2),
                                    Forms\Components\TextInput::make('banner_heading')->label('বড় হেডিং')->placeholder('Quality Products for a')->columnSpan(2),
                                    Forms\Components\TextInput::make('banner_heading_highlight')->label('হেডিংয়ের রঙিন অংশ (থিম কালার)')->placeholder('Better Life')->columnSpan(2),
                                    Forms\Components\Textarea::make('banner_subtext')->label('ছোট বর্ণনা')->helperText('Enter চাপলে নতুন লাইন হবে')->rows(2)->columnSpanFull(),
                                    Forms\Components\TextInput::make('banner_button_url')->label('বাটনের লিংক')->placeholder('#all-products')->columnSpan(2),
                                    Forms\Components\ColorPicker::make('banner_bg_color')->label('ব্যানার ব্যাকগ্রাউন্ড'),
                                    Forms\Components\ColorPicker::make('banner_text_color')->label('হেডিং/টেক্সটের রং'),
                                    Forms\Components\TextInput::make('banner_height_desktop')->label('ডেস্কটপে ব্যানারের উচ্চতা (px)')->numeric()->minValue(150)->maxValue(900)->suffix('px')->default(445),
                                    Forms\Components\TextInput::make('banner_height_mobile')->label('মোবাইলে ব্যানারের উচ্চতা (px)')->numeric()->minValue(120)->maxValue(700)->suffix('px')->default(240),
                                    Forms\Components\TextInput::make('banner_font_desktop')->label('ডেস্কটপে হেডিংয়ের ফন্ট সাইজ (rem)')->numeric()->step(0.1)->minValue(1)->maxValue(10)->suffix('rem')->default(4.2),
                                    Forms\Components\TextInput::make('banner_font_mobile')->label('মোবাইলে হেডিংয়ের ফন্ট সাইজ (rem)')->numeric()->step(0.1)->minValue(1)->maxValue(6)->suffix('rem')->default(2.3),
                                ]),

                            Forms\Components\FileUpload::make('banner_images')
                                ->label('Banner Images (একাধিক)')
                                ->image()->directory('settings')->multiple()->reorderable()
                                ->visible(fn (callable $get) => $get('banner_type') === 'slider')
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('hotline_number')->label('Hotline Number'),
                            Forms\Components\TextInput::make('whatsapp_number')->label('WhatsApp Number')->placeholder('8801XXXXXXXXX')->helperText('দেশের কোডসহ দিন (880...)। 01XXXXXXXXX দিলেও সাইট নিজে থেকে ঠিক করে নেবে।'),
                            Forms\Components\Repeater::make('feature_items')
                                ->label('ফিচার স্ট্রিপ (আইকন + লেখা)')
                                ->schema([
                                    Forms\Components\Select::make('icon')->label('আইকন')->options(Setting::FEATURE_ICONS)->default('tag')->required(),
                                    Forms\Components\TextInput::make('title')->label('টাইটেল')->required()->maxLength(40),
                                    Forms\Components\TextInput::make('subtitle')->label('ছোট লেখা')->maxLength(60),
                                ])
                                ->columns(3)
                                ->maxItems(4)
                                ->reorderable()
                                ->collapsible()
                                ->itemLabel(fn (array $state) => $state['title'] ?? null)
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('facebook_url')->label('Facebook Page URL')->url(),
                            Forms\Components\TextInput::make('instagram_url')->label('Instagram URL (ফুটার)')->url(),
                            Forms\Components\TextInput::make('youtube_url')->label('YouTube URL (ফুটার)')->url(),
                            Forms\Components\TextInput::make('tiktok_url')->label('TikTok URL (ফুটার)')->url(),
                            Forms\Components\TextInput::make('contact_email')->label('ইমেইল (ফুটার)')->email(),
                            Forms\Components\TextInput::make('contact_address')->label('ঠিকানা (ফুটার)'),
                            Forms\Components\Textarea::make('footer_about')->label('ফুটারের সংক্ষিপ্ত পরিচিতি')->rows(2)->maxLength(200)->columnSpanFull(),
                            Forms\Components\TextInput::make('footer_payments')->label('ফুটারে পেমেন্ট মাধ্যম (কমা দিয়ে লিখুন)')->columnSpanFull(),
                            Forms\Components\Textarea::make('site_description')
                                ->label('সাইট বর্ণনা (SEO / Facebook লিংক প্রিভিউ)')
                                ->helperText('গুগল সার্চ এবং ফেসবুকে লিংক শেয়ার করলে এই লেখাটা দেখাবে। ১৫০-১৬০ অক্ষরের মধ্যে রাখুন।')
                                ->rows(3)
                                ->columnSpanFull(),
                            Forms\Components\RichEditor::make('product_return_policy')
                                ->label('রিটার্ন পলিসি (প্রোডাক্ট পেজের "রিটার্ন পলিসি" ট্যাব)')
                                ->helperText('খালি রাখলে একটা ডিফল্ট লেখা দেখাবে। সব প্রোডাক্টে একই লেখা যাবে।')
                                ->toolbarButtons(['h2', 'h3', 'bold', 'italic', 'bulletList', 'orderedList', 'link', 'undo', 'redo'])
                                ->columnSpanFull(),
                        ])->columns(2),

                    'payment' => Forms\Components\Tabs\Tab::make('পেমেন্ট গেটওয়ে')
                        ->icon('heroicon-o-credit-card')
                        ->schema([
                            Forms\Components\Section::make('🚚 ডেলিভারি চার্জ')
                                ->description('প্রতিটি এলাকার চার্জ নিজে ঠিক করুন। যে এলাকায় ডেলিভারি দেবেন না, সেটার সুইচ বন্ধ করুন — চেকআউটে দেখাবে না।')
                                ->schema([
                                    Forms\Components\Toggle::make('delivery_outside_dhaka_enabled')->label('ঢাকার বাহিরে')->default(true),
                                    Forms\Components\TextInput::make('delivery_outside_dhaka_charge')->label('চার্জ (৳)')->numeric()->minValue(0)->default(150),
                                    Forms\Components\Toggle::make('delivery_near_dhaka_enabled')->label('ঢাকার পার্শ্ববর্তী')->default(true),
                                    Forms\Components\TextInput::make('delivery_near_dhaka_charge')->label('চার্জ (৳)')->numeric()->minValue(0)->default(100),
                                    Forms\Components\Toggle::make('delivery_inside_dhaka_enabled')->label('ঢাকার ভিতরে')->default(true),
                                    Forms\Components\TextInput::make('delivery_inside_dhaka_charge')->label('চার্জ (৳)')->numeric()->minValue(0)->default(80),
                                ])->columns(2)->columnSpanFull(),

                            Forms\Components\Toggle::make('cod_enabled')->label('Cash on Delivery (COD)')->default(true)->columnSpanFull(),

                            Forms\Components\Section::make('মোবাইল ব্যাংকিং (ম্যানুয়াল — bKash / Nagad / Rocket)')
                                ->description('চেকআউটে কাস্টমার আপনার নম্বরে টাকা পাঠিয়ে TrxID ও প্রেরকের নম্বর দেবে। অর্ডার পেজে TrxID মিলিয়ে "পেমেন্ট যাচাই হয়েছে" টগল অন করবেন। নম্বর খালি থাকলে ওই মেথড চেকআউটে দেখাবে না।')
                                ->schema([
                                    Forms\Components\Toggle::make('bkash_enabled')->label('bKash চালু করুন')->columnSpanFull(),
                                    Forms\Components\TextInput::make('bkash_number')->label('bKash নম্বর')->placeholder('01XXXXXXXXX'),
                                    Forms\Components\Select::make('bkash_type')->label('নম্বরের ধরন')
                                        ->options(['send_money' => 'Send Money (পার্সোনাল)', 'payment' => 'Payment (মার্চেন্ট)'])
                                        ->default('send_money')->native(false),

                                    Forms\Components\Toggle::make('nagad_enabled')->label('Nagad চালু করুন')->columnSpanFull(),
                                    Forms\Components\TextInput::make('nagad_number')->label('Nagad নম্বর')->placeholder('01XXXXXXXXX'),
                                    Forms\Components\Select::make('nagad_type')->label('নম্বরের ধরন')
                                        ->options(['send_money' => 'Send Money (পার্সোনাল)', 'payment' => 'Payment (মার্চেন্ট)'])
                                        ->default('send_money')->native(false),

                                    Forms\Components\Toggle::make('rocket_enabled')->label('Rocket চালু করুন')->columnSpanFull(),
                                    Forms\Components\TextInput::make('rocket_number')->label('Rocket নম্বর')->placeholder('01XXXXXXXXX-X'),
                                    Forms\Components\Select::make('rocket_type')->label('নম্বরের ধরন')
                                        ->options(['send_money' => 'Send Money (পার্সোনাল)', 'payment' => 'Payment (মার্চেন্ট)'])
                                        ->default('send_money')->native(false),
                                ])->columns(2)->columnSpanFull(),

                            Forms\Components\Section::make('🏦 ব্যাংক ট্রান্সফার (ম্যানুয়াল)')
                                ->description('কাস্টমার আপনার ব্যাংক অ্যাকাউন্টে টাকা পাঠিয়ে ট্রানজেকশন আইডি ও প্রেরকের তথ্য দেবে। অ্যাকাউন্টের বিবরণ না দিলে এটা চেকআউটে দেখাবে না।')
                                ->schema([
                                    Forms\Components\Toggle::make('bank_enabled')->label('ব্যাংক ট্রান্সফার চালু করুন')->columnSpanFull(),
                                    Forms\Components\Textarea::make('bank_details')->label('অ্যাকাউন্টের বিবরণ')->rows(4)->columnSpanFull()
                                        ->placeholder("ব্যাংক: ডাচ-বাংলা ব্যাংক\nঅ্যাকাউন্ট নাম: আপনার নাম\nঅ্যাকাউন্ট নম্বর: 1234567890\nশাখা: ধানমন্ডি"),
                                ])->columns(2)->columnSpanFull(),

                            Forms\Components\Section::make('SSLCommerz (অটো গেটওয়ে — এখনো চালু হয়নি)')
                                ->schema([
                                    Forms\Components\Toggle::make('sslcommerz_enabled')->label('SSLCommerz'),
                                    Forms\Components\TextInput::make('sslcommerz_store_id')->label('Store ID'),
                                    Forms\Components\TextInput::make('sslcommerz_store_password')->label('Store Password')->password()->revealable(),
                                ])->columns(3)->columnSpanFull()->collapsed(),
                        ])->columns(2),

                    'ai_sms' => Forms\Components\Tabs\Tab::make('এআই ও এসএমএস')
                        ->icon('heroicon-o-cpu-chip')
                        ->schema([
                            Forms\Components\Section::make('📩 অর্ডার কনফার্মেশন SMS')
                                ->description('অর্ডার হলেই কাস্টমারের ফোনে SMS যাবে। যেকোনো SMS প্রোভাইডারের API দিয়ে কাজ করে — প্রোভাইডারের ডকুমেন্টেশন থেকে API URL বসান। সুইচ অন + API URL দিলেই চালু হবে।')
                                ->schema([
                                    Forms\Components\Toggle::make('sms_enabled')->label('SMS চালু করুন')->columnSpanFull(),
                                    Forms\Components\TextInput::make('sms_api_key')->label('API Key')->password()->revealable(),
                                    Forms\Components\TextInput::make('sms_sender_id')->label('Sender ID'),
                                    Forms\Components\TextInput::make('sms_api_url')->label('API URL')->columnSpanFull()
                                        ->placeholder('https://প্রোভাইডার.com/api?api_key={api_key}&senderid={sender_id}&number={phone}&message={message}')
                                        ->helperText('ব্যবহার করা যায়: {api_key} {sender_id} {phone} {message} {name} {order_number} {total}'),
                                    Forms\Components\Select::make('sms_method')->label('Method')->options(['GET' => 'GET', 'POST' => 'POST'])->default('GET')->native(false),
                                    Forms\Components\Textarea::make('sms_body')->label('POST বডি (শুধু POST হলে)')->rows(2)
                                        ->placeholder('api_key={api_key}&senderid={sender_id}&number={phone}&message={message}  অথবা JSON  {"to":"{phone}","text":"{message}"}'),
                                    Forms\Components\Textarea::make('sms_message')->label('SMS এর লেখা')->rows(2)->columnSpanFull()
                                        ->placeholder('আপনার অর্ডার {order_number} গ্রহণ করা হয়েছে। মোট ৳{total}। ধন্যবাদ।'),
                                ])->columns(2)->columnSpanFull(),

                            Forms\Components\Section::make('📞 অর্ডার কনফার্মেশন কল (AI/IVR)')
                                ->description('অর্ডার হলে কাস্টমারের নম্বরে অটো কল ট্রিগার হবে। এর জন্য একটা Voice/IVR কল সার্ভিস লাগবে — তাদের "কল ট্রিগার" API এর URL বসান। সুইচ অন + API URL দিলেই চালু হবে।')
                                ->schema([
                                    Forms\Components\Toggle::make('ai_call_enabled')->label('AI Call চালু করুন')->columnSpanFull(),
                                    Forms\Components\TextInput::make('call_api_key')->label('API Key / Token')->password()->revealable(),
                                    Forms\Components\TextInput::make('call_caller_id')->label('Caller ID / নম্বর'),
                                    Forms\Components\TextInput::make('call_api_url')->label('API URL')->columnSpanFull()
                                        ->placeholder('https://প্রোভাইডার.com/api/call?key={api_key}&to={phone}&caller={sender_id}')
                                        ->helperText('ব্যবহার করা যায়: {api_key} {sender_id} (=Caller ID) {phone} {name} {order_number} {total}'),
                                    Forms\Components\Select::make('call_method')->label('Method')->options(['GET' => 'GET', 'POST' => 'POST'])->default('GET')->native(false),
                                    Forms\Components\Textarea::make('call_body')->label('POST বডি (শুধু POST হলে)')->rows(2)
                                        ->placeholder('{"to":"{phone}","caller_id":"{sender_id}","order":"{order_number}"}'),
                                ])->columns(2)->columnSpanFull(),
                        ])->columns(2),

                    'facebook' => Forms\Components\Tabs\Tab::make('ফেসবুক পিক্সেল ও CAPI')
                        ->icon('heroicon-o-megaphone')
                        ->schema([
                            Forms\Components\Section::make('Facebook Pixel + Conversions API')
                                ->description(
                                    'Pixel (ব্রাউজার থেকে) আর Conversions API (সার্ভার থেকে) — দুটো একসাথে চালু থাকলে Facebook '
                                    . 'iOS14+/Ad-blocker এর কারণে হারানো ডেটাও ফিরে পায়, ফলে Event Match Quality বাড়ে, '
                                    . 'বিজ্ঞাপনের অপ্টিমাইজেশন ভালো হয় এবং Cost Per Result কমে।'
                                )
                                ->schema([
                                    Forms\Components\Toggle::make('fb_enabled')
                                        ->label('Facebook Pixel + Conversions API চালু করুন')
                                        ->live()
                                        ->columnSpanFull(),

                                    Forms\Components\TextInput::make('fb_pixel_id')
                                        ->label('Pixel ID')
                                        ->helperText('Meta Events Manager > Data Sources > আপনার Pixel থেকে সংখ্যাটি কপি করুন।')
                                        ->visible(fn (callable $get) => $get('fb_enabled')),

                                    Forms\Components\TextInput::make('fb_access_token')
                                        ->label('Conversions API Access Token')
                                        ->password()->revealable()
                                        ->helperText('Events Manager > Settings > Conversions API থেকে "Generate access token" করুন (সিস্টেম ইউজার দিয়ে বানালে মেয়াদ শেষ হবে না)।')
                                        ->visible(fn (callable $get) => $get('fb_enabled')),

                                    Forms\Components\TextInput::make('fb_test_event_code')
                                        ->label('Test Event Code (ঐচ্ছিক)')
                                        ->helperText('Events Manager > Test Events ট্যাবে কোডটি পাবেন। লাইভে যাওয়ার আগে ইভেন্ট ঠিকমতো আসছে কিনা যাচাই করতে ব্যবহার করুন, তারপর খালি করে দিন।')
                                        ->visible(fn (callable $get) => $get('fb_enabled')),
                                ])->columns(2),

                            Forms\Components\Section::make('Google Tag Manager')
                                ->description('GTM কন্টেইনার যোগ করলে Google Analytics, Google Ads, TikTok Pixel ইত্যাদি ট্যাগ কোড না ছুঁয়ে GTM ড্যাশবোর্ড থেকেই চালানো যায়। সব পেজে (ল্যান্ডিং পেজসহ) বসবে।')
                                ->schema([
                                    Forms\Components\Toggle::make('gtm_enabled')
                                        ->label('Google Tag Manager চালু করুন')
                                        ->live()
                                        ->columnSpanFull(),

                                    Forms\Components\TextInput::make('gtm_id')
                                        ->label('GTM Container ID')
                                        ->placeholder('GTM-XXXXXXX')
                                        ->regex('/^GTM-[A-Z0-9]{4,10}$/')
                                        ->validationMessages(['regex' => 'ফরম্যাট হবে GTM-XXXXXXX (বড় হাতের অক্ষর ও সংখ্যা)।'])
                                        ->helperText('tagmanager.google.com এ আপনার কন্টেইনারের ID (GTM- দিয়ে শুরু) কপি করুন।')
                                        ->required(fn (callable $get) => (bool) $get('gtm_enabled'))
                                        ->visible(fn (callable $get) => $get('gtm_enabled')),
                                ])->columns(2),
                        ]),

                    'chatbot' => Forms\Components\Tabs\Tab::make('চ্যাটবট (Messenger / WhatsApp)')
                        ->icon('heroicon-o-chat-bubble-left-right')
                        ->schema([
                            Forms\Components\Section::make('AI চ্যাটবট')
                                ->description('কাস্টমার Messenger বা WhatsApp এ মেসেজ করলে AI দাম/স্টক দেখে উত্তর দেবে এবং কনফার্ম পেলে অর্ডার নেবে। অর্ডার সবসময় "পেন্ডিং" হয়ে ঢোকে — আপনি কল করে যাচাই করে কনফার্ম করবেন।')
                                ->schema([
                                    Forms\Components\Toggle::make('bot_enabled')->label('চ্যাটবট চালু করুন')->columnSpanFull(),
                                    Forms\Components\Select::make('bot_provider')->label('AI সার্ভিস')->options(['anthropic' => 'Claude (Anthropic)', 'openai' => 'OpenAI (GPT)'])->live()->required(),
                                    Forms\Components\TextInput::make('bot_model')->label('মডেল (ঐচ্ছিক)')
                                        ->placeholder(fn (callable $get) => $get('bot_provider') === 'openai' ? 'gpt-4o-mini' : 'claude-haiku-4-5')
                                        ->helperText('খালি রাখলে সস্তা ডিফল্ট মডেল ব্যবহার হবে।'),
                                    Forms\Components\TextInput::make('bot_api_key')->label('AI API Key')->password()->revealable()->columnSpanFull()
                                        ->helperText('console.anthropic.com বা platform.openai.com থেকে নেওয়া Key। খরচ আপনার ঐ অ্যাকাউন্ট থেকে কাটবে।'),
                                    Forms\Components\Textarea::make('bot_instructions')->label('অতিরিক্ত নির্দেশনা (ঐচ্ছিক)')->rows(4)->columnSpanFull()
                                        ->helperText('যেমন: "ডেলিভারি ২-৩ দিনে হয়", "রিটার্ন ৭ দিনের মধ্যে", "ঢাকার ভিতরে ১ দিনে"। এখানে যা লিখবেন বট শুধু সেটাই বলবে — না লিখলে সময়/পলিসি নিয়ে অনুমান করবে না।'),
                                ])->columns(2),

                            Forms\Components\Section::make('Meta (Facebook) সংযোগ')
                                ->description('developers.facebook.com এ অ্যাপ বানিয়ে Messenger/WhatsApp প্রোডাক্ট যোগ করুন। Webhook URL ও Verify Token নিচে দেওয়া আছে।')
                                ->schema([
                                    Forms\Components\Placeholder::make('wh_urls')->label('Webhook URL')->columnSpanFull()
                                        ->content(fn () => new \Illuminate\Support\HtmlString(
                                            'Messenger: <code>' . e(url('/webhook/messenger')) . '</code><br>WhatsApp: <code>' . e(url('/webhook/whatsapp')) . '</code>'
                                        )),
                                    Forms\Components\TextInput::make('bot_verify_token')->label('Verify Token')
                                        ->helperText('Meta এ Webhook সেভ করার সময় এই লেখাটাই দিন (যেকোনো গোপন শব্দও দিতে পারেন)।'),
                                    Forms\Components\TextInput::make('fb_app_secret')->label('App Secret')->password()->revealable()
                                        ->helperText('অ্যাপ সেটিংস > Basic > App Secret। এটা ছাড়া কোনো মেসেজ গ্রহণ হবে না (নিরাপত্তার জন্য)।'),
                                    Forms\Components\TextInput::make('fb_page_token')->label('Messenger Page Access Token')->password()->revealable()
                                        ->helperText('Messenger > Access Tokens থেকে পেজ সিলেক্ট করে Generate।'),
                                    Forms\Components\TextInput::make('wa_token')->label('WhatsApp Access Token')->password()->revealable()
                                        ->helperText('স্থায়ী (System User) টোকেন দিন, নইলে ২৪ ঘণ্টায় মেয়াদ শেষ হয়।'),
                                    Forms\Components\TextInput::make('wa_phone_id')->label('WhatsApp Phone Number ID'),
                                ])->columns(2),
                        ]),

                    'telegram' => Forms\Components\Tabs\Tab::make('টেলিগ্রাম নোটিফিকেশন')
                        ->icon('heroicon-o-paper-airplane')
                        ->schema([
                            Forms\Components\Placeholder::make('telegram_info')
                                ->label('')
                                ->content('নতুন অর্ডার এলে আপনার মোবাইলের Telegram এ পপআপ নোটিফিকেশন আসবে। @BotFather এ /newbot দিয়ে বট বানিয়ে Token নিন, বটকে একবার /start দিন, তারপর https://api.telegram.org/bot<TOKEN>/getUpdates খুলে chat id নিন।')
                                ->columnSpanFull(),

                            Forms\Components\Toggle::make('telegram_enabled')
                                ->label('Telegram নোটিফিকেশন চালু করুন')
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('telegram_bot_token')
                                ->label('Bot Token')
                                ->password()->revealable(),

                            Forms\Components\TextInput::make('telegram_chat_id')
                                ->label('Chat ID')
                                ->helperText('গ্রুপ হলে আইডি -100... দিয়ে শুরু হয়।'),

                            Forms\Components\Hidden::make('telegram_connect_code'),

                            Forms\Components\Section::make('⚡ অটো কানেক্ট (Chat ID খুঁজতে হবে না)')
                                ->description('১) উপরে Bot Token বসান  ২) "১. বট খুলুন" চাপুন → Telegram এ Start চাপুন  ৩) ফিরে এসে "২. কানেক্ট সম্পন্ন করুন" চাপুন। Chat ID নিজে বসে যাবে।')
                                ->schema([
                                    Forms\Components\Actions::make([
                                        Forms\Components\Actions\Action::make('telegram_open')
                                            ->label('১. বট খুলুন')
                                            ->icon('heroicon-o-arrow-top-right-on-square')
                                            ->color('info')
                                            ->action(function (\Filament\Forms\Set $set) {
                                                [$user, $err] = \App\Services\TelegramService::botUsername($this->data['telegram_bot_token'] ?? null);
                                                if (! $user) {
                                                    Notification::make()->title($err)->danger()->send();

                                                    return;
                                                }
                                                $code = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(12));
                                                $set('telegram_connect_code', $code);
                                                \App\Models\Setting::set('telegram_connect_code', $code);

                                                Notification::make()
                                                    ->title('বট পাওয়া গেছে: @' . $user)
                                                    ->body('নিচের বাটনে Telegram খুলে Start চাপুন, তারপর "২. কানেক্ট সম্পন্ন করুন" চাপুন।')
                                                    ->success()
                                                    ->persistent()
                                                    ->actions([
                                                        \Filament\Notifications\Actions\Action::make('open')
                                                            ->label('Telegram এ খুলুন')
                                                            ->button()
                                                            ->url("https://t.me/{$user}?start={$code}", shouldOpenInNewTab: true)
                                                            ->close(),
                                                    ])
                                                    ->send();
                                            }),

                                        Forms\Components\Actions\Action::make('telegram_finish')
                                            ->label('২. কানেক্ট সম্পন্ন করুন')
                                            ->icon('heroicon-o-check-circle')
                                            ->color('success')
                                            ->action(function (\Filament\Forms\Set $set) {
                                                $token = $this->data['telegram_bot_token'] ?? null;
                                                $code = (string) ($this->data['telegram_connect_code'] ?? '');
                                                [$chatId, $err, $title] = \App\Services\TelegramService::detectChat($token, $code);

                                                if (! $chatId) {
                                                    Notification::make()->title($err)->warning()->send();

                                                    return;
                                                }

                                                $set('telegram_chat_id', $chatId);
                                                $set('telegram_enabled', true);
                                                \App\Models\Setting::set('telegram_bot_token', $token);
                                                \App\Models\Setting::set('telegram_chat_id', $chatId);
                                                \App\Models\Setting::set('telegram_enabled', true);
                                                \App\Models\Setting::set('telegram_connect_code', '');
                                                $set('telegram_connect_code', '');

                                                [, $msg] = \App\Services\TelegramService::sendTest($token, $chatId);
                                                Notification::make()->title('✅ কানেক্ট হয়েছে' . ($title ? ": {$title}" : ''))->body($msg)->success()->send();
                                            }),
                                    ]),
                                ])->columnSpanFull()->compact(),

                            Forms\Components\Actions::make([
                                Forms\Components\Actions\Action::make('telegram_test')
                                    ->label('টেস্ট মেসেজ পাঠান')
                                    ->icon('heroicon-o-paper-airplane')
                                    ->color('gray')
                                    ->action(function () {
                                        [$ok, $msg] = \App\Services\TelegramService::sendTest(
                                            $this->data['telegram_bot_token'] ?? null,
                                            $this->data['telegram_chat_id'] ?? null,
                                        );

                                        Notification::make()->title($msg)->{$ok ? 'success' : 'danger'}()->send();
                                    }),
                            ])->columnSpanFull(),
                        ])->columns(2),

                    'security' => Forms\Components\Tabs\Tab::make('সিকিউরিটি ও ফ্রড')
                        ->icon('heroicon-o-shield-check')
                        ->schema([
                            Forms\Components\Placeholder::make('info')
                                ->label('')
                                ->content('কাস্টমার ব্ল্যাকলিস্ট হলো এমন একটি ডেটাবেজ, যার মাধ্যমে ফেক বা রিটার্ন করা কাস্টমারদের ট্র্যাক করা যায়। ব্ল্যাকলিস্ট তালিকা ম্যানেজ করতে Settings গ্রুপের "Blacklist" মেনুতে যান।'),

                            Forms\Components\Toggle::make('fraud_alert_high_return')
                                ->label('কোনো কাস্টমারের পূর্ববর্তী কুরিয়ার রিটার্ন রেট ৩০% এর বেশি হলে অর্ডার পেজে এলার্ট দেখাবে'),

                            Forms\Components\Toggle::make('fraud_auto_block_repeat_orders')
                                ->label('একই ফোন নম্বর থেকে ১ ঘণ্টায় ৩টির বেশি অর্ডার আসলে অটো-ব্লক করবে'),
                        ]),

                    'theme' => Forms\Components\Tabs\Tab::make('থিম ও টাইপোগ্রাফি')
                        ->icon('heroicon-o-swatch')
                        ->schema([
                            Forms\Components\Section::make('ওয়েবসাইট কালার')->schema([
                                Forms\Components\ColorPicker::make('primary_color')
                                    ->label('প্রাইমারি কালার (বাটন, দাম, লিংক)'),
                                Forms\Components\ColorPicker::make('secondary_color')
                                    ->label('সেকেন্ডারি কালার (হেডার/ফুটার ব্যাকগ্রাউন্ড)'),
                                Forms\Components\ColorPicker::make('body_bg_color')
                                    ->label('বডি ব্যাকগ্রাউন্ড কালার (পুরো সাইটের পেছনের রঙ)')
                                    ->helperText('ডিফল্ট হালকা ধূসর (#f9fafb)। সাদা চাইলে #ffffff দিন।'),
                            ])->columns(2),

                            Forms\Components\Section::make('প্রোডাক্ট কন্টেন্ট সাইজ (Typography)')
                                ->description('প্রোডাক্ট কার্ডের ছবির উচ্চতা এবং লেখার সাইজ এখান থেকে নিয়ন্ত্রণ করুন। CSS ইউনিট সহ লিখুন, যেমন: auto, 0.875rem, 1rem')
                                ->schema([
                                    Forms\Components\TextInput::make('product_image_height')
                                        ->label('প্রোডাক্ট ছবির উচ্চতা')
                                        ->placeholder('auto')
                                        ->helperText('auto = ছবির নিজের অনুপাতে (ডিফল্ট)। নির্দিষ্ট উচ্চতা চাইলে যেমন: 18rem'),
                                    Forms\Components\TextInput::make('product_title_font_size')
                                        ->label('প্রোডাক্টের নামের ফন্ট সাইজ')
                                        ->placeholder('0.875rem'),
                                    Forms\Components\TextInput::make('product_price_font_size')
                                        ->label('দামের ফন্ট সাইজ')
                                        ->placeholder('1rem'),
                                    Forms\Components\TextInput::make('product_compare_price_font_size')
                                        ->label('পুরনো দাম (কাটা দাম) এর ফন্ট সাইজ')
                                        ->placeholder('0.75rem'),
                                    Forms\Components\TextInput::make('product_button_font_size')
                                        ->label('"অর্ডার করুন" বাটনের ফন্ট সাইজ')
                                        ->placeholder('0.875rem'),
                                    Forms\Components\TextInput::make('section_heading_font_size')
                                        ->label('সেকশন হেডিং ফন্ট সাইজ (Flash Sale, All Products)')
                                        ->placeholder('1.5rem'),
                                ])->columns(3),
                        ]),

                    'product' => Forms\Components\Tabs\Tab::make('প্রোডাক্ট')
                        ->icon('heroicon-o-cube')
                        ->schema([
                            Forms\Components\Section::make('গ্রিড লেআউট (কলাম ও রো)')
                                ->description('ডেস্কটপে কয়টা কলাম দেখাবে সেটা এখান থেকে ঠিক করুন। মোবাইলে স্বয়ংক্রিয়ভাবে কম কলামে দেখাবে।')
                                ->schema([
                                    Forms\Components\DateTimePicker::make('flash_sale_ends_at')
                                        ->label('Flash Sale শেষ হবে (কাউন্টডাউন)')
                                        ->seconds(false)
                                        ->helperText('বাংলাদেশ সময়ে দিন। তারিখ ও সময় দিলে Flash Sale-এর পাশে কাউন্টডাউন দেখাবে। খালি রাখলে কাউন্টডাউন দেখাবে না; সময় পেরিয়ে গেলে নিজে থেকে লুকিয়ে যাবে।'),

                                    Forms\Components\TextInput::make('flash_sale_columns')
                                        ->label('Flash Sale — ডেস্কটপে কলাম সংখ্যা')
                                        ->numeric()->minValue(2)->maxValue(8)->default(5),

                                    Forms\Components\TextInput::make('all_products_columns')
                                        ->label('All Products — ডেস্কটপে কলাম সংখ্যা')
                                        ->numeric()->minValue(2)->maxValue(8)->default(5),

                                    Forms\Components\TextInput::make('all_products_rows')
                                        ->label('All Products — প্রতি পেজে রো সংখ্যা')
                                        ->numeric()->minValue(1)->maxValue(10)->default(3)
                                        ->helperText('কলাম × রো = প্রতি পেজে মোট কতগুলো প্রোডাক্ট দেখাবে (পেজিনেশন)'),
                                ])->columns(3),

                            Forms\Components\Section::make('বাটনের লেখা')
                                ->description('প্রোডাক্ট কার্ড ও প্রোডাক্ট ডিটেইলস পেজের বাটনে যে লেখা দেখাবে। খালি রাখলে ডিফল্ট লেখা থাকবে।')
                                ->schema([
                                    Forms\Components\TextInput::make('btn_card_order')->label('প্রোডাক্ট কার্ডের বাটন')->placeholder('অর্ডার করুন'),
                                    Forms\Components\TextInput::make('btn_add_cart')->label('ডিটেইলস — কার্টে যোগ বাটন')->placeholder('কার্টে যোগ করুন'),
                                    Forms\Components\TextInput::make('btn_buy_now')->label('ডিটেইলস — এখনই কিনুন বাটন')->placeholder('অর্ডার করুন'),
                                    Forms\Components\TextInput::make('btn_whatsapp')->label('ডিটেইলস — WhatsApp বাটন')->placeholder('হোয়াটসঅ্যাপে অর্ডার করুন'),
                                    Forms\Components\TextInput::make('btn_call')->label('ডিটেইলস — কল বাটন')->placeholder('কল করে অর্ডার করুন'),
                                ])->columns(3),

                            Forms\Components\Section::make('প্রোডাক্ট ডিটেইলস পেজ')
                                ->schema([
                                    Forms\Components\TextInput::make('txt_tab_desc')->label('বর্ণনা ট্যাবের লেখা')->placeholder('বর্ণনা'),
                                    Forms\Components\TextInput::make('txt_tab_return')->label('রিটার্ন পলিসি ট্যাবের লেখা')->placeholder('রিটার্ন পলিসি'),
                                    Forms\Components\Toggle::make('ui_return_policy')
                                        ->label('Return Policy ট্যাব দেখান')
                                        ->helperText('বন্ধ করলে প্রোডাক্ট পেজে শুধু Description ট্যাব থাকবে।')
                                        ->inline(false),
                                ]),
                        ]),
                ], array_flip(static::visibleTabs()))))
                ->columnSpanFull(),
        ])->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        Setting::setMany($state);

        Notification::make()->title('সেটিংস সেভ হয়েছে')->success()->send();
    }
}

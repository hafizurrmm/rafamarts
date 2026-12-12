<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', \App\Models\Setting::get('site_name', config('shop.name')) . ' - ' . config('shop.tagline'))</title>

    {{-- SEO / social preview tags — these feed the title, description and image Facebook
         (and Google) show when a product link is shared or clicked from an ad, which
         affects click-through and perceived relevance/quality as much as the ad itself. --}}
    @php
        $metaDescription = trim($__env->yieldContent('meta_description')) ?: \App\Models\Setting::get('site_description', 'Shop More, Live Better — ' . \App\Models\Setting::get('site_name', config('shop.name')) . ' থেকে সেরা দামে কেনাকাটা করুন।');
        $metaImage = trim($__env->yieldContent('meta_image')) ?: null;
        $siteLogoForMeta = \App\Models\Setting::get('site_logo');
        $ogImage = $metaImage ?: ($siteLogoForMeta ? asset('storage/' . $siteLogoForMeta) : null);
    @endphp
    <meta name="description" content="{{ $metaDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', \App\Models\Setting::get('site_name', config('shop.name')))">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif

    @php
        $siteFavicon = \App\Models\Setting::get('site_favicon');
        $siteLogoForFavicon = \App\Models\Setting::get('site_logo');
        $faviconPath = $siteFavicon ?? $siteLogoForFavicon;
    @endphp
    @if($faviconPath)
        <link rel="icon" type="image/png" href="{{ asset('storage/' . $faviconPath) }}">
    @else
        {{-- Fallback favicon (a simple shopping-bag emoji) so the tab never shows a broken/missing icon
             before a logo/favicon is uploaded from Store Settings --}}
        <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🛍️</text></svg>">
    @endif

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Swiper (used for category slider, flash sale slider, and banner slider) --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Swiper/11.0.5/swiper-bundle.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Swiper/11.0.5/swiper-bundle.min.js" defer></script>

    @php
        $primaryColor = \App\Models\Setting::get('primary_color', '#16a34a');
        $secondaryColor = \App\Models\Setting::get('secondary_color', '#0f172a');
        $bodyBg = \App\Models\Setting::get('body_bg_color', '#f9fafb');
        if (! preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $bodyBg)) { $bodyBg = '#f9fafb'; }
        $productImageHeight = \App\Models\Setting::get('product_image_height', 'auto');
        $productTitleSize = \App\Models\Setting::get('product_title_font_size', '0.875rem');
        $productPriceSize = \App\Models\Setting::get('product_price_font_size', '1rem');
        $productButtonSize = \App\Models\Setting::get('product_button_font_size', '0.875rem');
        $productComparePriceSize = \App\Models\Setting::get('product_compare_price_font_size', '0.75rem');
        $sectionHeadingSize = \App\Models\Setting::get('section_heading_font_size', '1.5rem');
    @endphp

    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
        /* Settings → সাধারণ → কন্টেইনার প্রস্থ */
        .max-w-7xl { max-width: {{ in_array((string) \App\Models\Setting::get('container_width', '1280'), ['1152','1280','1440','1536'], true) ? \App\Models\Setting::get('container_width', '1280') . 'px' : (\App\Models\Setting::get('container_width') === '100%' ? '100%' : '1280px') }}; }

        :root {
            --brand-primary: {{ $primaryColor }};
            --brand-secondary: {{ $secondaryColor }};
            --body-bg: {{ $bodyBg }};
            --product-image-height: {{ $productImageHeight }};
            --product-title-size: {{ $productTitleSize }};
            --product-price-size: {{ $productPriceSize }};
            --product-button-size: {{ $productButtonSize }};
            --product-compare-price-size: {{ $productComparePriceSize }};
            --section-heading-size: {{ $sectionHeadingSize }};
        }

        .site-body { background-color: var(--body-bg) !important; }
        .brand-bg { background-color: var(--brand-primary) !important; }
        .brand-bg-secondary { background-color: var(--brand-secondary) !important; }
        .brand-text { color: var(--brand-primary) !important; }
        .wl-btn.active svg { fill: #e11d48; stroke: #e11d48; }
        .wl-btn.active { color: #e11d48; }
        .brand-border { border-color: var(--brand-primary) !important; }
        .brand-hover-text:hover { color: var(--brand-primary) !important; }
        .product-image { height: var(--product-image-height); width: 100%; object-fit: cover; }
        .product-title { font-size: calc(var(--product-title-size) * 0.9); line-height: 1.35; }
        .product-price { font-size: calc(var(--product-price-size) * 0.95); line-height: 1.2; }
        .product-button { font-size: calc(var(--product-button-size) * 0.9); }
        .product-compare-price { font-size: var(--product-compare-price-size); }
        @media (max-width: 640px) {
            .product-title { font-size: calc(var(--product-title-size) * 0.82); }
            .product-price { font-size: calc(var(--product-price-size) * 0.88); }
            .product-button { font-size: calc(var(--product-button-size) * 0.82); }
        }
        .section-heading { font-size: var(--section-heading-size); }
    </style>

    @if(\App\Models\Setting::get('fb_enabled', false))
        <link rel="preconnect" href="https://connect.facebook.net">
    @endif
    @include('partials.facebook-pixel')
    @include('partials.gtm-head')
</head>
<body class="site-body text-gray-800">
    @include('partials.gtm-body')

    @php
        $siteName = \App\Models\Setting::get('site_name', config('shop.name'));
        $siteLogo = \App\Models\Setting::get('site_logo');
        $hotline = \App\Models\Setting::get('hotline_number');
        $whatsapp = \App\Models\Setting::get('whatsapp_number');
        $facebookUrl = \App\Models\Setting::get('facebook_url');

        // Admin > Website > Menus থেকে বানানো মেনু। হেডার মেনু না থাকলে আগের মতো ক্যাটাগরিগুলোই নেভিগেশনে দেখায়।
        $navItems = \App\Models\Menu::tree('header');

        // শুধু HomeController/PageController $categories পাঠাত, তাই প্রোডাক্ট/কার্ট/চেকআউট পেজে মেনু বার ফাঁকা থাকত।
        // এখন লেআউট নিজেই (একই ক্যাশ থেকে, প্লেইন অ্যারে হিসেবে) ক্যাটাগরি এনে নেয়।
        if (empty($navItems) && ! isset($categories)) {
            try {
                $categories = \App\Models\Category::hydrate(\Illuminate\Support\Facades\Cache::remember('home:categories', now()->addHours(6), function () {
                    return \App\Models\Category::where('is_active', true)->orderBy('sort_order')->get()->toArray();
                }));
            } catch (\Throwable $e) {
                $categories = collect();
            }
        }

        if (empty($navItems)) {
            $navItems = collect($categories ?? [])->map(fn ($c) => [
                'label' => $c->name,
                'url' => route('home', ['category' => $c->slug]),
                'new_tab' => false,
                'children' => [],
            ])->all();
        }
        $navHasChildren = collect($navItems)->contains(fn ($i) => !empty($i['children']));
        $footerMenu = \App\Models\Menu::tree('footer');
        // ফুটার মেনু ফাঁকা থাকলে ডিফল্ট পেজগুলো (প্রকাশিত থাকলে) দেখাও
        if (empty($footerMenu)) {
            try {
                $footerMenu = \App\Models\Page::where('is_published', true)
                    ->whereIn('slug', ['about', 'privacy', 'return-policy', 'terms'])
                    ->get(['title', 'slug'])
                    ->sortBy(fn ($p) => array_search($p->slug, ['about', 'privacy', 'return-policy', 'terms']))
                    ->map(fn ($p) => ['label' => $p->title, 'url' => url('/' . $p->slug), 'new_tab' => false, 'children' => []])
                    ->values()->all();
            } catch (\Throwable $e) {
                $footerMenu = [];
            }
        }
    @endphp

    {{-- Top header: logo, search, phone, cart --}}
    <header class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
            {{-- মোবাইলে হ্যামবার্গার মেনু বাটন (ক্লিক করলে বাম পাশ থেকে ক্যাটাগরি মেনু খোলে) --}}
            <button type="button" id="mobile-menu-open" class="md:hidden -ml-1 p-1 text-gray-700 shrink-0" aria-label="মেনু খুলুন">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
                @if($siteLogo)
                    <img src="{{ asset('storage/' . $siteLogo) }}" alt="{{ $siteName }}" class="h-10 w-auto object-contain">
                @else
                    <span class="text-2xl font-extrabold text-slate-800">{{ $siteName }}</span>
                @endif
            </a>

            {{-- সার্চ বার (ডেস্কটপ): গোল কোণা, ডানে সবুজ সার্চ বাটন --}}
            <form action="{{ route('home') }}" method="GET" class="flex-1 max-w-[32rem] hidden md:flex">
                <div class="flex w-full rounded-xl border border-gray-300 bg-white overflow-hidden focus-within:ring-2 focus-within:border-transparent"
                     style="--tw-ring-color: var(--brand-primary)">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ \App\Models\Setting::get('txt_search') ?: 'পণ্য, ব্র্যান্ড এবং আরও খুঁজুন...' }}"
                           class="flex-1 min-w-0 px-4 py-2.5 text-gray-700 placeholder-gray-400 focus:outline-none bg-transparent">
                    <button type="submit" class="brand-bg text-white px-5 flex items-center justify-center hover:opacity-90" aria-label="সার্চ">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/>
                        </svg>
                    </button>
                </div>
            </form>

            <div class="flex items-center gap-5">
                @if($hotline)
                    {{-- ক্লিক করলে সরাসরি কল ওপেন হবে (মোবাইলে ডায়ালার) --}}
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}" class="hidden sm:flex items-center gap-2 text-sm hover:opacity-80">
                        <span class="w-10 h-10 rounded-full brand-bg text-white flex items-center justify-center shrink-0"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24c1.12.37 2.33.57 3.57.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1C10.61 21 3 13.39 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1.02l-2.2 2.2z"/></svg></span>
                        <div>
                            <div class="text-gray-500 leading-none">{{ \App\Models\Setting::get('txt_call_order') ?: 'অর্ডার করতে কল করুন' }}</div>
                            <div class="text-black font-bold">{{ $hotline }}</div>
                        </div>
                    </a>
                    {{-- মোবাইলে জায়গা কম, তাই শুধু ফোন আইকন --}}
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}" class="sm:hidden w-9 h-9 rounded-full brand-bg text-white flex items-center justify-center" aria-label="কল করুন"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24c1.12.37 2.33.57 3.57.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1C10.61 21 3 13.39 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1.02l-2.2 2.2z"/></svg></a>
                @endif
                {{-- সাইন ইন / আমার একাউন্ট --}}
                @if(\App\Http\Controllers\CustomerAuthController::enabled())
                    @php $authUser = auth()->user(); @endphp
                    <a href="{{ $authUser ? ($authUser->role === 'admin' ? url('/admin') : route('account.index')) : route('login') }}"
                       class="hidden md:flex items-center brand-text hover:opacity-80"
                       title="{{ $authUser ? 'আমার একাউন্ট' : 'সাইন ইন' }}" aria-label="{{ $authUser ? 'আমার একাউন্ট' : 'সাইন ইন' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z"/></svg>
                    </a>
                @endif
                @if(\App\Support\Ui::on('wishlist'))
                {{-- পছন্দের তালিকা (Wishlist) — ব্রাউজারে সেভ থাকে --}}
                <a href="{{ route('wishlist.index') }}" class="hidden md:flex items-center hover:opacity-80" title="পছন্দের তালিকা" aria-label="পছন্দের তালিকা">
                    <span class="relative brand-text">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                        <span data-wl-count class="absolute -top-2 -right-3 brand-bg text-white text-[11px] font-bold rounded-full min-w-[1.25rem] h-5 px-1 flex items-center justify-center">0</span>
                    </span>
                </a>
                @endif
                @if(\App\Support\Ui::on('cart'))
                {{-- কার্ট: সবুজ কার্ট আইকন + গোল ব্যাজ, নিচে লেখা --}}
                <a href="{{ route('cart.index') }}" class="hidden md:flex items-center hover:opacity-80" title="কার্ট" aria-label="কার্ট">
                    <span class="relative">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 brand-text" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.994-4.705 2.602-7.189.077-.316-.173-.611-.498-.611H5.106M7.5 14.25L5.106 5.272M6 18.75a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
                        </svg>
                        <span class="absolute -top-2 -right-3 brand-bg text-white text-[11px] font-bold rounded-full min-w-[1.25rem] h-5 px-1 flex items-center justify-center">
                            {{ collect(session('cart', []))->sum('quantity') }}
                        </span>
                    </span>
                </a>
                @endif
            </div>
        </div>

        {{-- মোবাইল সার্চ বার (ডেস্কটপে উপরের হেডারে আছে) --}}
        <form action="{{ route('home') }}" method="GET" class="md:hidden px-4 pb-3">
            <div class="flex w-full rounded-xl border border-gray-300 bg-white overflow-hidden">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ \App\Models\Setting::get('txt_search') ?: 'পণ্য, ব্র্যান্ড এবং আরও খুঁজুন...' }}"
                       class="flex-1 min-w-0 px-3 py-2 text-sm text-gray-700 placeholder-gray-400 focus:outline-none bg-transparent">
                <button type="submit" class="brand-bg text-white px-4 flex items-center justify-center" aria-label="সার্চ">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/>
                    </svg>
                </button>
            </div>
        </form>

        {{-- Category nav bar --}}
        <nav class="brand-bg-secondary hidden md:block">
            {{-- ড্রপডাউন (সাবমেনু) থাকলে overflow-x-auto বাদ, নইলে ড্রপডাউন কেটে যায় --}}
            <div class="max-w-7xl mx-auto px-4 flex items-center gap-x-6 text-sm {{ $navHasChildren ? 'flex-wrap' : 'overflow-x-auto' }}">
                @foreach($navItems as $item)
                    @if(!empty($item['children']))
                        <div class="relative group">
                            <a href="{{ $item['url'] }}" @if($item['new_tab']) target="_blank" rel="noopener" @endif
                               class="text-white py-3 whitespace-nowrap hover:opacity-80 transition inline-flex items-center gap-1">
                                {{ $item['label'] }} <span class="text-[10px]">▾</span>
                            </a>
                            <div class="absolute left-0 top-full hidden group-hover:block group-focus-within:block bg-white text-gray-800 shadow-lg rounded-b min-w-[12rem] z-50 py-1">
                                @foreach($item['children'] as $child)
                                    <a href="{{ $child['url'] }}" @if($child['new_tab']) target="_blank" rel="noopener" @endif
                                       class="block px-4 py-2 whitespace-nowrap hover:bg-gray-100">{{ $child['label'] }}</a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <a href="{{ $item['url'] }}" @if($item['new_tab']) target="_blank" rel="noopener" @endif
                           class="text-white py-3 whitespace-nowrap hover:opacity-80 transition">
                            {{ $item['label'] }}
                        </a>
                    @endif
                @endforeach
            </div>
        </nav>
    </header>

    {{-- মোবাইল ক্যাটাগরি ড্রয়ার (হ্যামবার্গার আইকনে ক্লিক করলে খোলে) --}}
    <div id="mobile-menu-overlay" class="fixed inset-0 bg-black/50 z-[60] hidden md:hidden"></div>
    <aside id="mobile-menu" class="fixed top-0 left-0 h-full w-80 max-w-[88%] z-[70] shadow-2xl md:hidden flex flex-col brand-bg-secondary
                                   transform -translate-x-full transition-transform duration-300" aria-hidden="true">
        {{-- উপরে সাদা হেডার: লোগো + বন্ধ বাটন --}}
        <div class="bg-white flex items-center justify-between px-5 py-3 shrink-0">
            @if($siteLogo)
                <img src="{{ asset('storage/' . $siteLogo) }}" alt="{{ $siteName }}" class="h-9 w-auto object-contain">
            @else
                <span class="text-xl font-extrabold text-slate-800">{{ $siteName }}</span>
            @endif
            <button type="button" id="mobile-menu-close" class="p-1 text-gray-500 hover:text-gray-800" aria-label="মেনু বন্ধ করুন">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- মেনু আইটেম --}}
        <nav class="flex-1 overflow-y-auto px-5 pt-2">
            @foreach($navItems as $item)
                <a href="{{ $item['url'] }}" @if($item['new_tab']) target="_blank" rel="noopener" @endif
                   class="flex items-center justify-between py-4 border-b border-white/15 text-white font-semibold text-[16px] hover:text-white/80">
                    <span>{{ $item['label'] }}</span>
                    <svg class="w-5 h-5 text-white/60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </a>
                @foreach($item['children'] as $child)
                    <a href="{{ $child['url'] }}" @if($child['new_tab']) target="_blank" rel="noopener" @endif
                       class="block py-2.5 pl-5 border-b border-white/10 text-white/70 hover:text-white text-[14px]">
                        – {{ $child['label'] }}
                    </a>
                @endforeach
            @endforeach
        </nav>

        {{-- নিচে যোগাযোগ কার্ড: WhatsApp + কল --}}
        @php
            $drawerWa = null;
            if (!empty($whatsapp)) {
                $drawerWa = preg_replace('/\D/', '', $whatsapp);
                if (str_starts_with($drawerWa, '00')) { $drawerWa = substr($drawerWa, 2); }
                if (str_starts_with($drawerWa, '01') && strlen($drawerWa) === 11) { $drawerWa = '88' . $drawerWa; }
                elseif (str_starts_with($drawerWa, '1') && strlen($drawerWa) === 10) { $drawerWa = '880' . $drawerWa; }
            }
        @endphp
        <div class="shrink-0 px-5 pb-6 space-y-3">
            @if($drawerWa)
                <a href="https://wa.me/{{ $drawerWa }}" target="_blank" rel="noopener" class="flex items-center gap-3 p-4 rounded-2xl border border-white/20 bg-white/5 hover:bg-white/10">
                    <svg class="w-9 h-9 shrink-0" viewBox="0 0 24 24" fill="#25D366" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs text-white/70">WhatsApp-এ সরাসরি কথা বলুন</span>
                        <span class="block text-lg font-bold text-white leading-tight" style="font-family:Arial,Helvetica,sans-serif">{{ $whatsapp }}</span>
                    </span>
                    <svg class="w-5 h-5 text-white/60 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </a>
            @endif

            @if(\App\Http\Controllers\CustomerAuthController::enabled())
                @php $dUser = auth()->user(); @endphp
                @if($dUser)
                    <a href="{{ $dUser->role === 'admin' ? url('/admin') : route('account.index') }}"
                       class="block text-center py-3 rounded-xl font-bold text-gray-900 bg-white hover:bg-gray-100">আমার একাউন্ট</a>
                @else
                    <div class="grid grid-cols-2 gap-3">
                        <a href="{{ route('login') }}" class="text-center py-3 rounded-xl font-bold text-white border border-white/40 hover:bg-white/10">লগইন</a>
                        <a href="{{ route('register') }}" class="text-center py-3 rounded-xl font-bold text-gray-900 bg-white hover:bg-gray-100">রেজিস্ট্রেশন করুন</a>
                    </div>
                @endif
            @endif
        </div>
    </aside>

    {{-- Flash messages --}}
    <div class="max-w-7xl mx-auto px-4">
        @if(session('success'))
            <div class="mt-4 bg-green-100 text-green-800 px-4 py-3 rounded">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mt-4 bg-red-100 text-red-800 px-4 py-3 rounded">{{ session('error') }}</div>
        @endif
    </div>

    <main class="max-w-7xl mx-auto px-4 py-6">
        @yield('content')
    </main>

    {{-- Floating WhatsApp button --}}
    @if($whatsapp)
        @php
            // wa.me তে দেশের কোড (880) ছাড়া নম্বর কাজ করে না — 01XXXXXXXXX দিলেও নিজে থেকে 8801XXXXXXXXX বানিয়ে নেয়
            $waDigits = preg_replace('/\D/', '', $whatsapp);
            if (str_starts_with($waDigits, '00')) {
                $waDigits = substr($waDigits, 2);
            }
            if (str_starts_with($waDigits, '01') && strlen($waDigits) === 11) {
                $waDigits = '88' . $waDigits;
            } elseif (str_starts_with($waDigits, '1') && strlen($waDigits) === 10) {
                $waDigits = '880' . $waDigits;
            }
        @endphp
        <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener" aria-label="WhatsApp এ মেসেজ করুন"
           class="hidden md:flex fixed md:bottom-5 md:right-5 text-white rounded-full w-14 h-14 items-center justify-center shadow-lg z-50 hover:scale-105 transition-transform"
           style="background:#25D366;box-shadow:0 4px 14px rgba(37,211,102,.45)">
            <svg class="w-8 h-8" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        </a>
    @endif

    @php
        $fbAbout = \App\Models\Setting::get('footer_about');
        $fbEmail = \App\Models\Setting::get('contact_email');
        $fbAddr = \App\Models\Setting::get('contact_address');
        $fbPays = array_filter(array_map('trim', explode(',', (string) \App\Models\Setting::get('footer_payments', 'বিকাশ, নগদ, রকেট, ক্যাশ অন ডেলিভারি'))));
        $fbSocial = array_filter([
            'Facebook' => $facebookUrl,
            'Instagram' => \App\Models\Setting::get('instagram_url'),
            'YouTube' => \App\Models\Setting::get('youtube_url'),
            'TikTok' => \App\Models\Setting::get('tiktok_url'),
        ]);
        $fbCats = \App\Models\Category::where('is_active', true)->orderBy('sort_order')->limit(6)->get(['name', 'slug']);
    @endphp
    @php
        $fbIcons = [
            'Facebook' => '<path fill="currentColor" d="M22 12a10 10 0 10-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0022 12z"/>',
            'Instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor"/>',
            'YouTube' => '<rect x="2.5" y="5.5" width="19" height="13" rx="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path fill="currentColor" d="M10 9.2v5.6l4.8-2.8z"/>',
            'TikTok' => '<path fill="currentColor" d="M16.6 3h-3.1v12.4a2.59 2.59 0 11-1.86-2.48V9.78a5.7 5.7 0 105 5.65V9.2a7.3 7.3 0 004.26 1.36V7.5A4.3 4.3 0 0116.6 3z"/>',
        ];
        $fbTel = $hotline ? preg_replace('/[^0-9+]/', '', $hotline) : null;
        $fbWa = $whatsapp ? ($waDigits ?? preg_replace('/\D/', '', $whatsapp)) : null;
    @endphp
<footer class="brand-bg-secondary text-gray-100 mt-10 pb-16 md:pb-0">
        <div class="max-w-7xl mx-auto px-4 pt-12 pb-10 grid grid-cols-2 gap-x-6 gap-y-10 lg:grid-cols-12 lg:gap-x-10 text-sm">

            {{-- ১. ব্র্যান্ড --}}
            <div class="col-span-2 lg:col-span-4">
                @if($siteLogo)
                    <img src="{{ asset('storage/' . $siteLogo) }}" alt="{{ $siteName }}" class="h-11 w-auto bg-white rounded-lg px-2.5 py-1.5" loading="lazy">
                @else
                    <div class="text-2xl font-extrabold text-white">{{ $siteName }}</div>
                @endif
                <p class="mt-4 leading-7 text-gray-100/85 max-w-sm">{{ $fbAbout ?: 'আপনার বিশ্বস্ত অনলাইন শপ। সেরা পণ্য, সঠিক দাম, দ্রুত ডেলিভারি।' }}</p>

                @if($fbAddr)
                    <p class="mt-3 flex items-start gap-2 text-gray-100/85">
                        <svg class="w-4 h-4 mt-1 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                        <span>{{ $fbAddr }}</span>
                    </p>
                @endif
                @if($fbEmail)
                    <p class="mt-2 flex items-center gap-2 text-gray-100/85">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                        <a href="mailto:{{ $fbEmail }}" class="hover:text-white break-all">{{ $fbEmail }}</a>
                    </p>
                @endif

                @if($fbTel)
                    <a href="tel:{{ $fbTel }}" class="mt-5 flex items-center gap-3 max-w-xs rounded-xl border border-white/20 bg-white/5 px-3.5 py-3 hover:bg-white/10 transition group">
                        <span class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center text-white shrink-0"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/></svg></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-xs text-gray-100/75">যেকোনো প্রয়োজনে কল করুন</span>
                            <span class="block font-bold text-white text-base tracking-wide">{{ $hotline }}</span>
                        </span>
                        <svg class="w-4 h-4 text-gray-100/60 group-hover:translate-x-0.5 transition" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                    </a>
                @endif
            </div>

            {{-- ২. ক্যাটাগরি --}}
            <div class="lg:col-span-2 lg:col-start-6">
                <h3 class="text-xs font-semibold text-gray-100/60 mb-4">ক্যাটাগরি</h3>
                <ul class="space-y-3">
                    @foreach($fbCats as $c)
                        <li><a href="{{ route('home', ['category' => $c->slug]) }}" class="text-white/95 hover:text-white hover:underline underline-offset-4">{{ $c->name }}</a></li>
                    @endforeach
                </ul>
            </div>

            {{-- ৩. তথ্য ও সাহায্য --}}
            <div class="lg:col-span-2 lg:col-start-8">
                <h3 class="text-xs font-semibold text-gray-100/60 mb-4">তথ্য ও সাহায্য</h3>
                <ul class="space-y-3">
                    @if(\App\Support\Ui::on('track'))
                        <li><a href="{{ route('track.show') }}" class="text-white/95 hover:text-white hover:underline underline-offset-4">{{ \App\Models\Setting::get('txt_track_order') ?: 'অর্ডার ট্র্যাক করুন' }}</a></li>
                    @endif
                    @foreach($footerMenu ?? [] as $item)
                        <li><a href="{{ $item['url'] }}" @if($item['new_tab']) target="_blank" rel="noopener" @endif class="text-white/95 hover:text-white hover:underline underline-offset-4">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>

            {{-- ৪. আমাদের সাথে থাকুন + পেমেন্ট --}}
            <div class="col-span-2 lg:col-span-3 lg:col-start-10">
                @if(count($fbSocial))
                    <h3 class="text-xs font-semibold text-gray-100/60 mb-4">আমাদের সাথে থাকুন</h3>
                    <ul class="space-y-3">
                        @foreach($fbSocial as $label => $url)
                            <li><a href="{{ $url }}" target="_blank" rel="noopener" class="text-white/95 hover:text-white hover:underline underline-offset-4">{{ ['Facebook' => 'ফেসবুক', 'Instagram' => 'ইনস্টাগ্রাম', 'YouTube' => 'ইউটিউব', 'TikTok' => 'টিকটক'][$label] ?? $label }}</a></li>
                        @endforeach
                    </ul>
                @endif
                @if(count($fbPays))
                    <h3 class="text-xs font-semibold text-gray-100/60 mb-3 {{ count($fbSocial) ? 'mt-7' : '' }}">টাকা দেওয়ার উপায়</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach($fbPays as $pay)
                            <span class="px-2.5 py-1 rounded-md border border-white/25 text-xs text-white/95">{{ $pay }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4">
            <div class="border-t border-white/15 py-6 text-xs text-gray-100/70 text-center md:text-left">
                &copy; {{ date('Y') }} {{ $siteName }}। সর্বস্বত্ব সংরক্ষিত।
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const menu = document.getElementById('mobile-menu');
            const overlay = document.getElementById('mobile-menu-overlay');
            if (!menu || !overlay) return;

            function openMenu() {
                menu.classList.remove('-translate-x-full');
                menu.setAttribute('aria-hidden', 'false');
                overlay.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
            function closeMenu() {
                menu.classList.add('-translate-x-full');
                menu.setAttribute('aria-hidden', 'true');
                overlay.classList.add('hidden');
                document.body.style.overflow = '';
            }

            document.getElementById('mobile-menu-open')?.addEventListener('click', openMenu);
            document.getElementById('mobile-menu-close')?.addEventListener('click', closeMenu);
            overlay.addEventListener('click', closeMenu);
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });
            // ডেস্কটপ সাইজে গেলে ড্রয়ার বন্ধ করে দেয়
            window.addEventListener('resize', function () { if (window.innerWidth >= 768) closeMenu(); });
        })();
    </script>
    {{-- মোবাইল বটম নেভিগেশন: হোম · ট্র্যাক · সাইন ইন · পছন্দ · কার্ট --}}
    <nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t shadow-[0_-2px_8px_rgba(0,0,0,0.06)]" aria-label="দ্রুত মেনু">
        <div class="grid text-[11px] font-semibold text-gray-600" style="grid-template-columns: repeat({{ \App\Support\Ui::bottomNavCount() }}, minmax(0, 1fr))">
            <a href="{{ route('home') }}" class="flex flex-col items-center gap-0.5 py-2 {{ request()->routeIs('home') && ! request()->query() ? 'brand-text' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                <span>হোম</span>
            </a>
            @if(\App\Support\Ui::on('track'))
            <a href="{{ route('track.show') }}" class="flex flex-col items-center gap-0.5 py-2 {{ request()->routeIs('track.*') ? 'brand-text' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                <span>{{ \App\Models\Setting::get('txt_track_short') ?: 'অর্ডার ট্র্যাক' }}</span>
            </a>
            @endif
            @if(\App\Http\Controllers\CustomerAuthController::enabled())
                @php $bnUser = auth()->user(); @endphp
                <a href="{{ $bnUser ? ($bnUser->role === 'admin' ? url('/admin') : route('account.index')) : route('login') }}" class="flex flex-col items-center gap-0.5 py-2 {{ request()->routeIs('login', 'register', 'account.*') ? 'brand-text' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z"/></svg>
                    <span>{{ $bnUser ? 'একাউন্ট' : 'সাইন ইন' }}</span>
                </a>
            @endif
            @if(\App\Support\Ui::on('wishlist'))
            <a href="{{ route('wishlist.index') }}" class="relative flex flex-col items-center gap-0.5 py-2 {{ request()->routeIs('wishlist.*') ? 'brand-text' : '' }}">
                <span class="relative">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                    <span data-wl-count class="absolute -top-1.5 -right-2.5 brand-bg text-white text-[10px] font-bold rounded-full min-w-[1.1rem] h-[1.1rem] px-1 flex items-center justify-center">0</span>
                </span>
                <span>পছন্দ</span>
            </a>
            @endif
            @if(\App\Support\Ui::on('cart'))
            <a href="{{ route('cart.index') }}" class="relative flex flex-col items-center gap-0.5 py-2 {{ request()->routeIs('cart.*') ? 'brand-text' : '' }}">
                <span class="relative">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.994-4.705 2.602-7.189.077-.316-.173-.611-.498-.611H5.106M7.5 14.25L5.106 5.272M6 18.75a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
                    <span class="absolute -top-1.5 -right-2.5 brand-bg text-white text-[10px] font-bold rounded-full min-w-[1.1rem] h-[1.1rem] px-1 flex items-center justify-center">{{ collect(session('cart', []))->sum('quantity') }}</span>
                </span>
                <span>কার্ট</span>
            </a>
            @endif
        </div>
    </nav>

    @if(\App\Support\Ui::on('wishlist'))
    <script>
        // Wishlist — localStorage-এ প্রোডাক্ট আইডি জমা থাকে (লগইন লাগে না)
        (function () {
            const KEY = 'shop_wishlist';
            const read = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } };
            const write = (a) => { try { localStorage.setItem(KEY, JSON.stringify(a)); } catch (e) {} };
            const authed = @json(auth()->check() && auth()->user()->role === 'customer');
            const post = (ids, mode) => fetch('{{ route('wishlist.sync') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ ids: ids, mode: mode })
            }).then(r => r.json());
            // লগইন করা থাকলে সার্ভারের তালিকার সাথে মিলিয়ে নেয়
            const ready = authed
                ? post(read(), 'merge').then(d => { write(d.ids.map(Number)); paint(); }).catch(() => {})
                : Promise.resolve();
            window.Wishlist = { read, write, ready };
            function paint() {
                const ids = read();
                document.querySelectorAll('[data-wl-count]').forEach(el => el.textContent = ids.length);
                document.querySelectorAll('.wl-btn').forEach(b => b.classList.toggle('active', ids.includes(+b.dataset.id)));
            }
            document.addEventListener('click', function (e) {
                const b = e.target.closest('.wl-btn');
                if (!b) return;
                e.preventDefault();
                const id = +b.dataset.id;
                let ids = read();
                ids = ids.includes(id) ? ids.filter(x => x !== id) : ids.concat(id);
                write(ids);
                paint();
                if (authed) { post(ids, 'replace').catch(() => {}); }
                document.dispatchEvent(new CustomEvent('wishlist:change', { detail: { id, ids } }));
            });
            document.addEventListener('DOMContentLoaded', paint);
            window.addEventListener('pageshow', paint);
        })();
    </script>
    @endif
    @stack('scripts')
</body>
</html>

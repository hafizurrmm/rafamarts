<style>
@if(\App\Support\Ui::adminTheme() === 'emerald')
    /* প্রফেশনাল অ্যাডমিন লুক: গাঢ় সবুজ সাইডবার (লাইট মোডে) */
    html:not(.dark) .fi-sidebar { background: #0f3a2c; border-right: 0; }
    html:not(.dark) .fi-sidebar-header { background: #0f3a2c; box-shadow: none; border-bottom: 1px solid rgba(255,255,255,.08); }
    html:not(.dark) .fi-sidebar-header a, html:not(.dark) .fi-sidebar-header div { color: #fff; }
    html:not(.dark) .fi-sidebar-group-label,
    html:not(.dark) .fi-sidebar-group-button svg { color: rgba(255,255,255,.55); }
    html:not(.dark) .fi-sidebar-item-button,
    html:not(.dark) .fi-sidebar-item-button .fi-sidebar-item-label,
    html:not(.dark) .fi-sidebar-item-button .fi-sidebar-item-icon { color: #dff3e8 !important; }
    html:not(.dark) .fi-sidebar-item-button:hover { background: rgba(255,255,255,.08); }
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-button { background: rgba(255,255,255,.16); }
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-button .fi-sidebar-item-label,
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-button .fi-sidebar-item-icon { color: #fff !important; font-weight: 600; }
    /* কন্টেন্ট একটু হালকা ব্যাকগ্রাউন্ড, কার্ড/টেবিল পরিষ্কার সাদা */
    html:not(.dark) .fi-main-ctn { background: #f4f7f5; }
@else
    /* Ocean থিম: গ্র্যাডিয়েন্ট সাইডবার (পুরো উচ্চতা, ধার ঘেঁষে — সাদা ফাঁক নেই) (নীল-টিল), কমলা অ্যাকসেন্ট, হালকা নীলচে ব্যাকগ্রাউন্ড */
    html:not(.dark) .fi-sidebar { background: linear-gradient(180deg, #0894ab 0%, #0a74b8 52%, #0a4fa6 100%); border-right: 0; }
    html:not(.dark) .fi-sidebar-header { background: transparent; box-shadow: none; border-bottom: 1px solid rgba(255,255,255,.18); }
    html:not(.dark) .fi-sidebar-header a, html:not(.dark) .fi-sidebar-header div { color: #fff; }
    html:not(.dark) .fi-sidebar-group-label,
    html:not(.dark) .fi-sidebar-group-button svg,
    html:not(.dark) .fi-sidebar-header button,
    html:not(.dark) .fi-sidebar-header svg { color: #fff !important; opacity: 1; }
    html:not(.dark) .fi-sidebar-group-label { font-weight: 700; }
    html:not(.dark) .fi-sidebar-item-button,
    html:not(.dark) .fi-sidebar-item-button .fi-sidebar-item-label,
    html:not(.dark) .fi-sidebar-item-button .fi-sidebar-item-icon { color: #fff !important; }
    html:not(.dark) .fi-sidebar-item-button .fi-sidebar-item-label { font-weight: 500; text-shadow: 0 1px 2px rgba(0,0,0,.18); }
    html:not(.dark) .fi-sidebar-item-button:hover { background: rgba(255,255,255,.14); }
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-button { background: rgba(255,255,255,.22); box-shadow: inset 3px 0 0 #ff9f1c; }
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-button .fi-sidebar-item-label,
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-button .fi-sidebar-item-icon { color: #fff !important; font-weight: 700; }
    html:not(.dark) .fi-main-ctn { background: #eef2f8; }
@endif
    /* সাইডবারের আধুনিক, পাতলা স্ক্রলবার (ডিফল্ট ধূসর বার ও তীরচিহ্ন বাদ) */
    .fi-sidebar, .fi-sidebar-nav { scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.38) transparent; }
    .fi-sidebar::-webkit-scrollbar, .fi-sidebar-nav::-webkit-scrollbar { width: 6px; height: 6px; background: transparent; }
    .fi-sidebar::-webkit-scrollbar-track, .fi-sidebar-nav::-webkit-scrollbar-track { background: transparent; margin: 8px 0; }
    .fi-sidebar::-webkit-scrollbar-thumb, .fi-sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,.34); border-radius: 999px; border: 0; }
    .fi-sidebar::-webkit-scrollbar-thumb:hover, .fi-sidebar-nav::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,.62); }
    .fi-sidebar::-webkit-scrollbar-button, .fi-sidebar-nav::-webkit-scrollbar-button { display: none; width: 0; height: 0; }
    .fi-section, .fi-ta-ctn, .fi-wi-stats-overview-stat { border-radius: .9rem; }
    /* মোবাইল: বাল্ক অ্যাকশন বাটনগুলো Filament এ shrink-0 থাকায় এক লাইনে চওড়া হয়ে পেজ টানত — এখন র‍্যাপ হয়ে নিচের লাইনে নামবে */
    @media (max-width: 1023px) {
        .fi-main-ctn, .fi-main, .fi-page, .fi-ta, .fi-ta-ctn { max-width: 100%; min-width: 0; }
        .fi-main-ctn { overflow-x: clip; }
        .fi-ta-header-toolbar { flex-wrap: wrap !important; row-gap: .5rem; }
        .fi-ta-header-toolbar > div:first-of-type { flex: 1 1 100% !important; min-width: 0 !important; max-width: 100%; flex-wrap: wrap; }
        .fi-ta-header-toolbar .fi-ta-actions { flex-wrap: wrap !important; flex-shrink: 1 !important; min-width: 0; max-width: 100%; row-gap: .5rem; }
        .fi-ta-header-toolbar .fi-ta-actions { justify-content: flex-start !important; }
        .fi-ta-header-toolbar .fi-ta-actions .fi-btn { flex: 0 1 auto; }
        .fi-ta-header-toolbar > div:last-of-type { margin-inline-start: 0; flex: 1 1 100%; }
        .fi-ta-content { overflow-x: auto; }
    }

    /* ড্যাশবোর্ডের স্ট্যাট কার্ড: এক সারিতে ৫টি (ছোট স্ক্রিনে ৩/২/১টি) */
    .fi-wi-stats-overview-stats-ctn { display: grid !important; grid-template-columns: repeat(6, minmax(0, 1fr)) !important; gap: .75rem !important; }
    @media (max-width: 1280px) { .fi-wi-stats-overview-stats-ctn { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; } }
    @media (max-width: 760px) { .fi-wi-stats-overview-stats-ctn { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; } }
    @media (max-width: 520px) { .fi-wi-stats-overview-stats-ctn { grid-template-columns: 1fr !important; } }
    /* সাইডবার: অর্ডার/ডেলিভারি অভিভাবক আইটেম শুধু খোলা-বন্ধ করে (হাইলাইট নয়); সাব-মেনুর ডট ও বর্ডার সরানো, হালকা ব্যাকগ্রাউন্ড */
    .fi-sidebar-item:has(> .fi-sidebar-sub-group-items) > .fi-sidebar-item-button { background: transparent !important; box-shadow: none !important; cursor: pointer; }
    .fi-sidebar-item:has(> .fi-sidebar-sub-group-items) > .fi-sidebar-item-button:hover { background: rgba(255,255,255,.14) !important; }
    .fi-sidebar-item-grouped-border { display: none !important; }
    .fi-sidebar-sub-group-items { padding-inline-start: .5rem; gap: .25rem !important; margin-top: .25rem; margin-bottom: .5rem; }
    .fi-sidebar-sub-group-items.sb-collapsed { display: none !important; }
    .fi-sidebar-sub-group-items .fi-sidebar-item-button { background: rgba(255,255,255,.09); border-radius: .5rem; padding-inline-start: .75rem; }
    .fi-sidebar-sub-group-items .fi-sidebar-item-button:hover { background: rgba(255,255,255,.17); }
    .fi-sidebar-sub-group-items .fi-sidebar-item.fi-active > .fi-sidebar-item-button { background: rgba(255,255,255,.27) !important; box-shadow: inset 3px 0 0 #ff9f1c !important; }
    .sb-chevron { margin-inline-start: auto; display: inline-flex; align-items: center; color: #fff; opacity: .85; transition: transform .2s; }
    .sb-chevron.sb-open { transform: rotate(180deg); }
</style>
<script>
(function () {
    var KEY = 'nx-sb-open';
    function load() { try { return JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) { return {}; } }
    function save(o) { try { localStorage.setItem(KEY, JSON.stringify(o)); } catch (e) {} }

    function setup() {
        document.querySelectorAll('.fi-sidebar-item').forEach(function (li) {
            var ul = li.querySelector(':scope > .fi-sidebar-sub-group-items');
            var btn = li.querySelector(':scope > .fi-sidebar-item-button');
            if (!ul || !btn || btn.getAttribute('data-sb-ready')) return;
            btn.setAttribute('data-sb-ready', '1');

            var labelEl = btn.querySelector('.fi-sidebar-item-label');
            var label = (labelEl || btn).textContent.trim();
            var state = load();
            var open = ul.querySelector('.fi-active') ? true : (label in state ? !!state[label] : false);

            var chev = document.createElement('span');
            chev.className = 'sb-chevron';
            chev.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>';
            btn.appendChild(chev);

            function apply() { ul.classList.toggle('sb-collapsed', !open); chev.classList.toggle('sb-open', open); }
            apply();

            // capture + stopImmediatePropagation: Filament-এর নিজস্ব click হ্যান্ডলার (মোবাইলে সাইডবার বন্ধ করা) যেন না চলে
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopImmediatePropagation();
                open = !open;
                var s = load(); s[label] = open; save(s);
                apply();
            }, true);
        });
    }

    document.addEventListener('DOMContentLoaded', setup);
    document.addEventListener('livewire:navigated', setup);
    var t;
    new MutationObserver(function () { clearTimeout(t); t = setTimeout(setup, 50); })
        .observe(document.documentElement, { childList: true, subtree: true });
})();
</script>

{{-- অর্ডার ও ডেলিভারি পেজের ডিজাইন: শিরোনাম, ৪ কার্ড, পিল ট্যাব, কাস্টমার সেল, বাটন ও মোবাইল কার্ড --}}
<style>
    .fi-header-heading { font-weight: 800 !important; letter-spacing: -.01em; }
    .fi-header-subheading { color: #6b7280; }

    /* উপরের ৪টি কার্ড */
    .ops-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
    .ops-card { background: #fff; border: 1px solid rgba(0,0,0,.07); border-radius: .9rem; padding: 1rem 1.2rem; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
    .ops-lbl { font-size: .85rem; color: #6b7280; }
    .ops-num { font-size: 1.75rem; font-weight: 800; color: #0f172a; line-height: 1.25; margin: .15rem 0; }
    .ops-sub { font-size: .8rem; color: #6b7280; }
    .dark .ops-card { background: #18181b; border-color: rgba(255,255,255,.1); }
    .dark .ops-num { color: #fff; }

    /* ট্যাব — পিল */
    .fi-tabs { gap: .5rem !important; flex-wrap: nowrap; overflow-x: auto; background: transparent !important; box-shadow: none !important; ring: 0 !important; padding: .25rem 0 !important; }
    .fi-tabs-item { border-radius: 999px !important; border: 1px solid rgba(0,0,0,.12); padding: .45rem 1rem !important; white-space: nowrap; background: #fff; }
    .fi-tabs-item.fi-active { background: rgb(var(--primary-600)) !important; border-color: rgb(var(--primary-600)); }
    .fi-tabs-item.fi-active .fi-tabs-item-label, .fi-tabs-item.fi-active .fi-badge { color: #fff !important; }
    .fi-tabs-item.fi-active svg, .fi-tabs-item.fi-active .fi-tabs-item-icon { color: #fff !important; }
    .fi-tabs-item.fi-active .fi-badge { background: rgba(255,255,255,.22) !important; }
    .dark .fi-tabs-item { background: #18181b; border-color: rgba(255,255,255,.12); }

    /* সেল */
    .ord-cell { padding: .5rem .75rem; line-height: 1.35; }
    .ord-num { font-weight: 700; color: rgb(var(--primary-600)); }
    .ord-name { font-weight: 700; color: #0f172a; }
    .ord-total { font-weight: 800; color: #0f172a; }
    .ord-sub { font-size: .8rem; color: #6b7280; }
    .ord-prod { font-size: .9rem; }
    .ord-phone { color: inherit; text-decoration: none; }
    .ord-phone:hover { text-decoration: underline; }
    .ord-flag { margin-left: .35rem; font-size: .7rem; font-weight: 700; color: #fff; background: #dc2626; border-radius: .3rem; padding: .05rem .35rem; }
    .dark .ord-name, .dark .ord-total { color: #fff; }

    /* সারির বাটন: হালকা নীল ব্যাকগ্রাউন্ড */
    .ord-btn, .ord-btn.fi-btn { background: rgba(var(--primary-500), .12) !important; color: rgb(var(--primary-700)) !important; box-shadow: none !important; border-radius: .55rem !important; font-weight: 600; }
    .ord-btn:hover { background: rgba(var(--primary-500), .22) !important; }
    .fi-ta-actions { gap: .4rem; }

    @media (max-width: 900px) { .ops-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

    /* মোবাইল: প্রতিটি অর্ডার একটি কার্ড — শুধু অর্ডার তালিকার টেবিলে (c-order কলাম আছে এমন), রিলেশন টেবিলে নয় */
    @media (max-width: 767px) {
        .ops-card { padding: .8rem .9rem; }
        .ops-num { font-size: 1.4rem; }
        .fi-ta-table:has(td.c-order) thead { display: none; }
        .fi-ta-table:has(td.c-order), .fi-ta-table:has(td.c-order) tbody { display: block; width: 100%; }
        .fi-ta-table tbody tr:has(> td.c-order) {
            display: grid; position: relative; grid-template-columns: minmax(0, 1fr) auto; column-gap: .6rem; row-gap: .3rem; align-items: start;
            grid-template-areas: "order status" "cust total" "prod prod" "rate rate" "act act";
            margin: .6rem; padding: .85rem; border: 1px solid rgba(0,0,0,.1); border-radius: .9rem; background: #fff;
        }
        .dark .fi-ta-table tbody tr:has(> td.c-order) { background: #18181b; border-color: rgba(255,255,255,.12); }
        .fi-ta-table tbody tr:has(> td.c-order) > td { display: block; padding: 0 !important; border: 0 !important; min-width: 0; white-space: normal !important; overflow-wrap: anywhere; }
        .fi-ta-table tbody tr:has(> td.c-order) > td:has(input[type="checkbox"]) { position: absolute; top: .85rem; left: .85rem; width: auto; z-index: 1; }
        .fi-ta-table tbody tr:has(> td.c-order) > td:has(input[type="checkbox"]) > * { padding: 0 !important; }
        .fi-ta-table td.c-order .ord-cell { padding-left: 2rem !important; }
        .fi-ta-table td.c-order { grid-area: order; }
        .fi-ta-table td.c-status { grid-area: status; justify-self: end; }
        .fi-ta-table td.c-customer { grid-area: cust; }
        .fi-ta-table td.c-total { grid-area: total; text-align: right; }
        .fi-ta-table td.c-product { grid-area: prod; }
        .fi-ta-table td.c-rate { grid-area: rate; }
        .fi-ta-table td.c-extra { display: none !important; }
        .fi-ta-table tbody tr:has(> td.c-order) > td:last-child:not(.c-order):not(.c-total):not(.c-product):not(.c-customer):not(.c-status):not(.c-rate):not(:has(input[type="checkbox"])) { grid-area: act; margin-top: .35rem; }
        .fi-ta-table tbody tr:has(> td.c-order) .fi-ta-actions { display: flex; width: 100%; align-items: center; padding: 0 !important; }
        .fi-ta-table tbody tr:has(> td.c-order) .ord-btn { flex: 1; justify-content: center; padding: .65rem 0; }
        .fi-ta-table td.c-customer .ord-cell, .fi-ta-table td.c-order .ord-cell { padding: 0; }
        .fi-ta-table td.c-customer .ord-sub { word-break: break-word; }
        .ord-cell { padding: 0; }
        .fi-header { flex-wrap: wrap; gap: .75rem; }
    }
</style>

{{-- কুরিয়ার হিসাব পেজ --}}
<style>
    .cr-bar { display: flex; justify-content: flex-end; }
    .cr-sel { display: inline-flex; align-items: center; gap: .5rem; font-size: .85rem; color: #6b7280; }
    .cr-sel select { border: 1px solid rgba(0,0,0,.15); border-radius: .6rem; padding: .4rem 2rem .4rem .75rem; background-color: #fff; }
    .cr-cards { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 1rem; }
    .cr-red { color: #b91c1c !important; } .cr-blue { color: #0b63a8 !important; } .cr-green { color: #047857 !important; } .cr-amber { color: #b45309 !important; }
    .cr-box { background: #fff; border: 1px solid rgba(0,0,0,.07); border-radius: .9rem; box-shadow: 0 1px 2px rgba(0,0,0,.04); overflow: hidden; }
    .cr-box h3 { margin: 0; padding: 1rem 1.25rem; font-size: 1.1rem; font-weight: 800; }
    .cr-scroll { overflow-x: auto; }
    .cr-table { width: 100%; border-collapse: collapse; font-size: .9rem; white-space: nowrap; }
    .cr-table th { text-align: left; padding: .7rem 1.25rem; background: #f8fafc; color: #475569; font-weight: 600; border-top: 1px solid rgba(0,0,0,.07); border-bottom: 1px solid rgba(0,0,0,.07); }
    .cr-table td { padding: .75rem 1.25rem; border-bottom: 1px solid rgba(0,0,0,.06); }
    .cr-table tfoot td { background: #f1f5f9; font-weight: 800; border-bottom: 0; }
    .cr-empty { text-align: center; color: #6b7280; padding: 1.5rem !important; }
    .cr-pill { display: inline-block; padding: .15rem .6rem; border-radius: 999px; font-size: .78rem; font-weight: 600; }
    .cr-pill-warning { background: #fef3c7; color: #92400e; } .cr-pill-danger { background: #fee2e2; color: #991b1b; }
    .cr-pill-info { background: #e0f2fe; color: #075985; } .cr-pill-success { background: #d1fae5; color: #065f46; }
    .cr-btn { display: inline-block; padding: .4rem .9rem; font-size: .85rem; cursor: pointer; border: 0; text-decoration: none; }
    .dark .cr-box { background: #18181b; border-color: rgba(255,255,255,.1); }
    .dark .cr-table th, .dark .cr-table tfoot td { background: rgba(255,255,255,.05); color: #e5e7eb; }
    @media (max-width: 1100px) { .cr-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 520px) { .cr-table th, .cr-table td { padding: .6rem .8rem; } }
</style>

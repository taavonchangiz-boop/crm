<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <title>@yield('title', config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <style>
        :root{
            --bg:#0f172a; --panel:#1e293b; --panel2:#172033; --line:#334155;
            --txt:#e2e8f0; --mut:#aeb9c9; --acc:#38bdf8; --acc2:#0ea5e9;
            --ok:#10b981; --warn:#f59e0b; --bad:#ef4444; --sidebar-w:230px;--clock1:#0ea5e9;--clock2:#a78bfa;
        }
        body.light{--bg:#f3f7fb;--panel:#ffffff;--panel2:#eef4fb;--line:#d8e2ef;--txt:#122033;--mut:#66758a;--acc:#0369a1;--acc2:#0ea5e9;--clock1:#0284c7;--clock2:#7c3aed;}
        *{box-sizing:border-box}
        body{margin:0;background:var(--bg);color:var(--txt);font-size:14px;line-height:1.7;
             -webkit-text-size-adjust:100%;font-family:var(--font-fa,Tahoma,sans-serif)}
        a{color:var(--acc);text-decoration:none}

        .layout{display:flex;min-height:100vh}

        /* ---------- سایدبار ---------- */
        .sidebar{width:var(--sidebar-w);background:var(--panel2);border-left:1px solid var(--line);
                 padding:18px 14px;flex-shrink:0;display:flex;flex-direction:column;gap:4px;
                 position:sticky;top:0;height:100vh;overflow:auto}
        .brand{font-size:1.15rem;font-weight:700;color:var(--acc);margin-bottom:16px;
               display:flex;gap:8px;align-items:center}
        .nav a{display:block;padding:10px 12px;border-radius:10px;color:var(--txt);font-weight:500}
        .nav a:hover,.nav a.active{background:rgba(56,189,248,.15);color:var(--acc)}
        .nav-group{border:1px solid rgba(148,163,184,.12);border-radius:14px;margin-bottom:8px;background:rgba(15,23,42,.16);overflow:hidden}
        .nav-group summary{list-style:none;cursor:pointer;padding:11px 12px;color:var(--txt);font-weight:800;display:flex;align-items:center;justify-content:space-between;gap:8px}
        .nav-group summary::-webkit-details-marker{display:none}.nav-group summary:after{content:'⌄';color:var(--mut);transition:.2s}.nav-group[open] summary:after{transform:rotate(180deg)}
        .nav-sub{padding:0 8px 8px}.nav-sub a{padding:8px 10px;font-size:.9rem}.nav-emoji{opacity:.9}

        /* ---------- محتوای اصلی ---------- */
        .main{flex:1;padding:22px 26px;overflow:auto;min-width:0}
        .topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;gap:12px;flex-wrap:wrap}
        .topbar h1{font-size:1.25rem;margin:0;font-weight:700}
        .top-tools{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.live-clock{font-weight:900;color:#fff;font-size:.86rem;white-space:nowrap;padding:9px 13px;border-radius:14px;background:linear-gradient(135deg,var(--clock1),var(--clock2));box-shadow:0 10px 24px rgba(14,165,233,.22)}.icon-btn{position:relative;display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:12px;border:1px solid var(--line);background:var(--panel2);color:var(--txt);cursor:pointer}.icon-btn[data-count]:not([data-count=""]):after{content:attr(data-count);position:absolute;top:-7px;left:-7px;min-width:18px;height:18px;border-radius:50%;background:var(--bad);color:white;font-size:11px;display:grid;place-items:center}.global-search{position:relative;min-width:280px}.global-search input{padding-right:38px}.global-search:before{content:'🔎';position:absolute;right:12px;top:9px;z-index:1}.global-results,.drop-panel{display:none;position:absolute;top:45px;left:0;right:0;background:#0b1220;border:1px solid var(--line);border-radius:14px;box-shadow:0 20px 60px rgba(0,0,0,.35);overflow:hidden;z-index:100}.global-results a,.drop-panel a,.drop-row{display:block;padding:10px 12px;color:var(--txt);border-bottom:1px solid rgba(255,255,255,.06)}.global-results small,.drop-panel small{display:block;color:var(--mut)}.drop-wrap{position:relative}.drop-panel{width:360px;right:auto}.drop-panel.show{display:block}

        /* ---------- نوار موبایل و دکمهٔ منو ---------- */
        .mobile-bar{display:none;align-items:center;justify-content:space-between;
                    background:var(--panel2);border-bottom:1px solid var(--line);
                    padding:12px 16px;position:sticky;top:0;z-index:30}
        .menu-btn{background:transparent;border:1px solid var(--line);color:var(--txt);
                  border-radius:10px;padding:8px 12px;font-size:1.1rem;cursor:pointer;line-height:1}
        .overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:40}

        /* ---------- کارت‌ها و گرید ---------- */
        .card{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:18px;margin-bottom:16px}
        .grid{display:grid;gap:16px}
        .grid-4{grid-template-columns:repeat(auto-fit,minmax(180px,1fr))}
        .grid-2{grid-template-columns:repeat(auto-fit,minmax(300px,1fr))}
        .stat{text-align:center}
        .stat .num{font-size:1.55rem;font-weight:700;color:var(--acc);word-break:break-word}
        .stat .lbl{color:var(--mut);font-size:.85rem;margin-top:4px}

        /* ---------- جدول ریسپانسیو ---------- */
        .table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
        table{width:100%;border-collapse:collapse;min-width:520px}
        th,td{text-align:right;padding:11px 8px;border-bottom:1px solid var(--line);white-space:nowrap}
        th{color:var(--mut);font-weight:500;font-size:.85rem}

        .badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.78rem;font-weight:500}
        .b-ok{background:rgba(16,185,129,.15);color:var(--ok)}
        .b-warn{background:rgba(245,158,11,.15);color:var(--warn)}
        .b-bad{background:rgba(239,68,68,.15);color:var(--bad)}
        .b-mut{background:rgba(148,163,184,.15);color:var(--mut)}

        input,select,textarea{background:var(--panel2);border:1px solid var(--line);color:var(--txt);
            border-radius:10px;padding:10px 12px;width:100%;font-family:inherit;font-size:14px}
        label{display:block;color:var(--mut);margin-bottom:6px;font-size:.85rem}
        .btn{background:var(--acc2);color:#001018;border:none;border-radius:10px;padding:10px 18px;
            cursor:pointer;font-family:inherit;font-weight:700;font-size:14px}
        .btn:hover{background:var(--acc)}
        .btn-ghost{background:transparent;border:1px solid var(--line);color:var(--txt)}
        .muted{color:var(--mut)}
        /* ایمیل و شناسه‌های لاتین: خوانا و چپ‌چین */
        .email,.ltr{color:var(--txt);direction:ltr;unicode-bidi:plaintext}
        .email{display:inline-block}
        a.email:hover{color:var(--acc)}
        .row{display:flex;gap:12px;flex-wrap:wrap;align-items:end}
        .timeline li{padding:10px 0;border-bottom:1px solid var(--line);list-style:none}
        ul.timeline{padding:0;margin:0}
        .empty{color:var(--mut);text-align:center;padding:30px}
        code{background:#0b1220;color:#7dd3fc;padding:2px 6px;border-radius:6px;direction:ltr;
             display:inline-block;word-break:break-all}


        /* ---------- بهینه‌سازی موبایل و جدول‌های کارتی ---------- */
        .mobile-only{display:none}
        @media (max-width: 720px){
            body{font-size:13px;line-height:1.75;overflow-x:hidden}
            .main{padding:12px!important;width:100%}
            .topbar{align-items:stretch;gap:10px;margin-bottom:12px}
            .topbar>div:first-child{width:100%}
            .topbar h1{font-size:1.05rem;line-height:1.5}
            .top-tools{width:100%;display:grid;grid-template-columns:1fr auto auto;gap:8px}
            .top-tools .global-search{grid-column:1/-1;min-width:0;width:100%}
            .top-tools .live-clock{grid-column:1/-1;text-align:center;white-space:normal;font-size:.78rem;padding:8px 10px}
            .icon-btn{width:38px;height:38px}
            .grid,.grid-2,.grid-4{grid-template-columns:1fr!important;gap:10px}
            .card{padding:13px;margin-bottom:10px;border-radius:14px}
            .stat{display:flex;justify-content:space-between;align-items:center;text-align:right;gap:10px;min-height:auto!important}
            .stat .num{font-size:1.25rem;order:2}.stat .lbl{order:1;margin:0;text-align:right}
            .row{display:grid!important;grid-template-columns:1fr!important;gap:10px!important;align-items:stretch!important}
            .row>*{width:100%!important;min-width:0!important;max-width:100%!important}
            input,select,textarea,.btn{font-size:13px;min-height:40px}
            .btn{display:inline-flex;align-items:center;justify-content:center;text-align:center;white-space:normal}
            .btn-ghost{min-height:38px}
            .table-wrap{overflow:visible!important;border-radius:14px}
            .table-wrap table{min-width:0!important;border-collapse:separate;border-spacing:0;width:100%}
            .table-wrap table thead{display:none}
            .table-wrap table tbody,.table-wrap table tr,.table-wrap table td{display:block;width:100%}
            .table-wrap table tr{background:var(--panel2);border:1px solid var(--line);border-radius:14px;padding:8px;margin-bottom:10px;box-shadow:0 8px 20px rgba(0,0,0,.08)}
            .table-wrap table td{border:0!important;white-space:normal!important;padding:8px 6px!important;display:flex;justify-content:space-between;gap:12px;align-items:flex-start;text-align:left;direction:rtl}
            .table-wrap table td:before{content:attr(data-label);font-weight:800;color:var(--mut);text-align:right;min-width:105px;max-width:45%}
            .table-wrap table td:empty{display:none}
            .table-wrap table td .btn,.table-wrap table td form{margin:2px 0}
            .table-wrap table td form{display:inline-flex;gap:6px;flex-wrap:wrap}
            .table-wrap table td input,.table-wrap table td select{max-width:100%}
            .email,.ltr{word-break:break-word;overflow-wrap:anywhere}
            .nav-group summary{padding:10px}.nav-sub a{padding:8px}
            .sidebar{padding:14px 10px}.brand{font-size:1rem;margin-bottom:10px}
            .mobile-only{display:block}.desktop-only{display:none!important}
            #adminAssistantPanel{left:8px!important;right:8px!important;bottom:76px!important;width:auto!important;height:76vh!important;border-radius:18px!important}
            #adminAssistantFloat{left:14px!important;bottom:14px!important;width:52px!important;height:52px!important}
        }
        @media (max-width: 420px){
            .main{padding:10px!important}.card{padding:11px}.stat .num{font-size:1.12rem}
            .table-wrap table td{display:block;text-align:right}.table-wrap table td:before{display:block;margin-bottom:3px;max-width:100%}
            .top-tools{grid-template-columns:1fr 1fr}.icon-btn{width:100%}
        }

        /* ============ ریسپانسیو ============ */
        @media (max-width: 880px){
            .sidebar{position:fixed;top:0;right:0;transform:translateX(100%);
                     transition:transform .25s ease;z-index:50;height:100vh}
            body.menu-open .sidebar{transform:translateX(0)}
            body.menu-open .overlay{display:block}
            .mobile-bar{display:flex}
            .main{padding:16px}
            .topbar h1{font-size:1.1rem}
            .grid-2,.grid-4{grid-template-columns:1fr 1fr}
        }
        body.embed-mode .mobile-bar, body.embed-mode .sidebar, body.embed-mode .overlay, body.embed-mode .topbar, body.embed-mode #adminAssistantFloat, body.embed-mode #adminAssistantPanel{display:none!important}
        body.embed-mode .layout{display:block;min-height:100vh} body.embed-mode .main{padding:12px;min-height:100vh}
        @media (max-width: 640px){.top-tools{width:100%}.global-search{min-width:100%;width:100%}.table-wrap{border-radius:12px}table{min-width:680px}th,td{padding:9px 7px}.row{align-items:stretch}.row>*{flex:1 1 100%}.btn{width:auto}.stat .num{font-size:1.35rem}.sidebar{width:min(86vw,var(--sidebar-w))}}
        @media (max-width: 520px){
            .grid-4{grid-template-columns:1fr 1fr}
            .grid-2{grid-template-columns:1fr}
            .stat .num{font-size:1.25rem}
            .main{padding:12px}
            .card{padding:13px;border-radius:12px}
        }
    
.file-picker{display:flex;align-items:center;gap:8px;flex-wrap:wrap;background:var(--panel2);border:1px dashed var(--line);border-radius:14px;padding:8px;margin-top:6px}.file-picker input[type=file]{position:absolute;opacity:0;width:1px;height:1px;pointer-events:none}.file-picker-btn{background:linear-gradient(135deg,var(--acc2),var(--acc));color:#001018;border-radius:12px;padding:9px 13px;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;gap:6px}.file-picker-name{color:var(--mut);font-size:.84rem;overflow-wrap:anywhere}.file-picker-hint{color:var(--mut);font-size:.75rem;flex-basis:100%}
body.light .file-picker{background:#fff;border-color:#cbd5e1}body.light .file-picker-name,body.light .file-picker-hint{color:#475569}
</style>
</head>
<body class="{{ request()->boolean('embed') ? 'embed-mode' : '' }}">
<div class="mobile-bar">
    <div class="brand" style="margin:0"><img src="{{ asset(config('brand.logo')) }}" alt="" style="width:26px;height:26px;vertical-align:middle"> {{ config('brand.name') }}</div>
    <button class="menu-btn" onclick="document.body.classList.toggle('menu-open')" aria-label="منو">☰</button>
</div>

<div class="overlay" onclick="document.body.classList.remove('menu-open')"></div>

<div class="layout">
    <aside class="sidebar">
        <div class="brand"><img src="{{ asset(config('brand.logo')) }}" alt="" style="width:26px;height:26px;vertical-align:middle"> {{ config('brand.name') }}</div>
        @php $u = auth()->user(); @endphp
        <nav class="nav">
            @php
                $isDash = request()->is('app') || request()->is('app/reports*') || request()->is('app/insights*') || request()->is('app/search*') || request()->is('app/segments*') || request()->is('app/journeys*');
                $isSales = request()->is('app/customers*') || request()->is('app/pipeline*') || request()->is('app/reminders*') || request()->is('app/orders*') || request()->is('app/products*');
                $isLoyalty = request()->is('app/loyalty*');
                $isSupport = request()->is('app/tickets*') || request()->is('app/kb*') || request()->is('app/support*');
                $isShop = request()->is('app/woocommerce*') || request()->is('app/sync-logs*') || request()->is('app/payments*') || request()->is('app/tax-invoices*');
                $isAuto = request()->is('app/workflows*') || request()->is('app/campaigns*');
                $isSystem = request()->is('app/users*') || request()->is('app/settings*') || request()->is('app/backups*');
            @endphp

            @if($u?->hasPermission('dashboard.view'))
            <details class="nav-group" {{ $isDash ? 'open' : '' }}>
                <summary><span><span class="nav-emoji">🏠</span> پیشخوان</span></summary>
                <div class="nav-sub">
                    <a href="{{ url('/app') }}" class="{{ request()->is('app') ? 'active' : '' }}">داشبورد</a>
                    <a href="{{ url('/app/reports') }}" class="{{ request()->is('app/reports') ? 'active' : '' }}">گزارش‌ها</a>
                    <a href="{{ url('/app/reports/rfm') }}" class="{{ request()->is('app/reports/rfm*') ? 'active' : '' }}">تحلیل رفتار مشتریان</a>
                    <a href="{{ url('/app/insights') }}" class="{{ request()->is('app/insights*') ? 'active' : '' }}">تحلیل هوشمند</a>
                    <a href="{{ url('/app/segments') }}" class="{{ request()->is('app/segments*') ? 'active' : '' }}">🎯 بخش‌بندی مشتریان</a>
                    <a href="{{ url('/app/journeys') }}" class="{{ request()->is('app/journeys*') ? 'active' : '' }}">🗺️ سفر مشتری</a>
                    <a href="{{ url('/app/search/advanced') }}" class="{{ request()->is('app/search*') ? 'active' : '' }}">جستجوی پیشرفته</a>
                    <a href="{{ url('/app/assistant') }}" class="{{ request()->is('app/assistant*') ? 'active' : '' }}">دستیار مدیریت</a>
                </div>
            </details>
            @endif

            @if($u?->hasPermission('customers.view') || $u?->hasPermission('leads.view') || $u?->hasPermission('orders.view'))
            <details class="nav-group" {{ $isSales ? 'open' : '' }}>
                <summary><span><span class="nav-emoji">💼</span> مشتریان و فروش</span></summary>
                <div class="nav-sub">
                    @if($u?->hasPermission('customers.view'))
                    <a href="{{ url('/app/customers') }}" class="{{ request()->is('app/customers*') ? 'active' : '' }}">مشتریان</a>
                    @endif
                    @if($u?->hasPermission('leads.view'))
                    <a href="{{ url('/app/pipeline') }}" class="{{ request()->is('app/pipeline*') ? 'active' : '' }}">قیف فروش</a>
                    @endif
                    @if($u?->hasPermission('customers.view'))
                    <a href="{{ url('/app/reminders') }}" class="{{ request()->is('app/reminders*') ? 'active' : '' }}">یادآوری‌ها</a>
                    <a href="{{ url('/app/products') }}" class="{{ request()->is('app/products*') ? 'active' : '' }}">محصولات و انبار</a>
                    @endif
                    @if($u?->hasPermission('orders.view'))
                    <a href="{{ url('/app/orders') }}" class="{{ request()->is('app/orders*') ? 'active' : '' }}">سفارش‌ها</a>
                    @endif
                </div>
            </details>
            @endif

            @if($u?->hasPermission('customers.view'))
            <details class="nav-group" {{ $isLoyalty ? 'open' : '' }}>
                <summary><span><span class="nav-emoji">🎁</span> باشگاه مشتریان</span></summary>
                <div class="nav-sub">
                    <a href="{{ url('/app/loyalty') }}" class="{{ request()->is('app/loyalty') ? 'active' : '' }}">اعضا</a>
                    <a href="{{ url('/app/loyalty/campaigns') }}" class="{{ request()->is('app/loyalty/campaigns*') ? 'active' : '' }}">کمپین‌ها</a>
                    <a href="{{ url('/app/loyalty/reports') }}" class="{{ request()->is('app/loyalty/reports*') ? 'active' : '' }}">گزارش‌های باشگاه</a>
                    @if($u?->hasPermission('settings.manage'))
                    <a href="{{ url('/app/loyalty/settings') }}" class="{{ request()->is('app/loyalty/settings*') ? 'active' : '' }}">سطوح و قوانین</a>
                    <a href="{{ url('/app/loyalty/wheel') }}" class="{{ request()->is('app/loyalty/wheel*') ? 'active' : '' }}">گردونه شانس</a>
                    @endif
                    <a href="{{ route('club.login') }}" target="_blank">پنل مشتریان</a>
                </div>
            </details>
            @endif

            @if($u?->hasPermission('tickets.view'))
            <details class="nav-group" {{ $isSupport ? 'open' : '' }}>
                <summary><span><span class="nav-emoji">💬</span> پشتیبانی و دانش</span></summary>
                <div class="nav-sub">
                    <a href="{{ url('/app/tickets') }}" class="{{ request()->is('app/tickets') || request()->is('app/tickets/*') ? 'active' : '' }}">تیکت‌ها</a>
                    <a href="{{ url('/app/tickets/sla') }}" class="{{ request()->is('app/tickets/sla*') ? 'active' : '' }}">گزارش پاسخ‌گویی</a>
                    @if($u?->hasPermission('tickets.manage'))
                    <a href="{{ url('/app/tickets/responses') }}" class="{{ request()->is('app/tickets/responses*') ? 'active' : '' }}">پاسخ‌های آماده</a>
                    @endif
                    <a href="{{ url('/app/kb') }}" class="{{ request()->is('app/kb') || request()->is('app/kb/create') || request()->is('app/kb/*/edit') ? 'active' : '' }}">پایگاه دانش</a>
                    <a href="{{ url('/app/kb/chat-logs') }}" class="{{ request()->is('app/kb/chat-logs*') ? 'active' : '' }}">گفتگوهای دستیار</a>
                    <a href="{{ url('/app/support') }}" class="{{ request()->is('app/support*') ? 'active' : '' }}">تماس با پشتیبانی</a>
                </div>
            </details>
            @endif

            @if($u?->hasPermission('woocommerce.view') || $u?->hasPermission('orders.view') || $u?->hasPermission('tax.view'))
            <details class="nav-group" {{ $isShop ? 'open' : '' }}>
                <summary><span><span class="nav-emoji">🛒</span> فروشگاه و مالی</span></summary>
                <div class="nav-sub">
                    @if($u?->hasPermission('woocommerce.view'))
                    <a href="{{ url('/app/woocommerce') }}" class="{{ request()->is('app/woocommerce*') ? 'active' : '' }}">اتصال ووکامرس</a>
                    <a href="{{ url('/app/sync-logs') }}" class="{{ request()->is('app/sync-logs*') ? 'active' : '' }}">لاگ همگام‌سازی</a>
                    @endif
                    @if($u?->hasPermission('orders.view'))
                    <a href="{{ url('/app/payments') }}" class="{{ request()->is('app/payments*') ? 'active' : '' }}">تراکنش‌های پرداخت</a>
                    @endif
                    @if($u?->hasPermission('tax.view'))
                    <a href="{{ url('/app/tax-invoices') }}" class="{{ request()->is('app/tax-invoices*') ? 'active' : '' }}">فاکتورهای رسمی</a>
                    @endif
                </div>
            </details>
            @endif

            @if($u?->hasPermission('automation.view') || $u?->hasPermission('automation.manage'))
            <details class="nav-group" {{ $isAuto ? 'open' : '' }}>
                <summary><span><span class="nav-emoji">⚙️</span> اتوماسیون</span></summary>
                <div class="nav-sub">
                    <a href="{{ url('/app/workflows') }}" class="{{ request()->is('app/workflows*') ? 'active' : '' }}">گردش‌کارها</a>
                    <a href="{{ url('/app/campaigns') }}" class="{{ request()->is('app/campaigns*') ? 'active' : '' }}">کمپین‌های پیام‌رسانی</a>
                </div>
            </details>
            @endif

            @if($u?->hasPermission('settings.manage') || $u?->hasPermission('users.manage'))
            <details class="nav-group" {{ $isSystem ? 'open' : '' }}>
                <summary><span><span class="nav-emoji">🧩</span> مدیریت سیستم</span></summary>
                <div class="nav-sub">
                    @if($u?->hasPermission('users.manage'))
                    <a href="{{ url('/app/users') }}" class="{{ request()->is('app/users*') ? 'active' : '' }}">کاربران و دسترسی‌ها</a>
                    @endif
                    @if($u?->hasPermission('settings.manage'))
                    <a href="{{ url('/app/backups') }}" class="{{ request()->is('app/backups*') ? 'active' : '' }}">پشتیبان‌گیری</a>
                    <a href="{{ url('/app/settings') }}" class="{{ request()->is('app/settings*') ? 'active' : '' }}">تنظیمات</a>
                    @endif
                </div>
            </details>
            @endif
        </nav>
        <div style="margin-top:auto;padding-top:14px;border-top:1px solid var(--line);font-size:.8rem">
            @if($u)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px">
                <div>
                    <div style="font-weight:600">{{ $u->name }}</div>
                    <div class="muted" style="font-size:.72rem">{{ $u->roleLabel() }}</div>
                </div>
                <form method="post" action="{{ url('/logout') }}">@csrf
                    <button class="btn btn-ghost" style="padding:5px 10px;font-size:.78rem">خروج</button>
                </form>
            </div>
            @endif
            <div style="color:var(--mut);font-size:.75rem;text-align:center">
                محصولی از <a href="{{ config('brand.url') }}" target="_blank" style="color:var(--acc)">{{ config('brand.owner') }}</a>
            </div>
        </div>
    </aside>

    <main class="main">
        @php
            $adminUnreadTickets = 0; $adminNewNotes = 0; $adminTickets = collect();
            try { $adminUnreadTickets = \Modules\Core\Entities\Ticket::whereIn('status',['open','pending'])->count(); $adminTickets = \Modules\Core\Entities\Ticket::latest('id')->limit(6)->get(); } catch(\Throwable $e) {}
        @endphp
        <div class="topbar">
            <div><h1>@yield('heading', 'داشبورد')</h1><div class="muted">@yield('subtitle', '')</div></div>
            <div class="top-tools">
                <div class="global-search"><input id="globalSearch" placeholder="جستجوی سریع مشتری، سفارش، تیکت..."><div class="global-results" id="globalResults"></div></div>
                <div class="drop-wrap"><button class="icon-btn" data-count="{{ $adminNewNotes ?: '' }}" onclick="adminDrop('adminNoteDrop')" title="اعلان‌ها">🔔</button><div class="drop-panel" id="adminNoteDrop"><b class="drop-row">اعلان‌ها و یادآوری‌ها</b><a href="{{ url('/app/reminders') }}">مشاهده یادآوری‌ها و فعالیت‌ها ←</a></div></div>
                <div class="drop-wrap"><button class="icon-btn" data-count="{{ $adminUnreadTickets ?: '' }}" onclick="adminDrop('adminTicketDrop')" title="تیکت‌ها">🎫</button><div class="drop-panel" id="adminTicketDrop"><b class="drop-row">آخرین تیکت‌ها</b>@forelse($adminTickets as $t)<a href="{{ url('/app/tickets/'.$t->id) }}"><b>{{ $t->subject }}</b><small>وضعیت: {{ $t->status }} · @jdatetime($t->updated_at)</small></a>@empty<div class="drop-row muted">تیکتی وجود ندارد.</div>@endforelse<a href="{{ url('/app/tickets') }}">مشاهده همه تیکت‌ها ←</a></div></div>
                <button class="icon-btn" onclick="toggleAdminTheme()" title="روشن/تیره">◐</button>
                <div class="live-clock" id="adminClock">—</div>
            </div>
        </div>
        @if(session('status'))
            <div class="card" style="border-color:var(--ok);color:var(--ok)">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>
</div>
<button id="adminAssistantFloat" onclick="document.body.classList.toggle('admin-assistant-open')" title="دستیار مدیریت">🤖</button>
<div id="adminAssistantPanel"><div class="assist-head"><b>دستیار مدیریت</b><button onclick="document.body.classList.remove('admin-assistant-open')">×</button></div><iframe src="{{ url('/app/assistant?embed=1') }}"></iframe></div>
<style>#adminAssistantFloat{position:fixed;left:22px;bottom:22px;z-index:9998;width:56px;height:56px;border:0;border-radius:20px;background:linear-gradient(135deg,var(--acc2),var(--ok));box-shadow:0 15px 40px rgba(0,0,0,.35);font-size:24px;cursor:pointer}#adminAssistantPanel{display:none;position:fixed;left:22px;bottom:88px;z-index:9998;width:min(520px,calc(100vw - 34px));height:640px;background:var(--panel);border:1px solid var(--line);border-radius:22px;overflow:hidden;box-shadow:0 25px 80px rgba(0,0,0,.45)}body.admin-assistant-open #adminAssistantPanel{display:block}#adminAssistantPanel .assist-head{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-bottom:1px solid var(--line);background:var(--panel2)}#adminAssistantPanel .assist-head button{background:transparent;border:0;color:var(--txt);font-size:22px;cursor:pointer}#adminAssistantPanel iframe{width:100%;height:calc(100% - 48px);border:0}
.file-picker{display:flex;align-items:center;gap:8px;flex-wrap:wrap;background:var(--panel2);border:1px dashed var(--line);border-radius:14px;padding:8px;margin-top:6px}.file-picker input[type=file]{position:absolute;opacity:0;width:1px;height:1px;pointer-events:none}.file-picker-btn{background:linear-gradient(135deg,var(--acc2),var(--acc));color:#001018;border-radius:12px;padding:9px 13px;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;gap:6px}.file-picker-name{color:var(--mut);font-size:.84rem;overflow-wrap:anywhere}.file-picker-hint{color:var(--mut);font-size:.75rem;flex-basis:100%}
body.light .file-picker{background:#fff;border-color:#cbd5e1}body.light .file-picker-name,body.light .file-picker-hint{color:#475569}
</style>
<script src="{{ asset('js/jdatepicker.js') }}"></script>
<script>
function setAdminTheme(){document.body.classList.toggle('light',localStorage.getItem('adminTheme')==='light')} function toggleAdminTheme(){localStorage.setItem('adminTheme',document.body.classList.contains('light')?'dark':'light');setAdminTheme()} setAdminTheme();
function adminTick(){var el=document.getElementById('adminClock'); if(el){var d=new Date(); var date=new Intl.DateTimeFormat('fa-IR-u-ca-persian',{day:'numeric',month:'long',year:'numeric'}).format(d); var time=new Intl.DateTimeFormat('fa-IR',{hour:'2-digit',minute:'2-digit',hour12:false}).format(d); el.textContent=date+'، ساعت '+time;}} adminTick(); setInterval(adminTick,1000);
function adminDrop(id){document.querySelectorAll('.drop-panel').forEach(x=>{if(x.id!==id)x.classList.remove('show')});document.getElementById(id).classList.toggle('show')} document.addEventListener('click',e=>{if(!e.target.closest('.drop-wrap'))document.querySelectorAll('.drop-panel').forEach(x=>x.classList.remove('show'))});
const gs=document.getElementById('globalSearch'), gr=document.getElementById('globalResults'); let gto=null; if(gs){gs.addEventListener('input',()=>{clearTimeout(gto); let q=gs.value.trim(); if(q.length<2){gr.style.display='none';return;} gto=setTimeout(()=>fetch('{{ url('/app/search') }}?q='+encodeURIComponent(q)).then(r=>r.json()).then(d=>{gr.innerHTML=(d.items||[]).map(i=>`<a href="${i.url}"><b>${i.title}</b><small>${i.type} · ${i.desc||''}</small></a>`).join('')||'<a>نتیجه‌ای یافت نشد</a>'; gr.style.display='block';}),250);}); document.addEventListener('click',e=>{if(!e.target.closest('.global-search')) gr.style.display='none'});}
function applyResponsiveTableLabels(){document.querySelectorAll('.table-wrap table').forEach(function(t){var heads=[...t.querySelectorAll('thead th')].map(th=>th.textContent.trim());t.querySelectorAll('tbody tr').forEach(function(tr){[...tr.children].forEach(function(td,i){if(!td.getAttribute('data-label'))td.setAttribute('data-label',heads[i]||'');});});});}
document.addEventListener('DOMContentLoaded',applyResponsiveTableLabels); applyResponsiveTableLabels();

function enhanceFileInputs(){document.querySelectorAll('input[type="file"]:not([data-file-enhanced])').forEach(function(input){input.setAttribute('data-file-enhanced','1');if(!input.id)input.id='file_'+Math.random().toString(36).slice(2);var wrap=document.createElement('div');wrap.className='file-picker';var label=document.createElement('label');label.className='file-picker-btn';label.setAttribute('for',input.id);label.innerHTML='📎 انتخاب فایل';var name=document.createElement('span');name.className='file-picker-name';name.textContent='فایلی انتخاب نشده است';var hint=document.createElement('div');hint.className='file-picker-hint';hint.textContent=input.dataset.hint || 'فرمت‌های مجاز: تصویر، PDF، Word، Excel، ZIP و متن';input.parentNode.insertBefore(wrap,input);wrap.appendChild(input);wrap.appendChild(label);wrap.appendChild(name);wrap.appendChild(hint);input.addEventListener('change',function(){name.textContent=input.files&&input.files[0]?input.files[0].name:'فایلی انتخاب نشده است';});});}
document.addEventListener('DOMContentLoaded',enhanceFileInputs); enhanceFileInputs();
</script>
</body>
</html>

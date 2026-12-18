
<!doctype html>
<html lang="ar" dir="rtl" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f5b45">
    <meta name="description" content="لوحة إدارة منصة EV Yemen">

    <title>@yield('title', 'لوحة الإدارة | EV Yemen')</title>

    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.rtl.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css">
    <link rel="stylesheet" href="{{ asset('admin/css/ev-yemen.css') }}?v={{ filemtime(public_path('admin/css/ev-yemen.css')) }}">

    @stack('styles')
</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary"
      data-page="@yield('page-key', 'index')">

@php
    $menuGroups = [
        [
            'title' => 'الرئيسية',
            'items' => [
                [
                    'label' => 'لوحة التحكم',
                    'icon' => 'bi-grid-1x2-fill',
                    'route' => 'admin.dashboard',
                    'active' => 'admin.dashboard',
                ],
                [
                    'label' => 'التقارير',
                    'icon' => 'bi-graph-up-arrow',
                    'route' => 'admin.reports.index',
                    'active' => 'admin.reports.*',
                ],
            ],
        ],
        [
            'title' => 'إدارة الحسابات',
            'items' => [
                [
                    'label' => 'المستخدمون',
                    'icon' => 'bi-people',
                    'route' => 'admin.users.index',
                    'active' => 'admin.users.*',
                ],
                [
                    'label' => 'طلبات التوثيق',
                    'icon' => 'bi-patch-check',
                    'route' => 'admin.verification.index',
                    'active' => 'admin.verification.*',
                ],
            ],
        ],
        [
            'title' => 'جودة المحتوى والتواصل',
            'items' => [
                [
                    'label' => 'العملات وأسعار الصرف',
                    'icon' => 'bi-currency-exchange',
                    'route' => 'admin.currencies.index',
                    'active' => 'admin.currencies.*',
                ],
                [
                    'label' => 'التقييمات والتعليقات',
                    'icon' => 'bi-star',
                    'route' => 'admin.ratings.index',
                    'active' => 'admin.ratings.*',
                ],
                [
                    'label' => 'إدارة الإشعارات',
                    'icon' => 'bi-bell',
                    'route' => 'admin.notifications.index',
                    'active' => 'admin.notifications.*',
                ],
            ],
        ],
    ];

    $pageTitle = match (true) {
        request()->routeIs('admin.dashboard') => 'لوحة التحكم',
        request()->routeIs('admin.reports.*') => 'التقارير والتحليلات',
        request()->routeIs('admin.currencies.*') => 'العملات وأسعار الصرف',
        request()->routeIs('admin.users.*') => 'المستخدمون',
        request()->routeIs('admin.verification.*') => 'طلبات التوثيق',
        request()->routeIs('admin.ratings.*') => 'التقييمات والتعليقات',
        request()->routeIs('admin.notifications.*') => 'إدارة الإشعارات',
        default => 'إدارة النظام',
    };
@endphp

<div class="app-wrapper">

    {{-- الشريط العلوي --}}
    <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid px-1">

            <ul class="navbar-nav align-items-center ev-header-brand-nav">
                <li class="nav-item">
                    <a class="nav-link ev-top-icon"
                       data-lte-toggle="sidebar"
                       href="#"
                       role="button"
                       aria-label="فتح أو إغلاق القائمة">
                        <i class="bi bi-list"></i>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('admin.dashboard') }}"
                       class="ev-header-brand text-decoration-none">
                        <span class="ev-brand-mark">
                            <img src="{{ asset('admin/images/ev-yemen-app-icon.png') }}" alt="شعار EV Yemen">
                        </span>
                        <span>
                            <strong class="ev-brand-name-green">EV Yemen</strong>
                            <small>لوحة التحكم</small>
                        </span>
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav me-auto align-items-center gap-1">

                <li class="nav-item dropdown">
                    <button class="nav-link ev-top-icon ev-notification-toggle"
                            id="adminActivityNotificationToggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            data-bs-auto-close="outside"
                            aria-expanded="false"
                            aria-label="الإشعارات"
                            title="الإشعارات"
                            data-feed-url="{{ route('admin.activity-notifications.index') }}"
                            data-read-url="{{ route('admin.activity-notifications.read') }}">
                        <i class="bi bi-bell"></i>
                        <span class="ev-notification-badge d-none" id="adminActivityNotificationBadge"></span>
                    </button>

                    <div class="dropdown-menu dropdown-menu-end ev-notification-menu"
                         aria-labelledby="adminActivityNotificationToggle">
                        <div class="ev-notification-menu-head">
                            <div>
                                <strong>إشعارات النشاط</strong>
                                <small>طلبات وتقييمات جديدة</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-link" id="markActivityNotificationsRead">
                                تحديد كمقروء
                            </button>
                        </div>
                        <div class="ev-notification-list" id="adminActivityNotificationList" aria-live="polite">
                            <div class="ev-notification-loading">جارٍ تحميل الإشعارات...</div>
                        </div>
                    </div>
                </li>

                <li class="nav-item dropdown">
                    <a class="ev-profile"
                       href="#"
                       data-bs-toggle="dropdown"
                       aria-expanded="false">

                        <span class="ev-avatar">م</span>

                        <span class="d-none d-sm-block">
                            <strong>{{ auth()->user()?->name ?? 'مدير النظام' }}</strong>
                            <small>حساب الإدارة</small>
                        </span>

                        <i class="bi bi-chevron-down small"></i>
                    </a>

                    <div class="dropdown-menu dropdown-menu-end p-2">
                        <div class="px-2 py-2">
                            <strong class="d-block">
                                {{ auth()->user()?->name ?? 'مدير النظام' }}
                            </strong>
                            <small class="text-secondary">EV Yemen</small>
                        </div>

                        <div class="dropdown-divider"></div>

                        <form method="POST" action="{{ url('/logout') }}">
                            @csrf

                            <button class="dropdown-item rounded-2 ev-logout-button" type="submit">
                                <i class="bi bi-box-arrow-right ms-2"></i>
                                تسجيل الخروج
                            </button>
                        </form>
                    </div>
                </li>

            </ul>
        </div>
    </nav>


    {{-- القائمة الجانبية --}}
    <aside class="app-sidebar" data-bs-theme="dark">

        <a href="{{ route('admin.dashboard') }}"
           class="sidebar-brand ev-brand-area text-decoration-none">

            <span class="ev-brand-mark">
                <img src="{{ asset('admin/images/ev-yemen-app-icon.png') }}" alt="شعار EV Yemen">
            </span>

            <span>
                <strong>EV Yemen</strong>
                <small>منصة السيارات الكهربائية في اليمن</small>
            </span>
        </a>

        <div class="sidebar-wrapper">

            <div class="ev-sidebar-profile">
                <span class="ev-avatar">م</span>

                <span>
                    <strong>{{ auth()->user()?->name ?? 'مدير النظام' }}</strong>
                    <small>إدارة النظام</small>
                </span>
            </div>

            <nav class="mt-1">
                <ul class="nav sidebar-menu flex-column"
                    data-lte-toggle="treeview"
                    role="menu">

                    @foreach($menuGroups as $group)

                        <li class="nav-header">
                            {{ $group['title'] }}
                        </li>

                        @foreach($group['items'] as $item)

                            @php
                                $isActive = request()->routeIs($item['active']);
                            @endphp

                            <li class="nav-item">
                                <a href="{{ route($item['route']) }}"
                                   class="nav-link {{ $isActive ? 'active' : '' }}"
                                   @if($isActive) aria-current="page" @endif>

                                    <i class="nav-icon bi {{ $item['icon'] }}"></i>
                                    <p>{{ $item['label'] }}</p>

                                </a>
                            </li>

                        @endforeach
                    @endforeach

                </ul>
            </nav>

            <div class="ev-sidebar-bottom">
                <span class="ev-online-dot"></span>
                <span>إدارة منصة EV Yemen</span>
            </div>

        </div>
    </aside>


    {{-- محتوى الصفحة --}}
    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center g-2">

                    <div class="col-md-7">
                        <h1 class="ev-page-title">{{ $pageTitle }}</h1>
                        <p class="ev-page-subtitle">
                            إدارة ومتابعة منصة EV Yemen
                        </p>
                    </div>

                    <div class="col-md-5">
                        <ol class="breadcrumb float-md-end">
                            <li class="breadcrumb-item">
                                <a href="{{ route('admin.dashboard') }}">الرئيسية</a>
                            </li>
                            <li class="breadcrumb-item active">
                                {{ $pageTitle }}
                            </li>
                        </ol>
                    </div>

                </div>
            </div>
        </div>

        <div class="app-content">
            @yield('content')
        </div>

    </main>


    {{-- التذييل --}}
    <footer class="app-footer ev-footer">
        <span>© {{ date('Y') }} EV Yemen</span>
        <span>جميع الحقوق محفوظة</span>
        <span>منصة السيارات الكهربائية في اليمن</span>
    </footer>

</div>


{{-- المكتبات --}}
<script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"></script>
<script src="{{ asset('adminlte/dist/js/adminlte.min.js') }}"></script>
@vite('resources/js/app.js')
@stack('scripts')

<script>
(() => {
    const toggle = document.getElementById('adminActivityNotificationToggle');
    const badge = document.getElementById('adminActivityNotificationBadge');
    const list = document.getElementById('adminActivityNotificationList');
    const markReadButton = document.getElementById('markActivityNotificationsRead');
    const notificationMenu = toggle?.closest('.dropdown')?.querySelector('.ev-notification-menu');

    if (!toggle || !badge || !list || !markReadButton || !notificationMenu) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let refreshInProgress = false;

    function updateBadge(count) {
        const unreadCount = Number(count) || 0;
        badge.textContent = '';
        badge.classList.toggle('d-none', unreadCount === 0);
        badge.setAttribute('aria-hidden', 'true');
        toggle.setAttribute('aria-label', unreadCount
            ? `الإشعارات، ${unreadCount} غير مقروءة`
            : 'الإشعارات');
    }

    function renderItems(items) {
        list.replaceChildren();

        if (!items.length) {
            const empty = document.createElement('div');
            empty.className = 'ev-notification-empty';
            empty.textContent = 'لا توجد إشعارات حالياً.';
            list.append(empty);
            return;
        }

        items.forEach((item) => {
            const link = document.createElement('a');
            link.className = `ev-notification-item${item.is_unread ? ' is-unread' : ''}`;
            link.href = item.url;

            const icon = document.createElement('span');
            icon.className = `ev-notification-icon ${item.type === 'rating' ? 'is-rating' : 'is-verification'}`;
            const iconGlyph = document.createElement('i');
            iconGlyph.className = `bi ${item.icon}`;
            icon.append(iconGlyph);

            const text = document.createElement('span');
            text.className = 'ev-notification-copy';
            const title = document.createElement('strong');
            title.textContent = item.title;
            const message = document.createElement('span');
            message.textContent = item.message;
            const time = document.createElement('small');
            time.textContent = item.time;
            text.append(title, message, time);

            const state = document.createElement('span');
            state.className = 'ev-notification-unread-dot';
            state.setAttribute('aria-hidden', 'true');

            link.append(icon, text, state);
            link.addEventListener('click', async (event) => {
                event.preventDefault();
                const destination = link.href;
                await markAllRead();
                window.location.assign(destination);
            });
            list.append(link);
        });
    }

    function positionNotificationMenu() {
        if (toggle.getAttribute('aria-expanded') !== 'true') {
            notificationMenu.removeAttribute('style');
            return;
        }

        const trigger = toggle.getBoundingClientRect();
        const viewportWidth = document.documentElement.clientWidth;
        const viewportHeight = window.innerHeight;
        const menuWidth = Math.min(340, viewportWidth - 16);
        const desiredHeight = Math.min(390, viewportHeight - 24);
        const alignedLeft = trigger.right - menuWidth;
        const left = Math.max(8, Math.min(alignedLeft, viewportWidth - menuWidth - 8));
        const belowTop = Math.ceil(trigger.bottom + 6);
        const availableBelow = Math.max(0, viewportHeight - belowTop - 12);
        const availableAbove = Math.max(0, Math.floor(trigger.top - 18));
        const openAbove = availableBelow < Math.min(220, desiredHeight) && availableAbove > availableBelow;
        const top = openAbove
            ? Math.max(12, Math.floor(trigger.top - Math.min(desiredHeight, availableAbove)))
            : belowTop;
        const availableHeight = openAbove ? trigger.top - top - 6 : availableBelow;

        Object.assign(notificationMenu.style, {
            position: 'fixed',
            inset: 'auto',
            top: `${top}px`,
            right: 'auto',
            left: `${left}px`,
            width: `${menuWidth}px`,
            maxWidth: `${viewportWidth - 16}px`,
            maxHeight: `${Math.max(120, Math.min(desiredHeight, availableHeight))}px`,
            margin: '0',
            transform: 'none',
        });
    }

    async function refreshNotifications(render = false) {
        if (refreshInProgress) return;
        refreshInProgress = true;

        try {
            const response = await fetch(toggle.dataset.feedUrl, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error('تعذر تحميل الإشعارات');
            const data = await response.json();
            updateBadge(data.unread_count);
            if (render) renderItems(data.items || []);
        } catch (error) {
            if (render) {
                list.replaceChildren();
                const failure = document.createElement('div');
                failure.className = 'ev-notification-empty';
                failure.textContent = 'تعذر تحميل الإشعارات. حاول مرة أخرى.';
                list.append(failure);
            }
        } finally {
            refreshInProgress = false;
        }
    }

    async function markAllRead() {
        try {
            const response = await fetch(toggle.dataset.readUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            if (!response.ok) throw new Error('تعذر تحديث حالة الإشعارات');
            updateBadge(0);
            list.querySelectorAll('.ev-notification-item').forEach((item) => {
                item.classList.remove('is-unread');
            });
            return true;
        } catch (error) {
            return false;
        }
    }

    toggle.addEventListener('show.bs.dropdown', () => refreshNotifications(true));
    toggle.addEventListener('shown.bs.dropdown', positionNotificationMenu);
    toggle.addEventListener('hidden.bs.dropdown', () => notificationMenu.removeAttribute('style'));
    markReadButton.addEventListener('click', markAllRead);
    window.addEventListener('resize', positionNotificationMenu);
    refreshNotifications();
    window.setInterval(() => refreshNotifications(), 60000);
})();
</script>

</body>
</html>

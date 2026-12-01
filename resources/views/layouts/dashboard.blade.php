@php
    $currentUser = Auth::user();
    $currentRole = $currentUser->role;
    $pendingCount = $currentUser->isAdmin()
        ? \App\Models\Report::where('status', 'pending')->count()
        : ($currentUser->isResident() ? $currentUser->reports()->where('status', 'pending')->count() : 0);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Overview') - Neighbourhood Waste</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen font-sans antialiased text-gray-800">
<a href="#main-content" class="skip-link">Skip to main content</a>
<div id="sidebarBackdrop" class="fixed inset-0 z-30 hidden bg-gray-950/50 lg:hidden"></div>

<aside id="appSidebar" class="fixed inset-y-0 left-0 z-40 flex h-dvh w-[270px] -translate-x-full flex-col bg-[#20283a] text-white transition-transform duration-200 lg:translate-x-0">
    <div class="flex items-center justify-between gap-3 border-b border-white/10 px-6 py-6">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3" aria-label="Neighbourhood Waste dashboard">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#e88e66] text-[#20283a]"><i class="fas fa-recycle" aria-hidden="true"></i></span>
            <span>
                <span class="block text-base font-bold leading-tight">Neighbourhood Waste</span>
                <span class="mt-1 block text-[11px] uppercase tracking-[0.16em] text-white/55">Kampala collection service</span>
            </span>
        </a>
        <button id="sidebarClose" type="button" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-white/70 transition hover:bg-white/10 hover:text-white focus-visible:outline-white lg:hidden" aria-label="Close navigation">
            <i class="fas fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Main navigation">
        <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.12em] text-white/40">
            {{ $currentUser->isAdmin() ? __('features.operations_overview') : ($currentUser->isCollector() ? __('features.collector_workspace') : __('features.my_service')) }}
        </p>
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'sidebar-link-active' : 'sidebar-link' }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <i class="fas fa-house w-5 text-center" aria-hidden="true"></i><span>{{ $currentUser->isResident() ? __('features.my_service') : __('features.operations_overview') }}</span>
        </a>

        @if ($currentUser->isAdmin())
            <a href="{{ route('bins.index') }}" class="{{ request()->routeIs('bins.*') ? 'sidebar-link-active' : 'sidebar-link' }}" @if (request()->routeIs('bins.*')) aria-current="page" @endif>
                <i class="fas fa-dumpster w-5 text-center" aria-hidden="true"></i><span>{{ __('features.smart_bin_network') }}</span>
            </a>
        @endif

        @if ($currentUser->isAdmin() || $currentUser->isResident())
            <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'sidebar-link-active' : 'sidebar-link' }}" @if (request()->routeIs('reports.*')) aria-current="page" @endif>
                <i class="fas fa-flag w-5 text-center" aria-hidden="true"></i><span class="flex-1">{{ $currentUser->isAdmin() ? __('features.community_reports') : __('features.my_reports') }}</span>
                @if ($pendingCount > 0)
                    <span class="rounded-full bg-[#e88e66] px-2 py-0.5 text-[10px] font-bold text-[#20283a]">{{ $pendingCount }}</span>
                @endif
            </a>
        @endif

        @if ($currentUser->isResident())
            <a href="{{ route('dashboard') }}#collection-notifications" class="sidebar-link">
                <i class="fas fa-bell w-5 text-center" aria-hidden="true"></i><span>{{ __('features.collection_alerts') }}</span>
            </a>
        @endif

        @if ($currentUser->isAdmin() || $currentUser->isCollector())
            <a href="{{ route('collections.index') }}" class="{{ request()->routeIs('collections.*') ? 'sidebar-link-active' : 'sidebar-link' }}" @if (request()->routeIs('collections.*')) aria-current="page" @endif>
                <i class="fas fa-route w-5 text-center" aria-hidden="true"></i><span>{{ $currentUser->isAdmin() ? __('features.pickup_operations') : __('features.my_pickups') }}</span>
            </a>
        @endif

        @if ($currentUser->isAdmin())
            <a href="{{ route('trucks.index') }}" class="{{ request()->routeIs('trucks.*') ? 'sidebar-link-active' : 'sidebar-link' }}" @if (request()->routeIs('trucks.*')) aria-current="page" @endif>
                <i class="fas fa-truck w-5 text-center" aria-hidden="true"></i><span>{{ __('features.collection_fleet') }}</span>
            </a>
            <a href="{{ route('pickers.index') }}" class="{{ request()->routeIs('pickers.*') ? 'sidebar-link-active' : 'sidebar-link' }}" @if (request()->routeIs('pickers.*')) aria-current="page" @endif>
                <i class="fas fa-people-carry-box w-5 text-center" aria-hidden="true"></i><span>{{ __('features.waste_pickers') }}</span>
            </a>
            <a href="{{ route('iot.simulate') }}" class="{{ request()->routeIs('iot.*') ? 'sidebar-link-active' : 'sidebar-link' }}" @if (request()->routeIs('iot.*')) aria-current="page" @endif>
                <i class="fas fa-microchip w-5 text-center" aria-hidden="true"></i><span>{{ __('features.sensor_lab') }}</span>
            </a>
        @endif

        <a href="{{ route('map') }}" class="{{ request()->routeIs('map') ? 'sidebar-link-active' : 'sidebar-link' }}" @if (request()->routeIs('map')) aria-current="page" @endif>
        <i class="fas fa-map-location-dot w-5 text-center" aria-hidden="true"></i><span>{{ __('features.service_map') }}</span>
        </a>
    </nav>

    <div class="shrink-0 border-t border-white/10 p-4">
        <div class="mb-4 flex items-center gap-3 px-2">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 font-bold text-[#e88e66]">{{ strtoupper(substr($currentUser->name, 0, 1)) }}</span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-semibold">{{ $currentUser->name }}</span>
                <span class="mt-0.5 block text-xs capitalize text-white/50">{{ $currentRole }}</span>
            </span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-white/70 transition hover:bg-white/10 hover:text-white">
                <i class="fas fa-arrow-right-from-bracket w-5 text-center" aria-hidden="true"></i> Sign out
            </button>
        </form>
    </div>
</aside>

<div class="min-h-screen lg:pl-[270px]">
    <header class="sticky top-0 z-20 border-b border-[#e8e1d8] bg-[#fbfaf7]/95 px-4 py-4 backdrop-blur sm:px-7 lg:px-10">
        <div class="flex min-h-10 items-center justify-between gap-4">
            <div class="flex min-w-0 items-center gap-3">
                <button id="sidebarToggle" type="button" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#e8e1d8] text-gray-700 hover:bg-gray-50 lg:hidden" aria-label="Open navigation" aria-controls="appSidebar" aria-expanded="false">
                    <i class="fas fa-bars" aria-hidden="true"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="truncate text-xl font-bold text-gray-950 sm:text-2xl">@yield('title', __('features.operations_overview'))</h1>
                    <p class="hidden text-xs text-gray-500 sm:block">{{ now()->format('l, F j, Y') }}</p>
                </div>
            </div>
            <span class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-[#f0c0a9] bg-primary-50 px-3 py-2 text-xs font-bold capitalize text-primary-800">
                <span class="h-2 w-2 rounded-full bg-primary-500"></span>{{ $currentUser->isResident() ? 'Customer' : ucfirst($currentRole) }}
            </span>
            <label class="sr-only" for="locale-switcher">{{ __('features.language') }}</label>
            <select id="locale-switcher" class="rounded-xl border border-[#e8e1d8] bg-white px-2 py-2 text-xs" onchange="window.location.href=this.value">
                @foreach (['en' => 'English', 'lg' => 'Luganda', 'sw' => 'Kiswahili'] as $locale => $label)
                    <option value="{{ route('language.update', $locale) }}" @selected(app()->getLocale() === $locale)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </header>

    <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-[1500px] px-4 py-6 sm:px-7 sm:py-8 lg:px-10">
        <x-validation-summary />
        @if (session('success'))
            <div class="alert-success" role="status">
                <span><i class="fas fa-circle-check mr-2" aria-hidden="true"></i>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="ml-3" aria-label="Dismiss notification"><i class="fas fa-xmark" aria-hidden="true"></i></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert-error" role="alert">
                <span><i class="fas fa-circle-exclamation mr-2" aria-hidden="true"></i>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="ml-3" aria-label="Dismiss notification"><i class="fas fa-xmark" aria-hidden="true"></i></button>
            </div>
        @endif
        <div class="page-enter">@yield('content')</div>
    </main>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const sidebar = document.getElementById('appSidebar');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const mobileNavigation = window.matchMedia('(max-width: 1023px)');

    function setSidebarOpen(isOpen) {
        const wasOpen = sidebarToggle.getAttribute('aria-expanded') === 'true';
        sidebar.classList.toggle('-translate-x-full', !isOpen);
        sidebarBackdrop.classList.toggle('hidden', !isOpen);
        sidebarToggle.setAttribute('aria-expanded', String(isOpen));
        sidebarToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        document.body.classList.toggle('overflow-hidden', isOpen && mobileNavigation.matches);

        if (isOpen) {
            sidebar.querySelector('nav a')?.focus();
        } else if (wasOpen) {
            sidebarToggle.focus();
        }
    }

    sidebarToggle.addEventListener('click', () => setSidebarOpen(sidebar.classList.contains('-translate-x-full')));
    sidebarClose.addEventListener('click', () => setSidebarOpen(false));
    sidebarBackdrop.addEventListener('click', () => setSidebarOpen(false));
    sidebar.querySelector('nav').addEventListener('click', (event) => {
        if (mobileNavigation.matches && event.target.closest('a')) setSidebarOpen(false);
    });
    document.addEventListener('keydown', (event) => {
        const isOpen = sidebarToggle.getAttribute('aria-expanded') === 'true';
        if (event.key === 'Escape' && isOpen) setSidebarOpen(false);

        if (event.key === 'Tab' && isOpen && mobileNavigation.matches) {
            const focusable = Array.from(sidebar.querySelectorAll('a[href], button:not(:disabled)'));
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
    window.addEventListener('resize', () => {
        if (!mobileNavigation.matches && sidebarToggle.getAttribute('aria-expanded') === 'true') {
            setSidebarOpen(false);
        }
    });
</script>
@stack('scripts')
</body>
</html>

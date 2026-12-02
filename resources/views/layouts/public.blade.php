<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CleanKampala') · CleanKampala</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f4faf6] font-sans text-[#10251b]">
    <a href="#main-content" class="skip-link">Skip to main content</a>
    <header class="sticky top-0 z-30 border-b border-[#e1ece5] bg-white/95 backdrop-blur">
        <nav x-data="{ open: false }" class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-8" aria-label="Main navigation">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-[#137548]" aria-label="CleanKampala home">
                <span aria-hidden="true" class="text-2xl text-[#10251b]">♻</span> CleanKampala
            </a>
            <button type="button" class="rounded-lg p-2 text-2xl text-[#137548] md:hidden" @click="open = !open" :aria-expanded="open.toString()" aria-controls="public-menu" aria-label="Toggle navigation">
                <span aria-hidden="true" x-text="open ? '×' : '☰'"></span>
            </button>
            <div id="public-menu" :class="open ? 'flex' : 'hidden'" class="w-full flex-col gap-4 pb-2 text-sm font-semibold text-[#385246] md:flex md:w-auto md:flex-row md:items-center md:pb-0">
                <a href="{{ route('home') }}" class="hover:text-[#137548]">Home</a>
                <a href="{{ route('about') }}" class="hover:text-[#137548]">About</a>
                <a href="{{ route('contact') }}" class="hover:text-[#137548]">Contact</a>
                <a href="{{ route('transparency') }}" class="hover:text-[#137548]">Live dashboard</a>
                <label class="sr-only" for="public-locale">{{ __('features.language') }}</label>
                <select id="public-locale" class="rounded-lg border border-gray-200 bg-white px-2 py-2 text-sm" onchange="window.location.href=this.value">
                    @foreach (['en' => 'English', 'lg' => 'Luganda', 'sw' => 'Kiswahili'] as $locale => $label)
                        <option value="{{ route('language.update', $locale) }}" @selected(app()->getLocale() === $locale)>{{ $label }}</option>
                    @endforeach
                </select>
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-full bg-[#137548] px-4 py-2 text-center text-white hover:bg-[#0e5e39]">My dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-full bg-[#137548] px-4 py-2 text-center text-white hover:bg-[#0e5e39]">Sign in</a>
                @endauth
                <a href="{{ route('pickers.register') }}" class="hover:text-[#137548]">{{ __('features.register_picker') }}</a>
            </div>
        </nav>
    </header>
    @if (session('success'))
        <div class="mx-auto mt-5 max-w-7xl px-5 sm:px-8">
            <div class="alert-success" role="status">{{ session('success') }}</div>
        </div>
    @endif
    @if (session('error'))
        <div class="mx-auto mt-5 max-w-7xl px-5 sm:px-8">
            <div class="alert-error" role="alert">{{ session('error') }}</div>
        </div>
    @endif
    <main id="main-content" tabindex="-1" class="mx-auto max-w-7xl px-5 py-8 sm:px-8">
        <x-validation-summary />
        @yield('content')
    </main>
    <footer class="border-t border-[#e1ece5] bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-7 text-sm text-[#60766b] sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <a href="{{ route('home') }}" class="font-bold text-[#137548]">♻ CleanKampala</a>
            <p>Building cleaner streets, together.</p>
            <div class="flex gap-4">
                <a href="{{ route('about') }}" class="hover:text-[#137548]">About</a>
                <a href="{{ route('contact') }}" class="hover:text-[#137548]">Contact</a>
                <a href="{{ route('transparency') }}" class="hover:text-[#137548]">Dashboard</a>
            </div>
        </div>
    </footer>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('features.transparency')) · Neighbourhood Waste</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#fbfaf7] font-sans text-gray-800">
    <a href="#main-content" class="skip-link">Skip to main content</a>
    <header class="border-b border-[#e8e1d8] bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-4">
            <a href="{{ route('transparency') }}" class="font-bold text-gray-950">Neighbourhood Waste <span class="font-normal text-gray-500">· Kampala</span></a>
            <div class="flex items-center gap-3">
                <a href="{{ route('pickers.register') }}" class="text-sm font-semibold text-primary-700">{{ __('features.register_picker') }}</a>
                <label class="sr-only" for="public-locale">{{ __('features.language') }}</label>
                <select id="public-locale" class="rounded-lg border border-gray-200 bg-white px-2 py-2 text-sm" onchange="window.location.href=this.value">
                    @foreach (['en' => 'English', 'lg' => 'Luganda', 'sw' => 'Kiswahili'] as $locale => $label)
                        <option value="{{ route('language.update', $locale) }}" @selected(app()->getLocale() === $locale)>{{ $label }}</option>
                    @endforeach
                </select>
                <a href="{{ route('login') }}" class="btn-secondary px-3 py-2 text-sm">Sign in</a>
            </div>
        </div>
    </header>
    <main id="main-content" tabindex="-1" class="mx-auto max-w-6xl px-5 py-8">
        <x-validation-summary />
        @if (session('success'))
            <div class="alert-success mb-5" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert-error mb-5" role="alert">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>

@extends('layouts.public')

@section('title', __('features.transparency'))

@section('content')
    <div class="mb-7">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-primary-700">{{ __('features.public_service') }}</p>
        <h1 class="mt-2 text-3xl font-bold text-gray-950">{{ __('features.transparency') }}</h1>
        <p class="mt-2 max-w-2xl text-sm text-gray-600">{{ __('features.transparency_intro') }}</p>
    </div>

    <div class="mb-7 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="stat-card"><p class="text-sm text-gray-500">{{ __('features.active_bins') }}</p><p class="mt-2 text-3xl font-bold">{{ $stats['active_bins'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-gray-500">{{ __('features.completed_collections') }}</p><p class="mt-2 text-3xl font-bold">{{ $stats['completed_collections'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-gray-500">{{ __('features.resolved_reports') }}</p><p class="mt-2 text-3xl font-bold">{{ $stats['resolved_reports'] }}</p></div>
        <div class="stat-card"><p class="text-sm text-gray-500">{{ __('features.registered_pickers') }}</p><p class="mt-2 text-3xl font-bold">{{ $stats['registered_pickers'] }}</p></div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <section class="card">
            <h2 class="mb-4 border-b border-gray-100 pb-3 font-bold text-gray-950">{{ __('features.dumping_hotspots') }}</h2>
            @forelse ($dumpingByArea as $area)
                <div class="flex items-center justify-between border-b border-gray-100 py-3 last:border-0">
                    <span class="font-medium">{{ $area->area }}</span>
                    <span class="badge-warning">{{ $area->report_count }} reports</span>
                </div>
            @empty
                <p class="py-4 text-sm text-gray-500">{{ __('features.no_dumping_reports') }}</p>
            @endforelse
        </section>
        <section class="card">
            <h2 class="mb-4 border-b border-gray-100 pb-3 font-bold text-gray-950">{{ __('features.weather_alerts') }}</h2>
            @forelse ($weatherAlerts as $alert)
                <div class="border-b border-gray-100 py-3 last:border-0">
                    <p class="font-semibold">{{ $alert->area_name }} · {{ ucfirst($alert->severity) }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ number_format($alert->rainfall_mm, 1) }} mm · {{ __('features.expires') }} {{ $alert->valid_until->diffForHumans() }}</p>
                </div>
            @empty
                <p class="py-4 text-sm text-gray-500">{{ __('features.no_weather_alerts') }}</p>
            @endforelse
        </section>
        <section class="card lg:col-span-2">
            <h2 class="mb-4 border-b border-gray-100 pb-3 font-bold text-gray-950">{{ __('features.recent_collections') }}</h2>
            <div class="divide-y divide-gray-100">
                @forelse ($recentCollections as $collection)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <span>{{ $collection->bin->location_name ?? __('features.collection_point') }}</span>
                        <span class="text-sm text-gray-500">{{ $collection->collected_at?->format('M j, Y') ?? $collection->updated_at->format('M j, Y') }}</span>
                    </div>
                @empty
                    <p class="py-4 text-sm text-gray-500">{{ __('features.no_completed_collections') }}</p>
                @endforelse
            </div>
        </section>
    </div>
    <p class="mt-5 text-xs text-gray-500">{{ __('features.privacy_note') }} <a href="{{ route('api.transparency') }}" class="font-semibold text-primary-700">{{ __('features.view_data_api') }}</a>.</p>
@endsection

@extends('layouts.dashboard')

@section('title', __('features.collection_fleet'))

@section('content')

<div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
    <p class="text-sm text-gray-500">{{ $trucks->total() }} vehicles</p>
    <a href="{{ route('trucks.create') }}" class="btn-primary shrink-0">
        <i class="fas fa-plus mr-2" aria-hidden="true"></i> Add vehicle
    </a>
</div>

<form method="GET" action="{{ route('trucks.index') }}" class="card mb-5 flex flex-col gap-3 sm:flex-row">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search vehicle or driver" class="input-field flex-1" aria-label="Search fleet">
    <select name="status" class="input-field sm:max-w-52" aria-label="Filter by vehicle status">
        <option value="">All vehicle statuses</option>
        @foreach (['available', 'on_route', 'maintenance'] as $status)
            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
        @endforeach
    </select>
    <button class="btn-primary">Filter fleet</button>
</form>

<div class="card !p-0">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[900px]">
            <thead>
                <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                    <th class="px-4 py-3">Vehicle</th>
                    <th class="px-4 py-3">Driver</th>
                    <th class="px-4 py-3">Phone</th>
                    <th class="px-4 py-3">Capacity</th>
                    <th class="px-4 py-3">Active pickups</th>
                    <th class="px-4 py-3">{{ __('features.gps_ping') }}</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($trucks as $truck)
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3 font-semibold text-gray-900">{{ $truck->plate_number }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $truck->driver_name }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $truck->driver_phone }}</td>
                        <td class="px-4 py-3 tabular-nums text-gray-700">{{ number_format($truck->capacity) }} kg</td>
                        <td class="px-4 py-3 tabular-nums text-gray-700">{{ $truck->collections->where('status', '!=', 'completed')->count() }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">
                            @if ($truck->location_updated_at)
                                <span class="block">{{ $truck->location_updated_at->diffForHumans() }}</span>
                                <span class="text-gray-400">{{ $truck->latitude }}, {{ $truck->longitude }}</span>
                            @else
                                <span class="text-gray-400">{{ __('features.no_location_ping') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $statusClass = match($truck->status) {
                                    'available' => 'badge-success',
                                    'on_route' => 'badge-info',
                                    'maintenance' => 'badge-warning',
                                    default => 'badge-gray',
                                };
                            @endphp
                            <span class="{{ $statusClass }}">{{ str_replace('_', ' ', $truck->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('trucks.edit', $truck) }}" class="rounded-md p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900" title="Edit vehicle" aria-label="Edit {{ $truck->plate_number }}">
                                    <i class="fas fa-pen" aria-hidden="true"></i>
                                </a>
                                <form action="{{ route('trucks.destroy', $truck) }}" method="POST" onsubmit="return confirm('Delete this vehicle?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md p-2 text-red-600 hover:bg-red-50" title="Delete vehicle" aria-label="Delete {{ $truck->plate_number }}">
                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-gray-500">No vehicles match this fleet view.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-5">{{ $trucks->links() }}</div>

@endsection
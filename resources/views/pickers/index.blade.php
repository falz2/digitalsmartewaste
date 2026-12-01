@extends('layouts.dashboard')

@section('title', __('features.picker_registry'))

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-gray-500">Review community registrations and update participation status.</p>
        <a href="{{ route('pickers.register') }}" class="btn-primary">Open public registration form</a>
    </div>
    <section class="card">
        <div class="divide-y divide-gray-100">
            @forelse ($pickers as $picker)
                <div class="flex flex-wrap items-center justify-between gap-4 py-4">
                    <div>
                        <p class="font-semibold text-gray-900">{{ $picker->name }}</p>
                        <p class="mt-1 text-sm text-gray-500">{{ $picker->phone }} · {{ $picker->service_area }} · {{ $picker->materials ?: 'Materials not specified' }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="badge {{ $picker->status === 'approved' ? 'badge-success' : ($picker->status === 'suspended' ? 'badge-danger' : 'badge-warning') }}">{{ ucfirst($picker->status) }}</span>
                        @if ($picker->status !== 'approved')
                            <form method="POST" action="{{ route('pickers.status', $picker) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="approved">
                                <button class="btn-success px-3 py-2 text-sm">Approve</button>
                            </form>
                        @endif
                        @if ($picker->status !== 'suspended')
                            <form method="POST" action="{{ route('pickers.status', $picker) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="suspended">
                                <button class="btn-secondary px-3 py-2 text-sm">Suspend</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-gray-500">No registrations received yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $pickers->links() }}</div>
    </section>
@endsection

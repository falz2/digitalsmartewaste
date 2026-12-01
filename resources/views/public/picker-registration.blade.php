@extends('layouts.public')

@section('title', __('features.register_picker'))

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-primary-700">{{ __('features.public_service') }}</p>
            <h1 class="mt-2 text-3xl font-bold text-gray-950">{{ __('features.register_picker') }}</h1>
            <p class="mt-2 text-sm text-gray-600">{{ __('features.picker_intro') }}</p>
        </div>
        <form action="{{ route('pickers.store') }}" method="POST" class="card space-y-4">
            @csrf
            <div>
                <label for="name" class="mb-1 block text-sm font-medium">{{ __('features.full_name') }}</label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="120" class="input-field">
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="phone" class="mb-1 block text-sm font-medium">{{ __('features.phone') }}</label>
                <input id="phone" name="phone" value="{{ old('phone') }}" required maxlength="30" class="input-field">
                @error('phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="service_area" class="mb-1 block text-sm font-medium">{{ __('features.service_area') }}</label>
                <input id="service_area" name="service_area" value="{{ old('service_area') }}" required maxlength="120" class="input-field">
                @error('service_area')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="materials" class="mb-1 block text-sm font-medium">{{ __('features.materials') }}</label>
                <input id="materials" name="materials" value="{{ old('materials') }}" maxlength="255" class="input-field">
                @error('materials')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-primary">{{ __('features.submit_registration') }}</button>
        </form>
    </div>
@endsection

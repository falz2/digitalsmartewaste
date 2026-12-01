@extends('layouts.public')

@section('title', $collection->proof_verified_at ? __('features.collection_receipt') : __('features.collection_proof'))

@section('content')
    <section class="card mx-auto max-w-xl">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-primary-700">{{ __('features.collection_proof') }}</p>
        <h1 class="mt-2 text-2xl font-bold text-gray-950">{{ $collection->bin->bin_code ?? __('features.collection_point') }}</h1>
        <p class="mt-1 text-gray-600">{{ $collection->bin->location_name ?? __('features.collection_point') }}</p>
        @if ($collection->proof_verified_at)
            <div class="mt-5 rounded-xl bg-green-50 p-4 text-green-800">
                <p class="font-bold">{{ __('features.proof_verified') }}</p>
                <p class="mt-1 text-sm">{{ $collection->proof_verified_at->format('M j, Y g:i A') }}</p>
            </div>
        @else
            <p class="mt-5 text-sm text-gray-600">{{ __('features.verify_prompt') }}</p>
            <form method="POST" action="{{ route('collections.proof.verify', $collection->proof_token) }}" class="mt-5">
                @csrf
                <button class="btn-primary">{{ __('features.confirm_collection') }}</button>
            </form>
        @endif
    </section>
@endsection

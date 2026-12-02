@extends('layouts.public')

@section('title', 'Kampala Deserves Cleaner Streets')

@section('content')
    <section class="relative isolate overflow-hidden rounded-[2rem] bg-[#dff4e8] px-6 py-16 text-center sm:px-12 sm:py-24 lg:py-28">
        <div aria-hidden="true" class="absolute -left-24 top-12 -z-10 h-72 w-72 rounded-full bg-white/50 blur-2xl"></div>
        <div aria-hidden="true" class="absolute -right-20 bottom-0 -z-10 h-80 w-80 rounded-full bg-[#b8efd1]/70 blur-2xl"></div>
        <p class="mx-auto inline-flex rounded-full bg-[#137548] px-5 py-2 text-sm font-bold text-white">🏙️ SDG 11 — Sustainable Cities &amp; Communities</p>
        <h1 class="mx-auto mt-8 max-w-4xl text-5xl font-black leading-[1.05] tracking-tight text-[#10251b] sm:text-6xl lg:text-7xl">
            Kampala Deserves <span class="text-[#137548]">Cleaner Streets.</span>
        </h1>
        <p class="mx-auto mt-7 max-w-3xl text-lg leading-8 text-[#536b5f] sm:text-xl">
            CleanKampala connects residents, KCCA supervisors, and waste collectors on one smart platform — making garbage collection faster, trackable, and accountable.
        </p>
        <div class="mt-9 flex flex-col justify-center gap-3 sm:flex-row">
            <a href="{{ route('reports.create') }}" class="rounded-full bg-[#137548] px-8 py-4 font-bold text-white shadow-lg shadow-[#137548]/15 transition hover:-translate-y-0.5 hover:bg-[#0e5e39]">Report Uncollected Waste</a>
            <a href="{{ route('transparency') }}" class="rounded-full border-2 border-[#137548] px-8 py-3.5 font-bold text-[#137548] transition hover:bg-white/70">View Live Dashboard</a>
        </div>
        <div class="mx-auto mt-16 grid max-w-3xl grid-cols-3 gap-3 border-t border-[#137548]/15 pt-8 sm:gap-8">
            <div><p class="text-3xl font-black text-[#137548] sm:text-4xl">2,000+</p><p class="mt-1 text-xs text-[#536b5f] sm:text-sm">Tonnes generated daily</p></div>
            <div><p class="text-3xl font-black text-[#137548] sm:text-4xl">&lt;60%</p><p class="mt-1 text-xs text-[#536b5f] sm:text-sm">Currently collected</p></div>
            <div><p class="text-3xl font-black text-[#137548] sm:text-4xl">5</p><p class="mt-1 text-xs text-[#536b5f] sm:text-sm">Divisions covered</p></div>
        </div>
    </section>

    <section class="grid gap-8 py-16 md:grid-cols-3 md:items-center">
        <div class="md:col-span-1">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#137548]">A smarter way forward</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-[#10251b]">Cleaner neighbourhoods start with all of us.</h2>
        </div>
        <p class="leading-7 text-[#60766b] md:col-span-2">Report missed pickups, follow collection activity, and see public service updates in one place. CleanKampala brings the community and collection teams together to make waste services more visible and responsive.</p>
    </section>
    <section class="rounded-3xl bg-[#10251b] p-8 text-white sm:flex sm:items-center sm:justify-between sm:p-10">
        <div>
            <p class="text-sm font-bold uppercase tracking-[0.18em] text-[#69d79c]">See the service in action</p>
            <h2 class="mt-2 text-2xl font-bold">Explore collection updates across Kampala.</h2>
        </div>
        <a href="{{ route('transparency') }}" class="mt-5 inline-flex rounded-full bg-[#69d79c] px-6 py-3 font-bold text-[#10251b] hover:bg-white sm:mt-0">Open live dashboard</a>
    </section>
@endsection

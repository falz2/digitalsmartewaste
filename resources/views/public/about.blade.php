@extends('layouts.public')

@section('title', 'About CleanKampala')

@section('content')
    <section class="rounded-[2rem] bg-[#10251b] px-6 py-16 text-center text-white sm:px-12 sm:py-24">
        <p class="text-xs font-bold uppercase tracking-[0.25em] text-[#69d79c]">About CleanKampala</p>
        <h1 class="mx-auto mt-5 max-w-3xl text-4xl font-black leading-tight tracking-tight sm:text-6xl">Built for Kampala.<br>Built by Kampala.</h1>
        <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-white/70">A student project from Makerere University Business School addressing one of Kampala's most pressing urban challenges.</p>
    </section>

    <section class="grid gap-10 py-16 lg:grid-cols-2 lg:gap-16">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#137548]">The problem we solve</p>
            <h2 class="mt-3 text-4xl font-black tracking-tight text-[#10251b] sm:text-5xl">Why CleanKampala?</h2>
        </div>
        <div class="space-y-5 leading-8 text-[#60766b]">
            <p>Kampala generates over 2,000 tonnes of solid waste every day. Less than 60% of that waste is collected, leaving hundreds of neighbourhoods — especially in low-income areas — dealing with uncollected garbage for days or weeks at a time.</p>
            <p>The challenge is not only the amount of waste. Residents need a simple way to report missed collections, and service teams need reliable information to coordinate pickups and respond to local needs.</p>
        </div>
    </section>

    <section class="grid gap-5 md:grid-cols-3">
        <article class="rounded-3xl border border-[#e1ece5] bg-white p-7">
            <span class="text-3xl" aria-hidden="true">📣</span>
            <h3 class="mt-4 text-xl font-bold">Make reporting simple</h3>
            <p class="mt-2 leading-7 text-[#60766b]">Residents can submit waste and missed-pickup reports with a location so teams know where help is needed.</p>
        </article>
        <article class="rounded-3xl border border-[#e1ece5] bg-white p-7">
            <span class="text-3xl" aria-hidden="true">🚛</span>
            <h3 class="mt-4 text-xl font-bold">Coordinate collections</h3>
            <p class="mt-2 leading-7 text-[#60766b]">Collection operations and service updates help supervisors and collectors work from a shared picture.</p>
        </article>
        <article class="rounded-3xl border border-[#e1ece5] bg-white p-7">
            <span class="text-3xl" aria-hidden="true">🔎</span>
            <h3 class="mt-4 text-xl font-bold">Build public trust</h3>
            <p class="mt-2 leading-7 text-[#60766b]">Public dashboard information makes service activity easier for communities to follow.</p>
        </article>
    </section>

    <section class="mt-16 rounded-3xl bg-[#e1f4e9] p-8 sm:p-10">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#137548]">Made at Makerere University Business School</p>
        <h2 class="mt-3 text-2xl font-extrabold text-[#10251b]">Learning through meaningful local impact.</h2>
        <p class="mt-3 max-w-3xl leading-7 text-[#536b5f]">CleanKampala is developed by Year II Bachelor of Business Computing students as part of the Web Application Development coursework (BUC2231), at the Faculty of Computing and Informatics in Kampala, Uganda.</p>
    </section>
@endsection

@extends('layouts.public')

@section('title', 'Contact Us')

@section('content')
    <section class="rounded-[2rem] bg-[#10251b] px-6 py-14 text-center text-white sm:px-12 sm:py-20">
        <p class="text-xs font-bold uppercase tracking-[0.25em] text-[#69d79c]">Get in touch</p>
        <h1 class="mt-4 text-4xl font-black tracking-tight sm:text-6xl">Contact Us</h1>
        <p class="mx-auto mt-5 max-w-xl text-lg leading-8 text-white/70">Have a question, suggestion, or want to report a technical issue? We'd love to hear from you.</p>
    </section>

    <section class="grid gap-10 py-12 lg:grid-cols-2 lg:gap-16">
        <div class="space-y-8">
            <div>
                <a href="{{ route('home') }}" class="text-2xl font-extrabold tracking-tight text-[#10251b]">CleanKampala</a>
                <p class="mt-4 leading-8 text-[#60766b]">A Smart Waste Management System developed by students of the Bachelor of Business Computing, Year II, at Makerere University Business School as part of the Web Application Development coursework (BUC2231).</p>
            </div>
            <address class="space-y-5 not-italic">
                <div class="flex gap-4">
                    <span class="text-2xl" aria-hidden="true">🏫</span>
                    <p class="leading-6">Makerere University Business School,<br>Faculty of Computing and Informatics,<br>Kampala, Uganda</p>
                </div>
                <div class="flex gap-4">
                    <span class="text-2xl" aria-hidden="true">✉️</span>
                    <a class="font-medium text-[#137548] hover:underline" href="mailto:cleankampala@mubs.ac.ug">cleankampala@mubs.ac.ug</a>
                </div>
                <div class="flex gap-4">
                    <span class="text-2xl" aria-hidden="true">📞</span>
                    <a class="font-medium text-[#137548] hover:underline" href="tel:+256700000000">+256 700 000 000</a>
                </div>
            </address>
        </div>

        <form action="{{ route('contact.send') }}" method="POST" class="rounded-3xl border border-[#e1ece5] bg-white p-6 shadow-sm sm:p-8">
            @csrf
            <h2 class="text-2xl font-bold text-[#10251b]">Send us a message</h2>
            <p class="mt-2 text-sm text-[#60766b]">We’ll get back to you as soon as we can.</p>
            <div class="mt-6 space-y-4">
                <div>
                    <label for="name" class="input-label">Your name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="120" required class="input-field @error('name') input-error @enderror">
                    @error('name')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="input-label">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required class="input-field @error('email') input-error @enderror">
                    @error('email')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="topic" class="input-label">Subject</label>
                    <input id="topic" name="topic" type="text" value="{{ old('topic') }}" maxlength="120" required class="input-field @error('topic') input-error @enderror">
                    @error('topic')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="message" class="input-label">Message</label>
                    <textarea id="message" name="message" rows="5" maxlength="2000" required class="input-field @error('message') input-error @enderror">{{ old('message') }}</textarea>
                    @error('message')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            </div>
            <button type="submit" class="mt-6 w-full rounded-full bg-[#137548] px-6 py-3 font-bold text-white transition hover:bg-[#0e5e39]">Send message</button>
        </form>
    </section>
@endsection

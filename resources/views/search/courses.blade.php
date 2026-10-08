@extends('layouts.app')

@section('title', 'Discover courses')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-stone-900">Discover courses &amp; spaces</h1>
        <p class="mt-1 max-w-2xl text-sm text-stone-600">
            Search what coaches have published on PocketCoach. Shared links still work — this helps you find the same content without an invite URL.
            @guest
                <a href="{{ route('login') }}" class="font-medium text-teal-800 hover:underline">Log in</a> or
                <a href="{{ route('register') }}" class="font-medium text-teal-800 hover:underline">sign up</a> to enroll and save progress.
            @endguest
        </p>
        <form method="GET" action="{{ route('search.courses') }}" class="mt-6 flex flex-col gap-3 sm:flex-row">
            <input type="search" name="q" value="{{ $query }}"
                placeholder="Course title, topic, coach space name…"
                autocomplete="off"
                class="min-w-0 flex-1 rounded-xl border border-stone-300 px-4 py-3 text-stone-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
            <button type="submit" class="rounded-xl bg-stone-900 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-stone-800">
                Search
            </button>
        </form>
        <p class="mt-3 text-xs text-stone-500">
            <a href="{{ route('home') }}#spaces" class="font-medium text-teal-800 hover:underline">Browse all learning spaces</a>
            ·
            <a href="{{ route('my-learning') }}#explore-spaces" class="font-medium text-teal-800 hover:underline">Explore on My learning</a>
        </p>
    </div>

    @if (mb_strlen($query) > 0 && mb_strlen($query) < 2)
        <p class="text-sm text-stone-600">Enter at least 2 characters to search.</p>
    @elseif ($query !== '' && $courses->isEmpty() && $spaces->isEmpty())
        <p class="rounded-2xl border border-stone-200 bg-white px-6 py-10 text-center text-sm text-stone-600 shadow-sm">No courses or spaces matched “{{ $query }}”. Try another keyword or browse spaces on the home page.</p>
    @elseif ($query === '' && $featured->isEmpty())
        <p class="text-sm text-stone-600">Search above, or publish courses in a space to appear here.</p>
    @else
        @if ($query === '' && $featured->isNotEmpty())
            <section class="mb-10">
                <h2 class="text-lg font-semibold text-stone-900">Featured across PocketCoach</h2>
                <p class="mt-1 text-sm text-stone-600">Popular published courses from active coaching spaces.</p>
                @include('search.partials.course-results', ['courses' => $featured])
            </section>
        @endif

        @if ($query !== '' && $spaces->isNotEmpty())
            <section class="mb-10">
                <h2 class="text-lg font-semibold text-stone-900">Spaces</h2>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($spaces as $space)
                        <li class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                            <h3 class="font-bold text-stone-900">{{ $space->name }}</h3>
                            <p class="mt-0.5 font-mono text-xs text-stone-500">/{{ $space->slug }}</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a href="{{ route('public.catalog', $space) }}" class="rounded-full bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">Browse catalog</a>
                                <a href="{{ route('space.register', $space) }}" class="rounded-full border border-stone-300 px-4 py-2 text-sm font-medium text-stone-800 hover:border-teal-400">Register</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($query !== '' && $courses->isNotEmpty())
            <section>
                <h2 class="text-lg font-semibold text-stone-900">Courses</h2>
                @include('search.partials.course-results', ['courses' => $courses])
            </section>
        @endif
    @endif
@endsection

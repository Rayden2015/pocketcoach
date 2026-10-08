@extends('layouts.app')

@section('title', $tenant->name.' — My Space')

@section('content')
    @php($m = $dashboard['membership'] ?? null)
    @php($learner = $dashboard['learner'] ?? [])
    @php($coach = $dashboard['coach'] ?? null)
    @php($isStaff = $m && ($m['is_staff'] ?? false))

    <div class="mb-8 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-teal-700">{{ $tenant->name }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-stone-900">My Space</h1>
            @if ($isStaff)
                <p class="mt-2 max-w-2xl text-sm text-stone-600">Your coaching and appointments for this space, plus learner tools when you enroll.</p>
            @else
                <p class="mt-2 max-w-2xl text-sm text-stone-600">Reflections, your progress, and courses you can join in this space.</p>
            @endif
        </div>
        <a href="{{ route('public.book', $tenant) }}" class="rounded-full border border-teal-200 bg-teal-50 px-4 py-2 text-sm font-medium text-teal-900 hover:bg-teal-100" title="Request a coaching session.">
            Book a session
        </a>
    </div>

    @if (($learner['reflections_enabled'] ?? false) && ! empty($learner['latest_reflection']))
        <div class="mb-8">
            @include('learn.partials.todays-reflection', [
                'tenant' => $tenant,
                'prompt' => $learner['latest_reflection'],
                'hasResponse' => $learner['latest_reflection_has_response'] ?? false,
            ])
        </div>
    @endif

    @if (!empty($learner['continue']))
        <div class="mb-8 rounded-2xl border border-teal-200 bg-teal-50/50 p-6 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-teal-900">Continue where you left off</h2>
            <p class="mt-2 text-stone-800">
                <span class="font-medium text-teal-800">{{ $learner['continue']['course']['title'] ?? '' }}</span>
                <span class="text-stone-500"> — </span>
                {{ $learner['continue']['lesson']['title'] ?? '' }}
            </p>
            <a href="{{ route('learn.lesson', [$tenant, $learner['continue']['lesson']['id'] ?? 0]) }}" class="mt-4 inline-flex rounded-full bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700">Open lesson</a>
        </div>
    @else
        <div class="mb-8 rounded-2xl border border-dashed border-stone-200 bg-stone-50/80 px-5 py-6 text-center text-sm text-stone-600">
            Nothing to continue yet — browse <a href="#courses-to-enroll" class="font-medium text-teal-700 hover:underline">courses below</a> or open <a href="{{ route('my-learning') }}" class="font-medium text-teal-700 hover:underline">My learning</a>.
        </div>
    @endif

    @if ($isStaff)
        <div class="mb-8 rounded-2xl border border-amber-200/90 bg-gradient-to-br from-amber-50 to-white px-5 py-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-amber-900/80">Coaching &amp; appointments</p>
                    <p class="mt-1 text-sm text-stone-700">Manage programs, bookings, and your public booking page.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('coach.home', $tenant) }}" class="shrink-0 rounded-full bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-700">Coach console</a>
                    <a href="{{ route('public.book', $tenant) }}" class="rounded-full border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-teal-800 hover:bg-stone-50">View booking page</a>
                </div>
            </div>
            @if ($coach)
                <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
                    <span class="font-medium text-stone-600">Stats period:</span>
                    @foreach ([7, 30, 90] as $days)
                        <a href="{{ route('learn.dashboard', $tenant).'?stats_days='.$days }}"
                            class="rounded-full px-2.5 py-1 {{ ($coach['stats_period_days'] ?? 7) === $days ? 'bg-amber-600 font-semibold text-white' : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-50' }}">
                            {{ $days }}d
                        </a>
                    @endforeach
                </div>
                <dl class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-stone-200 bg-white/90 px-3 py-3">
                        <dt class="text-[10px] font-semibold uppercase text-stone-500">Live programs</dt>
                        <dd class="text-2xl font-bold tabular-nums text-stone-900">{{ $coach['programs_live'] }}</dd>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white/90 px-3 py-3">
                        <dt class="text-[10px] font-semibold uppercase text-stone-500">Live courses</dt>
                        <dd class="text-2xl font-bold tabular-nums text-stone-900">{{ $coach['courses_live'] }}</dd>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white/90 px-3 py-3">
                        <dt class="text-[10px] font-semibold uppercase text-stone-500">Active enrollments</dt>
                        <dd class="text-2xl font-bold tabular-nums text-stone-900">{{ $coach['active_enrollments'] }}</dd>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white/90 px-3 py-3">
                        <dt class="text-[10px] font-semibold uppercase text-stone-500">Completions ({{ $coach['stats_period_days'] ?? 7 }}d)</dt>
                        <dd class="text-2xl font-bold tabular-nums text-stone-900">{{ $coach['lesson_completions_period'] ?? $coach['lesson_completions_7d'] }}</dd>
                    </div>
                </dl>
            @endif
        </div>
    @endif

    <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_280px] lg:items-start lg:gap-8">
        <section id="courses-to-enroll" class="scroll-mt-24 min-w-0">
            <h2 class="text-lg font-semibold text-stone-900">Courses to enroll for</h2>
            <p class="mt-1 text-sm text-stone-600">Open a course to enroll or start lessons.</p>
            <div class="mt-4">
                @include('learn.partials.enroll-catalog')
            </div>
        </section>

        <aside class="mt-10 lg:mt-0">
            <h2 class="text-lg font-semibold text-stone-900">My stats</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-500">Minutes learned (7 days)</p>
                    <p class="mt-1 text-3xl font-bold tabular-nums text-stone-900">{{ $learner['minutes_learned_7d'] ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-500">Minutes learned (30 days)</p>
                    <p class="mt-1 text-3xl font-bold tabular-nums text-stone-900">{{ $learner['minutes_learned_30d'] ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-500">Courses completed</p>
                    <p class="mt-1 text-3xl font-bold tabular-nums text-teal-700">{{ $learner['courses_completed'] ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-500">In progress</p>
                    <p class="mt-1 text-3xl font-bold tabular-nums text-stone-900">{{ $learner['courses_in_progress'] ?? 0 }}</p>
                </div>
            </div>
        </aside>
    </div>

    <div class="mt-10">
        <a href="{{ route('my-learning') }}" class="text-sm font-medium text-teal-700 hover:underline">← My learning</a>
    </div>
@endsection

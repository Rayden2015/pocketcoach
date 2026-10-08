<ul class="mt-4 space-y-4">
    @foreach ($courses as $course)
        <li class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm transition hover:border-teal-200 hover:shadow-md">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">{{ $course->tenant->name }}</p>
                    @if ($course->program)
                        <p class="mt-0.5 text-xs text-stone-500">{{ $course->program->title }}</p>
                    @endif
                    <h2 class="mt-1 text-lg font-bold text-stone-900">{{ $course->title }}</h2>
                    @if ($course->summary)
                        <p class="mt-1 line-clamp-2 text-sm text-stone-600">{{ $course->summary }}</p>
                    @endif
                    @if ($course->discovery_has_access ?? false)
                        <p class="mt-2 text-xs font-medium text-teal-800">You’re enrolled — continue anytime.</p>
                    @elseif (auth()->check())
                        <p class="mt-2 text-xs text-stone-500">Open to preview · enroll on the course page when ready.</p>
                    @else
                        <p class="mt-2 text-xs text-stone-500">Preview as guest · log in on the course page to enroll.</p>
                    @endif
                </div>
                <a href="{{ route('learn.course', [$course->tenant, $course]) }}"
                    class="inline-flex shrink-0 items-center rounded-full bg-stone-900 px-5 py-2 text-sm font-semibold text-white hover:bg-stone-800">
                    @if ($course->discovery_has_access ?? false)
                        Continue
                    @else
                        View course
                    @endif
                </a>
            </div>
        </li>
    @endforeach
</ul>

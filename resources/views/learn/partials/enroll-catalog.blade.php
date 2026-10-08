@foreach ($programs as $program)
    <section class="mb-8">
        @if ($program->resolvedImageUrl())
            <div class="mb-3">
                @include('learn.partials.catalog-cover', [
                    'imageUrl' => $program->resolvedImageUrl(),
                    'title' => $program->title,
                    'size' => 'program',
                ])
            </div>
        @endif
        <h3 class="text-base font-semibold text-stone-900">{{ $program->title }}</h3>
        @if ($program->summary)
            <p class="mt-1 text-sm text-stone-600">{{ $program->summary }}</p>
        @endif
        <ul class="mt-3 space-y-2">
            @foreach ($program->courses as $course)
                @php($meta = $courseMeta[$course->id] ?? ['is_enrolled' => false, 'free_product_id' => null])
                <li>
                    <a href="{{ route('learn.course', [$tenant, $course]) }}"
                        class="flex gap-4 rounded-xl border border-stone-200 bg-white p-3 shadow-sm transition hover:border-teal-300 hover:shadow">
                        @include('learn.partials.catalog-cover', [
                            'imageUrl' => $course->resolvedImageUrl(),
                            'title' => $course->title,
                            'size' => 'card',
                        ])
                        <span class="min-w-0 flex-1 flex flex-col">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="font-medium text-stone-900">{{ $course->title }}</span>
                                @if ($meta['is_enrolled'])
                                    <span class="rounded-full bg-teal-100 px-2 py-0.5 text-xs font-medium text-teal-900">Enrolled</span>
                                @elseif ($meta['free_product_id'])
                                    <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-medium text-stone-700">Free enrollment</span>
                                @else
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-900">Access on request</span>
                                @endif
                            </span>
                            @if ($course->summary)
                                <span class="mt-0.5 text-sm text-stone-600">{{ $course->summary }}</span>
                            @endif
                            @php($reviewStats = $course->reviewSummaryFromAttributes())
                            @if ($reviewStats['reviews_count'] > 0)
                                <span class="mt-1 block">
                                    @include('learn.partials.course-rating-stars', [
                                        'rating' => $reviewStats['average_rating'],
                                        'count' => $reviewStats['reviews_count'],
                                    ])
                                </span>
                            @endif
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endforeach

@if ($standaloneCourses->isNotEmpty())
    <section class="mb-8">
        <h3 class="text-base font-semibold text-stone-900">Single courses</h3>
        <ul class="mt-3 space-y-2">
            @foreach ($standaloneCourses as $course)
                @php($meta = $courseMeta[$course->id] ?? ['is_enrolled' => false, 'free_product_id' => null])
                <li>
                    <a href="{{ route('learn.course', [$tenant, $course]) }}"
                        class="flex gap-4 rounded-xl border border-stone-200 bg-white p-3 shadow-sm transition hover:border-teal-300 hover:shadow">
                        @include('learn.partials.catalog-cover', [
                            'imageUrl' => $course->resolvedImageUrl(),
                            'title' => $course->title,
                            'size' => 'card',
                        ])
                        <span class="min-w-0 flex-1 flex flex-col">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="font-medium text-stone-900">{{ $course->title }}</span>
                                @if ($meta['is_enrolled'])
                                    <span class="rounded-full bg-teal-100 px-2 py-0.5 text-xs font-medium text-teal-900">Enrolled</span>
                                @elseif ($meta['free_product_id'])
                                    <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-medium text-stone-700">Free enrollment</span>
                                @else
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-900">Access on request</span>
                                @endif
                            </span>
                            @if ($course->summary)
                                <span class="mt-0.5 text-sm text-stone-600">{{ $course->summary }}</span>
                            @endif
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

@if ($programs->isEmpty() && $standaloneCourses->isEmpty())
    <p class="text-sm text-stone-600">No published courses to enroll in yet.</p>
@endif

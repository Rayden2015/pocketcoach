@if ($lesson->resources->isNotEmpty())
    <section class="mt-6 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-sm font-bold text-stone-900">Resources &amp; downloads</h2>
        <p class="mt-1 text-xs text-stone-600">Extra materials from your coach for this lesson.</p>
        <ul class="mt-4 space-y-2">
            @foreach ($lesson->resources as $resource)
                @php($url = $resource->resolvedUrl($tenant ?? $lesson->tenant))
                <li>
                    @if ($url)
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                            class="flex items-center gap-3 rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-sm font-medium text-teal-800 transition hover:border-teal-300 hover:bg-teal-50/80">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-stone-500 ring-1 ring-stone-200" aria-hidden="true">
                                @if ($resource->isFileDownload())
                                    ↓
                                @else
                                    ↗
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                {{ $resource->title }}
                                <span class="mt-0.5 block text-xs font-normal text-stone-500">
                                    {{ $resource->isFileDownload() ? 'Download file' : 'Open link' }}
                                </span>
                            </span>
                        </a>
                    @else
                        <span class="block rounded-xl border border-dashed border-stone-200 px-4 py-3 text-sm text-stone-500">{{ $resource->title }} (unavailable)</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif

<section class="mt-8 rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
    <h3 class="text-sm font-semibold uppercase tracking-wide text-stone-500">Additional resources</h3>
    <p class="mt-1 text-sm text-stone-600">Extra downloads or links (readings, slides, worksheets) shown below the main lesson content.</p>

    @if ($lesson->resources->isNotEmpty())
        <ul class="mt-4 space-y-2">
            @foreach ($lesson->resources as $resource)
                @php($resourceUrl = $resource->resolvedUrl($tenant))
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                    <span>
                        @if ($resourceUrl)
                            <a href="{{ $resourceUrl }}" target="_blank" rel="noopener noreferrer" class="font-medium text-teal-800 hover:underline">{{ $resource->title }}</a>
                        @else
                            <span class="font-medium text-stone-900">{{ $resource->title }}</span>
                        @endif
                        <span class="ml-2 text-xs uppercase text-stone-500">{{ $resource->kind === 'file' ? 'File' : 'Link' }}</span>
                    </span>
                    <span class="flex items-center gap-3">
                        @if ($resourceUrl)
                            <a href="{{ $resourceUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-teal-700 hover:underline">Open</a>
                        @endif
                        <form method="POST" action="{{ route('coach.lessons.resources.destroy', [$tenant, $lesson, $resource]) }}" onsubmit="return confirm('Remove this resource?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-red-700 hover:underline">Remove</button>
                        </form>
                    </span>
                </li>
            @endforeach
        </ul>
    @else
        <p class="mt-3 text-sm text-stone-500">No extra resources yet.</p>
    @endif

    <form method="POST" action="{{ route('coach.lessons.resources.store', [$tenant, $lesson]) }}" enctype="multipart/form-data" class="mt-6 space-y-3 border-t border-stone-100 pt-6">
        @csrf
        <div>
            <label for="resource_title" class="block text-sm font-medium text-stone-700">Title <span class="text-red-600">*</span></label>
            <input id="resource_title" name="title" type="text" required value="{{ old('title') }}"
                class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500"
                placeholder="e.g. Worksheet PDF">
        </div>
        <fieldset class="space-y-2">
            <legend class="text-sm font-medium text-stone-700">Type</legend>
            <label class="mr-4 inline-flex items-center gap-2 text-sm">
                <input type="radio" name="kind" value="link" checked class="text-teal-600" onchange="document.getElementById('resource-link-wrap').classList.remove('hidden'); document.getElementById('resource-file-wrap').classList.add('hidden');">
                Link
            </label>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="radio" name="kind" value="file" class="text-teal-600" onchange="document.getElementById('resource-file-wrap').classList.remove('hidden'); document.getElementById('resource-link-wrap').classList.add('hidden');">
                File upload
            </label>
        </fieldset>
        <div id="resource-link-wrap">
            <label for="resource_url" class="block text-sm font-medium text-stone-700">URL</label>
            <input id="resource_url" name="external_url" type="text" inputmode="url"
                class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 text-sm shadow-sm"
                placeholder="https://…">
        </div>
        <div id="resource-file-wrap" class="hidden">
            <label for="resource_file" class="block text-sm font-medium text-stone-700">File</label>
            <input id="resource_file" name="resource_file" type="file"
                class="mt-1 block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-teal-800">
            <p class="mt-1 text-xs text-stone-500">Max 50 MB. PDF, images, audio, or documents.</p>
        </div>
        <button type="submit" class="rounded-full bg-stone-900 px-4 py-2 text-sm font-semibold text-white hover:bg-stone-800">Add resource</button>
    </form>
</section>

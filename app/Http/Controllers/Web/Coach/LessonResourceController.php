<?php

namespace App\Http\Controllers\Web\Coach;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\Tenant;
use App\Services\LessonResourceStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LessonResourceController extends Controller
{
    public function __construct(
        private LessonResourceStorage $storage,
    ) {}

    public function store(Request $request, Tenant $tenant, Lesson $lesson): RedirectResponse
    {
        abort_unless($lesson->tenant_id === $tenant->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'kind' => ['required', Rule::in([LessonResource::KIND_LINK, LessonResource::KIND_FILE])],
            'external_url' => ['nullable', 'string', 'max:2048', 'required_if:kind,link'],
            'resource_file' => ['nullable', 'file', 'max:51200', 'required_if:kind,file'],
        ]);

        $kind = $validated['kind'];
        $diskPath = null;
        $externalUrl = null;

        if ($kind === LessonResource::KIND_FILE) {
            $file = $request->file('resource_file');
            if (! $file) {
                return back()->withErrors(['resource_file' => 'Choose a file to upload.']);
            }
            $diskPath = $this->storage->storeFile($file, $tenant, $lesson->id);
        } else {
            $externalUrl = trim((string) ($validated['external_url'] ?? ''));
            if ($externalUrl !== '' && ! preg_match('#^https?://#i', $externalUrl)) {
                $externalUrl = 'https://'.$externalUrl;
            }
        }

        $maxSort = (int) LessonResource::query()
            ->where('lesson_id', $lesson->id)
            ->max('sort_order');

        LessonResource::query()->create([
            'tenant_id' => $tenant->id,
            'lesson_id' => $lesson->id,
            'title' => $validated['title'],
            'kind' => $kind,
            'external_url' => $externalUrl,
            'disk_path' => $diskPath,
            'sort_order' => $maxSort + 1,
        ]);

        return redirect()
            ->route('coach.lessons.edit', [$tenant, $lesson])
            ->with('status', 'Resource added.');
    }

    public function destroy(Tenant $tenant, Lesson $lesson, LessonResource $lessonResource): RedirectResponse
    {
        abort_unless($lesson->tenant_id === $tenant->id, 404);
        abort_unless($lessonResource->tenant_id === $tenant->id && $lessonResource->lesson_id === $lesson->id, 404);

        $lessonResource->delete();

        return redirect()
            ->route('coach.lessons.edit', [$tenant, $lesson])
            ->with('status', 'Resource removed.');
    }
}

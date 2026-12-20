<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Tenant;
use App\Services\CourseAccessService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class LearnLessonMediaController extends Controller
{
    public function __construct(
        private CourseAccessService $access,
    ) {}

    public function show(Tenant $tenant, Lesson $lesson): Response
    {
        abort_unless($lesson->tenant_id === $tenant->id, 404);
        abort_unless(filled($lesson->media_disk_path), 404);

        $lesson->load(['module.course', 'course']);
        $course = $lesson->module?->course ?? $lesson->course;
        abort_unless($course !== null && $course->tenant_id === $tenant->id, 404);
        abort_unless($this->access->courseIsReachable($course), 404);

        if (! $this->access->canAccessCourse(auth()->user(), $course)) {
            abort(403);
        }

        $disk = Storage::disk('public');
        abort_unless($disk->exists($lesson->media_disk_path), 404);

        $mime = $disk->mimeType($lesson->media_disk_path) ?: 'application/octet-stream';
        if ($lesson->playbackKind() === Lesson::TYPE_AUDIO && str_starts_with((string) $mime, 'video/')) {
            $mime = 'audio/mp4';
        }

        return $disk->response(
            $lesson->media_disk_path,
            basename($lesson->media_disk_path),
            [
                'Content-Type' => $mime,
                'Accept-Ranges' => 'bytes',
                'Cache-Control' => 'private, max-age=3600',
            ],
        );
    }
}

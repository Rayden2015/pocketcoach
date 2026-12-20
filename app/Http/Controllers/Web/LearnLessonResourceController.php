<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\Tenant;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class LearnLessonResourceController extends Controller
{
    /**
     * Stream an uploaded additional-resource file through the app.
     * Access is gated by a signed URL (same trust model as public disk links,
     * but does not depend on the public/storage symlink).
     */
    public function show(Tenant $tenant, Lesson $lesson, LessonResource $lessonResource): Response
    {
        abort_unless($lesson->tenant_id === $tenant->id, 404);
        abort_unless(
            $lessonResource->tenant_id === $tenant->id
            && (int) $lessonResource->lesson_id === (int) $lesson->id,
            404,
        );
        abort_unless(
            $lessonResource->kind === LessonResource::KIND_FILE
            && filled($lessonResource->disk_path),
            404,
        );

        $disk = Storage::disk('public');
        abort_unless($disk->exists($lessonResource->disk_path), 404);

        $filename = basename($lessonResource->disk_path);
        $mime = $disk->mimeType($lessonResource->disk_path) ?: 'application/octet-stream';

        return $disk->response(
            $lessonResource->disk_path,
            $filename,
            [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
                'Accept-Ranges' => 'bytes',
                'Cache-Control' => 'private, max-age=3600',
            ],
        );
    }
}

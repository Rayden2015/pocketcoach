<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Http\UploadedFile;

final class LessonResourceStorage
{
    public function storeFile(UploadedFile $file, Tenant $tenant, int $lessonId): string
    {
        return $file->store("lessons/{$tenant->id}/{$lessonId}/resources", 'public');
    }
}

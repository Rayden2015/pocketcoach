<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class LessonResource extends Model
{
    public const KIND_LINK = 'link';

    public const KIND_FILE = 'file';

    protected $fillable = [
        'tenant_id',
        'lesson_id',
        'title',
        'kind',
        'external_url',
        'disk_path',
        'sort_order',
    ];

    protected static function booted(): void
    {
        static::deleting(function (LessonResource $resource): void {
            if ($resource->disk_path) {
                Storage::disk('public')->delete($resource->disk_path);
            }
        });
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * Absolute URL for opening this resource.
     * FILE uploads use a signed app route so downloads work without public/storage symlink.
     */
    public function resolvedUrl(?Tenant $tenant = null): ?string
    {
        if ($this->kind === self::KIND_LINK && filled($this->external_url)) {
            $url = (string) $this->external_url;
            if (! preg_match('#^https?://#i', $url)) {
                return 'https://'.$url;
            }

            return $url;
        }

        if ($this->kind === self::KIND_FILE && $this->disk_path) {
            $tenantModel = $tenant ?? $this->tenant;
            if ($tenantModel instanceof Tenant) {
                try {
                    if (Route::has('learn.lesson.resource')) {
                        return URL::signedRoute('learn.lesson.resource', [
                            'tenant' => $tenantModel,
                            'lesson' => $this->lesson_id,
                            'lessonResource' => $this->id,
                        ]);
                    }
                } catch (\Throwable) {
                    // Fall through to public disk URL.
                }
            }

            return Storage::disk('public')->url($this->disk_path);
        }

        return null;
    }

    public function isFileDownload(): bool
    {
        return $this->kind === self::KIND_FILE && filled($this->disk_path);
    }
}

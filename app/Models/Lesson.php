<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Lesson extends Model
{
    public const TYPE_TEXT = 'text';

    public const TYPE_PDF = 'pdf';

    public const TYPE_VIDEO = 'video';

    public const TYPE_AUDIO = 'audio';

    public const TYPE_IMAGE = 'image';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_TEXT,
        self::TYPE_PDF,
        self::TYPE_VIDEO,
        self::TYPE_AUDIO,
        self::TYPE_IMAGE,
    ];

    /** Lesson types that use the full-window media studio viewer. */
    /** @var list<string> */
    public const STUDIO_TYPES = [
        self::TYPE_PDF,
        self::TYPE_VIDEO,
        self::TYPE_AUDIO,
        self::TYPE_IMAGE,
    ];

    protected $fillable = [
        'tenant_id',
        'course_id',
        'module_id',
        'title',
        'slug',
        'lesson_type',
        'body',
        'media_url',
        'media_disk_path',
        'meta',
        'sort_order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Lesson $lesson): void {
            // Delete resources via Eloquent so file cleanup hooks run (DB CASCADE
            // skips model events; MyISAM ignores FKs entirely).
            $lesson->resources()->get()->each(function (LessonResource $resource): void {
                $resource->delete();
            });

            LessonProgress::query()->where('lesson_id', $lesson->id)->delete();

            if ($lesson->media_disk_path) {
                Storage::disk('public')->delete($lesson->media_disk_path);
            }
        });
    }

    /**
     * Public URL for external links, or storage URL for coach uploads.
     */
    public function resolvedMediaUrl(): ?string
    {
        if ($this->media_url) {
            return $this->media_url;
        }
        if ($this->media_disk_path) {
            return Storage::disk('public')->url($this->media_disk_path);
        }

        return null;
    }

    /**
     * Enrolled-learner URL that streams uploaded files with the correct MIME and Range headers.
     * Falls back to the public storage URL if the media route is not registered yet.
     */
    public function learnerPlaybackUrl(Tenant $tenant): ?string
    {
        if ($this->media_disk_path) {
            try {
                if (\Illuminate\Support\Facades\Route::has('learn.lesson.media')) {
                    return route('learn.lesson.media', [$tenant, $this]);
                }
            } catch (\Throwable) {
                // Fall through to storage URL.
            }

            return Storage::disk('public')->url($this->media_disk_path);
        }

        return $this->media_url ?: null;
    }

    /**
     * Player to use in the learner UI. Audio files tagged as video still play as audio.
     */
    public function playbackKind(): string
    {
        if ($this->looksLikeAudio()) {
            return self::TYPE_AUDIO;
        }

        return $this->lesson_type;
    }

    public function looksLikeAudio(): bool
    {
        if ($this->lesson_type === self::TYPE_AUDIO) {
            return true;
        }

        return self::pathLooksLikeAudio($this->media_url)
            || self::pathLooksLikeAudio($this->media_disk_path);
    }

    public static function pathLooksLikeAudio(?string $path): bool
    {
        if (! $path) {
            return false;
        }

        return (bool) preg_match('/\.(mp3|m4a|wav|ogg|oga|aac|flac|opus)(\?|#|$)/i', $path);
    }

    public static function urlIsInlinePlayable(?string $url): bool
    {
        if (! $url) {
            return false;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return true;
        }

        foreach (['drive.google.com', 'docs.google.com', 'dropbox.com', 'canva.com', 'icloud.com'] as $blocked) {
            if ($host === $blocked || str_ends_with($host, '.'.$blocked)) {
                return false;
            }
        }

        return true;
    }

    public function supportsMediaStudio(): bool
    {
        return in_array($this->lesson_type, self::STUDIO_TYPES, true)
            && $this->resolvedMediaUrl() !== null;
    }

    /**
     * Convert a YouTube watch / short URL to an embed URL, if applicable.
     */
    public static function youtubeEmbedUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (preg_match('/youtube\.com\/watch\?([^#]*&)?v=([a-zA-Z0-9_-]{11})/', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[2];
        }
        if (preg_match('/youtu\.be\/([a-zA-Z0-9_-]{11})/', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1];
        }

        return null;
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Course for curriculum display (module-based or standalone root lessons).
     */
    public function courseForDisplay(): ?Course
    {
        return $this->module?->course ?? $this->course;
    }

    /**
     * @return BelongsTo<Module, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * @return HasMany<LessonProgress, $this>
     */
    public function progressRecords(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /**
     * @return HasMany<LessonResource, $this>
     */
    public function resources(): HasMany
    {
        return $this->hasMany(LessonResource::class)->orderBy('sort_order');
    }
}

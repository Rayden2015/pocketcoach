<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class CourseDiscoveryService
{
    public function __construct(
        private CourseAccessService $access,
    ) {}

    /**
     * @return Collection<int, Course>
     */
    public function featuredCourses(int $limit = 12): Collection
    {
        return Course::query()
            ->publishedOnPublicCatalog()
            ->with(['tenant', 'program'])
            ->orderByDesc('is_featured')
            ->orderByDesc('catalog_view_count')
            ->orderBy('title')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Course>
     */
    public function searchCourses(?User $user, string $query, int $limit = 40): Collection
    {
        $needle = $this->needle($query);
        if ($needle === null) {
            return collect();
        }

        $courses = Course::query()
            ->publishedOnPublicCatalog()
            ->where(function (Builder $q) use ($needle): void {
                $q->where('title', 'like', $needle)
                    ->orWhere('summary', 'like', $needle);
            })
            ->with(['tenant', 'program'])
            ->orderByDesc('is_featured')
            ->orderBy('title')
            ->limit($limit)
            ->get();

        return $this->attachAccessFlags($user, $courses);
    }

    /**
     * @return Collection<int, Tenant>
     */
    public function searchSpaces(string $query, int $limit = 12): Collection
    {
        $needle = $this->needle($query);
        if ($needle === null) {
            return collect();
        }

        return Tenant::query()
            ->activeForCatalog()
            ->catalogDiscoverable()
            ->where(function (Builder $q) use ($needle): void {
                $q->where('name', 'like', $needle)
                    ->orWhere('slug', 'like', $needle);
            })
            ->withCount([
                'programs as published_programs_count' => fn (Builder $p) => $p->where('is_published', true),
                'courses as published_standalone_courses_count' => fn (Builder $c) => $c->where('is_published', true)->whereNull('program_id'),
            ])
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Course>
     */
    public function attachAccessFlags(?User $user, Collection $courses): Collection
    {
        return $courses->map(function (Course $course) use ($user): Course {
            $course->setAttribute(
                'discovery_has_access',
                $user !== null && $this->access->canAccessCourse($user, $course),
            );

            return $course;
        });
    }

    private function needle(string $query): ?string
    {
        $q = trim($query);
        if ($q === '' || mb_strlen($q) < 2) {
            return null;
        }
        $q = mb_substr($q, 0, 120);

        return '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
    }
}

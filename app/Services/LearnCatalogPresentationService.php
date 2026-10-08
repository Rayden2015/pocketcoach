<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Program;
use App\Models\ReflectionResponse;
use App\Models\Tenant;
use App\Models\User;

final class LearnCatalogPresentationService
{
    public function __construct(
        private CourseAccessService $access,
        private FreeProductLookup $freeProducts,
        private LatestReflectionPromptService $latestReflection,
    ) {}

    /**
     * @return array{
     *     programs: \Illuminate\Support\Collection<int, Program>,
     *     standaloneCourses: \Illuminate\Support\Collection<int, Course>,
     *     courseMeta: array<int, array{is_enrolled: bool, free_product_id: int|null}>,
     *     reflectionsEnabled: bool,
     *     latestReflection: \App\Models\ReflectionPrompt|null,
     *     latestReflectionHasResponse: bool,
     * }
     */
    public function forTenant(Tenant $tenant, ?User $user): array
    {
        $programs = Program::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_published', true)
            ->with([
                'courses' => fn ($q) => $q->where('is_published', true)
                    ->withAvg('reviews', 'rating')
                    ->withCount('reviews')
                    ->orderBy('sort_order'),
            ])
            ->orderBy('sort_order')
            ->get();

        $accessibleIds = $user
            ? collect($this->access->accessibleCourseIdsForUserInTenant($user, $tenant->id))->flip()
            : collect();

        $standaloneCourses = Course::query()
            ->where('tenant_id', $tenant->id)
            ->whereNull('program_id')
            ->where('is_published', true)
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->orderBy('sort_order')
            ->get();

        $courseMeta = [];
        foreach ($programs as $program) {
            foreach ($program->courses as $course) {
                $courseMeta[$course->id] = [
                    'is_enrolled' => $accessibleIds->has($course->id),
                    'free_product_id' => $this->freeProducts->productIdForCourse($tenant, $course),
                ];
            }
        }
        foreach ($standaloneCourses as $course) {
            $courseMeta[$course->id] = [
                'is_enrolled' => $accessibleIds->has($course->id),
                'free_product_id' => $this->freeProducts->productIdForCourse($tenant, $course),
            ];
        }

        $reflectionCfg = TenantEngagementSettings::reflections($tenant);
        $latestReflection = $this->latestReflection->forTenant($tenant);
        $latestReflectionHasResponse = false;
        if ($latestReflection !== null && $user !== null) {
            $latestReflectionHasResponse = ReflectionResponse::query()
                ->where('reflection_prompt_id', $latestReflection->id)
                ->where('user_id', $user->id)
                ->exists();
        }

        return [
            'programs' => $programs,
            'standaloneCourses' => $standaloneCourses,
            'courseMeta' => $courseMeta,
            'reflectionsEnabled' => $reflectionCfg['enabled'],
            'latestReflection' => $latestReflection,
            'latestReflectionHasResponse' => $latestReflectionHasResponse,
        ];
    }
}

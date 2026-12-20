<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\User;

class CourseAccessService
{
    public function canAccessCourse(?User $user, Course $course): bool
    {
        if ($user === null) {
            return false;
        }

        if (Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', 'active')
            ->exists()) {
            return true;
        }

        if ($course->program_id === null) {
            return false;
        }

        // Program-wide enrollment only grants access while the program still exists.
        if (! Program::query()->whereKey($course->program_id)->exists()) {
            return false;
        }

        return Enrollment::query()
            ->where('user_id', $user->id)
            ->where('program_id', $course->program_id)
            ->where('status', 'active')
            ->exists();
    }

    /**
     * @return list<int>
     */
    public function accessibleCourseIdsForUserInTenant(?User $user, int $tenantId): array
    {
        if ($user === null) {
            return [];
        }

        $enrollments = Enrollment::query()
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->get(['course_id', 'program_id']);

        $ids = collect();
        $programIds = collect();

        foreach ($enrollments as $enrollment) {
            if ($enrollment->course_id !== null) {
                $ids->push((int) $enrollment->course_id);
            }
            if ($enrollment->program_id !== null) {
                $programIds->push((int) $enrollment->program_id);
            }
        }

        if ($programIds->isNotEmpty()) {
            // Ignore enrollments whose program was deleted (orphaned program_id rows).
            $existingProgramIds = Program::query()
                ->whereIn('id', $programIds->unique()->values())
                ->pluck('id');

            if ($existingProgramIds->isNotEmpty()) {
                $ids = $ids->merge(
                    Course::query()
                        ->whereIn('program_id', $existingProgramIds)
                        ->pluck('id'),
                );
            }
        }

        if ($ids->isEmpty()) {
            return [];
        }

        // Only return courses that still exist in this tenant (deleted catalog items
        // must not remain reachable via stale enrollment course_id values).
        return Course::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $ids->unique()->values())
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }
}

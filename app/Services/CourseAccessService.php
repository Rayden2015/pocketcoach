<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\User;

class CourseAccessService
{
    /**
     * Whether the course is reachable for learners.
     * Standalone courses (program_id null) are fine; courses whose parent
     * program was deleted (orphaned program_id — common on MyISAM) are not.
     */
    public function courseIsReachable(Course $course): bool
    {
        if ($course->program_id === null) {
            return true;
        }

        return Program::query()->whereKey($course->program_id)->exists();
    }

    public function canAccessCourse(?User $user, Course $course): bool
    {
        if ($user === null) {
            return false;
        }

        // Orphaned program courses stay inaccessible even with a course-level
        // enrollment (DB FK cascades are ignored on MyISAM).
        if (! $this->courseIsReachable($course)) {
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

        // Only return courses that still exist in this tenant and whose parent
        // program (when set) still exists. Orphaned program_id rows must never
        // appear on My learning (MyISAM ignores FK cascades).
        $courses = Course::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $ids->unique()->values())
            ->get(['id', 'program_id']);

        $referencedProgramIds = $courses
            ->pluck('program_id')
            ->filter()
            ->unique()
            ->values();

        $existingProgramIds = $referencedProgramIds->isEmpty()
            ? collect()
            : Program::query()->whereIn('id', $referencedProgramIds)->pluck('id')->flip();

        return $courses
            ->filter(function (Course $course) use ($existingProgramIds): bool {
                return $course->program_id === null
                    || $existingProgramIds->has((int) $course->program_id);
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }
}

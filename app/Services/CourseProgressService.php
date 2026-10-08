<?php

namespace App\Services;

use App\Models\Course;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Support\Collection;

final class CourseProgressService
{
    /**
     * @return array{
     *     lessons_total: int,
     *     lessons_completed: int,
     *     percent: int,
     *     is_complete: bool,
     *     completed_lesson_ids: Collection<int, int>
     * }
     */
    public function forCourse(Course $course, User $user): array
    {
        $course->loadMissing(CourseCurriculumService::eagerLoadPublishedCurriculum());
        $lessonIds = CourseCurriculumService::flattenedPublishedLessons($course)->pluck('id');
        $total = $lessonIds->count();

        if ($total === 0) {
            return [
                'lessons_total' => 0,
                'lessons_completed' => 0,
                'percent' => 0,
                'is_complete' => false,
                'completed_lesson_ids' => collect(),
            ];
        }

        $completedLessonIds = LessonProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('lesson_id', $lessonIds)
            ->whereNotNull('completed_at')
            ->pluck('lesson_id');

        $completed = $completedLessonIds->count();
        $percent = (int) round(100 * $completed / $total);

        return [
            'lessons_total' => $total,
            'lessons_completed' => $completed,
            'percent' => $percent,
            'is_complete' => $completed >= $total,
            'completed_lesson_ids' => $completedLessonIds,
        ];
    }
}

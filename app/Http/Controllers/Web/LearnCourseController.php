<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\LessonProgress;
use App\Models\Tenant;
use App\Services\CourseAccessService;
use App\Services\CourseCurriculumService;
use App\Services\FreeProductLookup;
use Illuminate\View\View;

class LearnCourseController extends Controller
{
    public function __construct(
        private CourseAccessService $access,
        private FreeProductLookup $freeProducts,
    ) {}

    public function show(Tenant $tenant, Course $course): View
    {
        abort_unless($course->tenant_id === $tenant->id, 404);
        // Orphaned program courses (parent program missing) are treated as deleted.
        abort_unless($this->access->courseIsReachable($course), 404);

        $user = auth()->user();
        $canAccess = $this->access->canAccessCourse($user, $course);
        $freeProductId = $canAccess ? null : $this->freeProducts->productIdForCourse($tenant, $course);

        $course->load(CourseCurriculumService::eagerLoadPublishedCurriculum());

        $lessonIds = CourseCurriculumService::flattenedPublishedLessons($course)->pluck('id');
        $completedLessonIds = collect();
        $lessonsTotal = $lessonIds->count();
        $lessonsCompleted = 0;
        if ($canAccess && $lessonIds->isNotEmpty()) {
            $completedLessonIds = LessonProgress::query()
                ->where('user_id', $user->id)
                ->whereIn('lesson_id', $lessonIds)
                ->whereNotNull('completed_at')
                ->pluck('lesson_id');
            $lessonsCompleted = $completedLessonIds->count();
        }

        $courseProgressPercent = $lessonsTotal > 0
            ? (int) round(100 * $lessonsCompleted / $lessonsTotal)
            : 0;

        $course->loadAvg('reviews', 'rating')->loadCount('reviews');
        $reviewsSummary = $course->reviewSummaryFromAttributes();

        $myReview = null;
        if ($canAccess && $user !== null) {
            $myReview = CourseReview::query()
                ->where('course_id', $course->id)
                ->where('user_id', $user->id)
                ->first();
        }

        return view('learn.course', [
            'tenant' => $tenant,
            'course' => $course,
            'canAccess' => $canAccess,
            'freeProductId' => $freeProductId,
            'completedLessonIds' => $completedLessonIds,
            'lessonsTotal' => $lessonsTotal,
            'lessonsCompleted' => $lessonsCompleted,
            'courseProgressPercent' => $courseProgressPercent,
            'reviewsSummary' => $reviewsSummary,
            'myReview' => $myReview,
        ]);
    }
}

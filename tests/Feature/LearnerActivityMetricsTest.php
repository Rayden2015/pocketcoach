<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LearnerActivityMetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearnerActivityMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_minutes_learned_sums_position_seconds_and_completion_fallback(): void
    {
        $tenant = Tenant::query()->create(['name' => 'T', 'slug' => 't']);
        $user = User::factory()->create();
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'C',
            'slug' => 'c',
            'sort_order' => 1,
            'is_published' => true,
        ]);
        $lessonA = Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'A',
            'slug' => 'a',
            'lesson_type' => 'text',
            'sort_order' => 1,
            'is_published' => true,
        ]);
        $lessonB = Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'B',
            'slug' => 'b',
            'lesson_type' => 'text',
            'sort_order' => 2,
            'is_published' => true,
        ]);

        LessonProgress::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'lesson_id' => $lessonA->id,
            'position_seconds' => 600,
            'updated_at' => now(),
        ]);

        LessonProgress::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'lesson_id' => $lessonB->id,
            'completed_at' => now(),
            'position_seconds' => 0,
            'updated_at' => now(),
        ]);

        $minutes = app(LearnerActivityMetricsService::class)->minutesLearned($user->id, $tenant->id, 7);

        $this->assertSame(13, $minutes);
    }
}

<?php

namespace Tests\Feature\Api;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\Program;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LearnerCourseResourcesApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_payload_includes_lesson_resources(): void
    {
        $tenant = Tenant::query()->create(['name' => 'T', 'slug' => 't', 'status' => Tenant::STATUS_ACTIVE]);
        $user = User::factory()->create();
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'P',
            'slug' => 'p',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'C',
            'slug' => 'c',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $lesson = Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'L',
            'slug' => 'l',
            'sort_order' => 0,
            'is_published' => true,
            'lesson_type' => 'text',
        ]);
        LessonResource::query()->create([
            'tenant_id' => $tenant->id,
            'lesson_id' => $lesson->id,
            'title' => 'Worksheet',
            'kind' => LessonResource::KIND_LINK,
            'external_url' => 'https://example.com/sheet',
            'sort_order' => 0,
        ]);
        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'course_id' => $course->id,
            'source' => 'test',
            'status' => 'active',
        ]);

        Sanctum::actingAs($user);

        $this->getJson("/api/v1/tenants/t/courses/{$course->id}")
            ->assertOk()
            ->assertJsonPath('data.modules.0.lessons.0.resources.0.title', 'Worksheet')
            ->assertJsonPath('data.modules.0.lessons.0.resources.0.url', 'https://example.com/sheet');
    }
}

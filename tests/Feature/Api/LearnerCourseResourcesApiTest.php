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
use Illuminate\Support\Facades\Storage;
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

    public function test_course_payload_file_resource_url_uses_signed_download_route(): void
    {
        Storage::fake('public');
        $tenant = Tenant::query()->create(['name' => 'T', 'slug' => 't-file', 'status' => Tenant::STATUS_ACTIVE]);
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

        $diskPath = "lessons/{$tenant->id}/{$lesson->id}/resources/audio.mp3";
        Storage::disk('public')->put($diskPath, 'audio');

        $resource = LessonResource::query()->create([
            'tenant_id' => $tenant->id,
            'lesson_id' => $lesson->id,
            'title' => 'Lesson audio',
            'kind' => LessonResource::KIND_FILE,
            'disk_path' => $diskPath,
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

        $response = $this->getJson("/api/v1/tenants/{$tenant->slug}/courses/{$course->id}")
            ->assertOk()
            ->assertJsonPath('data.modules.0.lessons.0.resources.0.title', 'Lesson audio')
            ->assertJsonPath('data.modules.0.lessons.0.resources.0.is_download', true);

        $url = $response->json('data.modules.0.lessons.0.resources.0.url');
        $this->assertIsString($url);
        $this->assertStringContainsString(
            "/{$tenant->slug}/learn/lessons/{$lesson->id}/resources/{$resource->id}/file",
            $url,
        );
        $this->assertStringContainsString('signature=', $url);

        $this->get($url)->assertOk();
    }
}

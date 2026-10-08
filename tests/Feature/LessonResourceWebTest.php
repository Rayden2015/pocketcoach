<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\Module;
use App\Models\Product;
use App\Models\Program;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LessonResourceWebTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{tenant: Tenant, lesson: Lesson, owner: User}
     */
    private function publishedLessonWithOwner(): array
    {
        $tenant = Tenant::query()->create(['name' => 'T', 'slug' => 't']);
        $owner = User::factory()->create();
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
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
        $module = Module::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'M',
            'slug' => 'm',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $lesson = Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'module_id' => $module->id,
            'title' => 'L1',
            'slug' => 'l1',
            'lesson_type' => 'text',
            'body' => 'Body',
            'sort_order' => 0,
            'is_published' => true,
        ]);

        return compact('tenant', 'lesson', 'owner');
    }

    public function test_coach_can_add_link_resource_on_lesson_edit(): void
    {
        ['tenant' => $tenant, 'lesson' => $lesson, 'owner' => $owner] = $this->publishedLessonWithOwner();

        $this->actingAs($owner)
            ->post(route('coach.lessons.resources.store', [$tenant, $lesson]), [
                'title' => 'Worksheet',
                'kind' => LessonResource::KIND_LINK,
                'external_url' => 'example.com/sheet',
            ])
            ->assertRedirect(route('coach.lessons.edit', [$tenant, $lesson]));

        $this->assertDatabaseHas('lesson_resources', [
            'tenant_id' => $tenant->id,
            'lesson_id' => $lesson->id,
            'title' => 'Worksheet',
            'kind' => LessonResource::KIND_LINK,
            'external_url' => 'https://example.com/sheet',
        ]);
    }

    public function test_coach_can_upload_file_resource_and_remove_it(): void
    {
        Storage::fake('public');
        ['tenant' => $tenant, 'lesson' => $lesson, 'owner' => $owner] = $this->publishedLessonWithOwner();

        $this->actingAs($owner)
            ->post(route('coach.lessons.resources.store', [$tenant, $lesson]), [
                'title' => 'Handout PDF',
                'kind' => LessonResource::KIND_FILE,
                'resource_file' => UploadedFile::fake()->create('handout.pdf', 100),
            ])
            ->assertRedirect(route('coach.lessons.edit', [$tenant, $lesson]));

        $resource = LessonResource::query()->firstWhere('title', 'Handout PDF');
        $this->assertNotNull($resource);
        $this->assertNotNull($resource->disk_path);
        Storage::disk('public')->assertExists($resource->disk_path);

        $this->actingAs($owner)
            ->delete(route('coach.lessons.resources.destroy', [
                'tenant' => $tenant,
                'lesson' => $lesson,
                'lessonResource' => $resource,
            ]))
            ->assertRedirect(route('coach.lessons.edit', [$tenant, $lesson]));

        $this->assertDatabaseMissing('lesson_resources', ['id' => $resource->id]);
    }

    public function test_enrolled_learner_sees_resources_on_lesson_page(): void
    {
        ['tenant' => $tenant, 'lesson' => $lesson] = $this->publishedLessonWithOwner();

        LessonResource::query()->create([
            'tenant_id' => $tenant->id,
            'lesson_id' => $lesson->id,
            'title' => 'Extra reading',
            'kind' => LessonResource::KIND_LINK,
            'external_url' => 'https://read.example',
            'sort_order' => 1,
        ]);

        $course = Course::query()->findOrFail($lesson->course_id);
        Product::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Free',
            'slug' => 'free-enroll',
            'type' => Product::TYPE_FREE,
            'currency' => 'NGN',
            'course_id' => $course->id,
            'is_active' => true,
        ]);

        $learner = User::factory()->create();
        $this->actingAs($learner)
            ->post(route('learn.course.enroll', [$tenant, $course]))
            ->assertRedirect(route('learn.course', [$tenant, $course]));

        $this->actingAs($learner)
            ->get(route('learn.lesson', [$tenant, $lesson]))
            ->assertOk()
            ->assertSee('Extra reading', false)
            ->assertSee('Open link', false);
    }
}

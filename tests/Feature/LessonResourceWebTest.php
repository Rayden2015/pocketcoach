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
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class LessonResourceWebTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{tenant: Tenant, lesson: Lesson, owner: User, module: Module, course: Course}
     */
    private function publishedLessonWithOwner(): array
    {
        $tenant = Tenant::query()->create(['name' => 'T', 'slug' => 't', 'status' => Tenant::STATUS_ACTIVE]);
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

        return compact('tenant', 'lesson', 'owner', 'module', 'course');
    }

    public function test_lesson_create_page_mentions_additional_resources(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'module' => $module] = $this->publishedLessonWithOwner();

        $this->actingAs($owner)
            ->get(route('coach.lessons.create', ['tenant' => $tenant, 'module_id' => $module->id]))
            ->assertOk()
            ->assertSee('Additional resources', false)
            ->assertDontSee('Add resource', false);
    }

    public function test_lesson_edit_page_shows_additional_resources_manager(): void
    {
        ['tenant' => $tenant, 'lesson' => $lesson, 'owner' => $owner] = $this->publishedLessonWithOwner();

        $this->actingAs($owner)
            ->get(route('coach.lessons.edit', [$tenant, $lesson]))
            ->assertOk()
            ->assertSee('Additional resources', false)
            ->assertSee('Add resource', false);
    }

    public function test_creating_lesson_redirects_to_edit_with_additional_resources(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'module' => $module] = $this->publishedLessonWithOwner();

        $response = $this->actingAs($owner)
            ->post(route('coach.lessons.store', $tenant), [
                'module_id' => $module->id,
                'title' => 'Day 1 audio companion',
                'lesson_type' => 'text',
                'material_source' => 'none',
                'sort_order' => 1,
                'is_published' => '1',
            ]);

        $lesson = Lesson::query()->firstWhere('title', 'Day 1 audio companion');
        $this->assertNotNull($lesson);
        $response->assertRedirect(route('coach.lessons.edit', [$tenant, $lesson]));

        $this->actingAs($owner)
            ->get(route('coach.lessons.edit', [$tenant, $lesson]))
            ->assertOk()
            ->assertSee('Additional resources', false)
            ->assertSee('Add resource', false);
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

    public function test_uploaded_file_resource_opens_via_signed_download_route(): void
    {
        Storage::fake('public');
        ['tenant' => $tenant, 'lesson' => $lesson, 'owner' => $owner] = $this->publishedLessonWithOwner();

        Storage::disk('public')->put(
            "lessons/{$tenant->id}/{$lesson->id}/resources/day0.mp3",
            'fake-audio-bytes',
        );

        $resource = LessonResource::query()->create([
            'tenant_id' => $tenant->id,
            'lesson_id' => $lesson->id,
            'title' => 'Audio. Day 0 - Entering the Journey Part 1',
            'kind' => LessonResource::KIND_FILE,
            'disk_path' => "lessons/{$tenant->id}/{$lesson->id}/resources/day0.mp3",
            'sort_order' => 1,
        ]);

        $url = $resource->resolvedUrl($tenant);
        $this->assertNotNull($url);
        $this->assertStringContainsString("/learn/lessons/{$lesson->id}/resources/{$resource->id}/file", $url);
        $this->assertStringContainsString('signature=', $url);

        $this->actingAs($owner)
            ->get(route('coach.lessons.edit', [$tenant, $lesson]))
            ->assertOk()
            ->assertSee('Audio. Day 0 - Entering the Journey Part 1', false)
            ->assertSee('Open', false);

        $this->get($url)
            ->assertOk();

        $this->get(route('learn.lesson.resource', [
            'tenant' => $tenant,
            'lesson' => $lesson,
            'lessonResource' => $resource,
        ]))->assertForbidden();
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

    public function test_enrolled_learner_can_open_file_resource_from_lesson_page(): void
    {
        Storage::fake('public');
        ['tenant' => $tenant, 'lesson' => $lesson, 'course' => $course] = $this->publishedLessonWithOwner();

        Storage::disk('public')->put(
            "lessons/{$tenant->id}/{$lesson->id}/resources/clip.mp3",
            'audio-bytes',
        );

        $resource = LessonResource::query()->create([
            'tenant_id' => $tenant->id,
            'lesson_id' => $lesson->id,
            'title' => 'Lesson audio',
            'kind' => LessonResource::KIND_FILE,
            'disk_path' => "lessons/{$tenant->id}/{$lesson->id}/resources/clip.mp3",
            'sort_order' => 1,
        ]);

        Product::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Free',
            'slug' => 'free-enroll-audio',
            'type' => Product::TYPE_FREE,
            'currency' => 'NGN',
            'course_id' => $course->id,
            'is_active' => true,
        ]);

        $learner = User::factory()->create();
        $this->actingAs($learner)
            ->post(route('learn.course.enroll', [$tenant, $course]))
            ->assertRedirect();

        $signedPath = parse_url(
            URL::signedRoute('learn.lesson.resource', [
                'tenant' => $tenant,
                'lesson' => $lesson,
                'lessonResource' => $resource,
            ]),
            PHP_URL_PATH,
        );

        $this->actingAs($learner)
            ->get(route('learn.lesson', [$tenant, $lesson]))
            ->assertOk()
            ->assertSee('Lesson audio', false)
            ->assertSee('Download file', false)
            ->assertSee($signedPath, false);

        $this->get($resource->resolvedUrl($tenant))
            ->assertOk();
    }
}

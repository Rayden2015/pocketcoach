<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Program;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoachWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_program_via_browser(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Coach Space', 'slug' => 'cs']);
        $user = User::factory()->create();
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);

        $this->actingAs($user);

        $this->post('/cs/coach/programs', [
            'title' => 'My program',
            'summary' => 'Hello',
            'sort_order' => 0,
            'is_published' => '1',
        ])->assertRedirect(route('coach.programs.index', $tenant));

        $this->assertDatabaseHas('programs', [
            'tenant_id' => $tenant->id,
            'title' => 'My program',
            'is_published' => true,
        ]);
    }

    public function test_learner_cannot_post_program(): void
    {
        $tenant = Tenant::query()->create(['name' => 'T', 'slug' => 't']);
        $user = User::factory()->create();
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'learner',
        ]);

        $this->actingAs($user);

        $this->post('/t/coach/programs', [
            'title' => 'X',
        ])->assertForbidden();
    }

    public function test_staff_can_create_course_under_program(): void
    {
        ['tenant' => $tenant, 'user' => $user] = $this->staffWithTenant('cs');
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'Prog',
            'slug' => 'prog',
            'sort_order' => 0,
            'is_published' => false,
        ]);

        $this->actingAs($user);

        $this->post("/{$tenant->slug}/coach/courses", [
            'program_id' => $program->id,
            'title' => 'Foundations',
            'summary' => 'Intro',
            'sort_order' => 1,
            'is_published' => '1',
        ])->assertRedirect(route('coach.courses.index', ['tenant' => $tenant, 'program_id' => $program->id]));

        $this->assertDatabaseHas('courses', [
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'Foundations',
            'slug' => 'foundations',
            'is_published' => true,
        ]);
    }

    public function test_staff_can_create_module_under_course(): void
    {
        ['tenant' => $tenant, 'user' => $user] = $this->staffWithTenant('cs');
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'P',
            'slug' => 'p',
            'sort_order' => 0,
            'is_published' => false,
        ]);
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'C',
            'slug' => 'c',
            'sort_order' => 0,
            'is_published' => false,
        ]);

        $this->actingAs($user);

        $this->post("/{$tenant->slug}/coach/modules", [
            'course_id' => $course->id,
            'title' => 'Week one',
            'sort_order' => 2,
            'is_published' => '1',
        ])->assertRedirect(route('coach.modules.index', ['tenant' => $tenant, 'course_id' => $course->id]));

        $this->assertDatabaseHas('modules', [
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'Week one',
            'slug' => 'week-one',
            'is_published' => true,
        ]);
    }

    public function test_staff_can_create_lesson_under_module(): void
    {
        ['tenant' => $tenant, 'user' => $user] = $this->staffWithTenant('cs');
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'P',
            'slug' => 'p',
            'sort_order' => 0,
            'is_published' => false,
        ]);
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'C',
            'slug' => 'c',
            'sort_order' => 0,
            'is_published' => false,
        ]);
        $module = Module::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'M',
            'slug' => 'm',
            'sort_order' => 0,
            'is_published' => false,
        ]);

        $this->actingAs($user);

        $this->get("/{$tenant->slug}/coach/modules")->assertOk()->assertSee('Pick a course', false);
        $this->get("/{$tenant->slug}/coach/lessons")->assertOk()->assertSee('inside a module', false);

        $response = $this->post("/{$tenant->slug}/coach/lessons", [
            'module_id' => $module->id,
            'title' => 'Welcome',
            'body' => 'Hello learner.',
            'lesson_type' => 'text',
            'material_source' => 'none',
            'sort_order' => 0,
            'is_published' => '1',
        ]);

        $lesson = Lesson::query()->firstWhere('title', 'Welcome');
        $this->assertNotNull($lesson);
        $response->assertRedirect(route('coach.lessons.edit', [$tenant, $lesson]));

        $this->assertDatabaseHas('lessons', [
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'module_id' => $module->id,
            'title' => 'Welcome',
            'slug' => 'welcome',
            'lesson_type' => 'text',
            'is_published' => true,
        ]);
    }

    public function test_staff_can_create_pdf_lesson_with_upload(): void
    {
        ['tenant' => $tenant, 'user' => $user] = $this->staffWithTenant('cs');
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'P',
            'slug' => 'p',
            'sort_order' => 0,
            'is_published' => false,
        ]);
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'C',
            'slug' => 'c',
            'sort_order' => 0,
            'is_published' => false,
        ]);
        $module = Module::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'M',
            'slug' => 'm',
            'sort_order' => 0,
            'is_published' => false,
        ]);

        Storage::fake('public');
        $this->actingAs($user);

        $file = UploadedFile::fake()->create('handout.pdf', 120);

        $response = $this->post("/{$tenant->slug}/coach/lessons", [
            'module_id' => $module->id,
            'title' => 'Reading',
            'lesson_type' => 'pdf',
            'material_source' => 'upload',
            'material_file' => $file,
            'sort_order' => 0,
            'is_published' => '1',
        ]);

        $lesson = Lesson::query()->firstWhere('title', 'Reading');
        $this->assertNotNull($lesson);
        $response->assertRedirect(route('coach.lessons.edit', [$tenant, $lesson]));
        $this->assertNotNull($lesson->media_disk_path);
        $this->assertNull($lesson->media_url);
        Storage::disk('public')->assertExists($lesson->media_disk_path);
    }

    public function test_staff_audio_file_tagged_as_video_is_saved_as_audio(): void
    {
        ['tenant' => $tenant, 'user' => $user] = $this->staffWithTenant('cs-audio');
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'P',
            'slug' => 'p',
            'sort_order' => 0,
            'is_published' => false,
        ]);
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'C',
            'slug' => 'c',
            'sort_order' => 0,
            'is_published' => false,
        ]);
        $module = Module::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'M',
            'slug' => 'm',
            'sort_order' => 0,
            'is_published' => false,
        ]);

        Storage::fake('public');
        $this->actingAs($user);

        $file = UploadedFile::fake()->create('day-0.mp3', 80, 'audio/mpeg');

        $this->post("/{$tenant->slug}/coach/lessons", [
            'module_id' => $module->id,
            'title' => 'Day 0 | Entering the Journey (Part 1)',
            'lesson_type' => 'video',
            'material_source' => 'upload',
            'material_file' => $file,
            'sort_order' => 0,
            'is_published' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('lessons', [
            'title' => 'Day 0 | Entering the Journey (Part 1)',
            'lesson_type' => 'audio',
        ]);
    }

    public function test_learner_cannot_post_course(): void
    {
        $tenant = Tenant::query()->create(['name' => 'T', 'slug' => 't']);
        $user = User::factory()->create();
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'learner',
        ]);
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'P',
            'slug' => 'p',
            'sort_order' => 0,
            'is_published' => false,
        ]);

        $this->actingAs($user);

        $this->post("/{$tenant->slug}/coach/courses", [
            'program_id' => $program->id,
            'title' => 'Nope',
        ])->assertForbidden();
    }

    public function test_staff_cannot_attach_foreign_tenant_program_to_course(): void
    {
        $tenantA = Tenant::query()->create(['name' => 'A', 'slug' => 'a']);
        $tenantB = Tenant::query()->create(['name' => 'B', 'slug' => 'b']);
        $user = User::factory()->create();
        TenantMembership::query()->create([
            'tenant_id' => $tenantA->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);
        $programB = Program::query()->create([
            'tenant_id' => $tenantB->id,
            'title' => 'Other',
            'slug' => 'other',
            'sort_order' => 0,
            'is_published' => false,
        ]);

        $this->actingAs($user);

        $this->post('/a/coach/courses', [
            'program_id' => $programB->id,
            'title' => 'Bad',
        ])->assertSessionHasErrors('program_id');
    }

    public function test_staff_deleting_program_removes_nested_courses_and_enrollments(): void
    {
        ['tenant' => $tenant, 'user' => $user] = $this->staffWithTenant('del-prog');
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'To Delete',
            'slug' => 'to-delete',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'Nested Course',
            'slug' => 'nested-course',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $learner = User::factory()->create();
        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $learner->id,
            'program_id' => $program->id,
            'course_id' => $course->id,
            'source' => 'free',
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $this->delete(route('coach.programs.destroy', [$tenant, $program]))
            ->assertRedirect(route('coach.programs.index', $tenant));

        $this->assertDatabaseMissing('programs', ['id' => $program->id]);
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
        $this->assertDatabaseMissing('enrollments', [
            'user_id' => $learner->id,
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_staff_deleting_course_removes_enrollments(): void
    {
        ['tenant' => $tenant, 'user' => $user] = $this->staffWithTenant('del-course');
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => null,
            'title' => 'Solo Course',
            'slug' => 'solo-course',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $learner = User::factory()->create();
        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $learner->id,
            'program_id' => null,
            'course_id' => $course->id,
            'source' => 'free',
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $this->delete(route('coach.courses.destroy', [$tenant, $course]))
            ->assertRedirect(route('coach.courses.standalone.index', $tenant));

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
        $this->assertDatabaseMissing('enrollments', [
            'user_id' => $learner->id,
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_staff_deleting_module_removes_its_lessons(): void
    {
        ['tenant' => $tenant, 'user' => $user] = $this->staffWithTenant('del-module');
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => null,
            'title' => 'Course With Modules',
            'slug' => 'course-with-modules',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $module = Module::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'Module To Delete',
            'slug' => 'module-to-delete',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $keptModule = Module::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'Module To Keep',
            'slug' => 'module-to-keep',
            'sort_order' => 1,
            'is_published' => true,
        ]);
        $lessonInDeletedModule = Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'module_id' => $module->id,
            'title' => 'Lesson In Deleted Module',
            'slug' => 'lesson-deleted-module',
            'lesson_type' => 'text',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $secondLessonInDeletedModule = Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'module_id' => $module->id,
            'title' => 'Second Lesson In Deleted Module',
            'slug' => 'second-lesson-deleted-module',
            'lesson_type' => 'text',
            'sort_order' => 1,
            'is_published' => true,
        ]);
        $keptLesson = Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'module_id' => $keptModule->id,
            'title' => 'Lesson In Kept Module',
            'slug' => 'lesson-kept-module',
            'lesson_type' => 'text',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $rootLesson = Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'module_id' => null,
            'title' => 'Root Lesson',
            'slug' => 'root-lesson',
            'lesson_type' => 'text',
            'sort_order' => 0,
            'is_published' => true,
        ]);

        $this->actingAs($user);

        $this->delete(route('coach.modules.destroy', [$tenant, $module]))
            ->assertRedirect(route('coach.modules.index', ['tenant' => $tenant, 'course_id' => $course->id]));

        $this->assertDatabaseMissing('modules', ['id' => $module->id]);
        $this->assertDatabaseMissing('lessons', ['id' => $lessonInDeletedModule->id]);
        $this->assertDatabaseMissing('lessons', ['id' => $secondLessonInDeletedModule->id]);
        $this->assertDatabaseHas('modules', ['id' => $keptModule->id]);
        $this->assertDatabaseHas('lessons', ['id' => $keptLesson->id, 'module_id' => $keptModule->id]);
        $this->assertDatabaseHas('lessons', ['id' => $rootLesson->id, 'module_id' => null]);
        $this->assertDatabaseHas('courses', ['id' => $course->id]);
    }

    public function test_staff_can_upload_program_and_course_images(): void
    {
        Storage::fake('public');
        ['tenant' => $tenant, 'user' => $user] = $this->staffWithTenant('img');
        $this->actingAs($user);

        $programImage = UploadedFile::fake()->image('program.jpg', 800, 400);
        $this->post("/{$tenant->slug}/coach/programs", [
            'title' => 'Visual program',
            'is_published' => '1',
            'image' => $programImage,
        ])->assertRedirect(route('coach.programs.index', $tenant));

        $program = Program::query()->where('slug', 'visual-program')->firstOrFail();
        $this->assertNotNull($program->image_disk_path);
        Storage::disk('public')->assertExists($program->image_disk_path);

        $courseImage = UploadedFile::fake()->image('course.jpg', 600, 400);
        $this->post("/{$tenant->slug}/coach/courses", [
            'program_id' => $program->id,
            'title' => 'Visual course',
            'is_published' => '1',
            'image' => $courseImage,
        ])->assertRedirect(route('coach.courses.index', ['tenant' => $tenant, 'program_id' => $program->id]));

        $course = Course::query()->where('slug', 'visual-course')->firstOrFail();
        $this->assertNotNull($course->image_disk_path);
        Storage::disk('public')->assertExists($course->image_disk_path);
    }

    /**
     * @return array{tenant: Tenant, user: User}
     */
    private function staffWithTenant(string $slug): array
    {
        $tenant = Tenant::query()->create(['name' => 'Coach Space', 'slug' => $slug]);
        $user = User::factory()->create();
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);

        return ['tenant' => $tenant, 'user' => $user];
    }
}

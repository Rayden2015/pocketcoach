<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Program;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyLearningWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_my_learning_requires_authentication(): void
    {
        $this->get('/my-learning')->assertRedirect(route('login'));
    }

    public function test_my_learning_lists_enrolled_courses_with_progress(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Space', 'slug' => 'sp']);
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'Program',
            'slug' => 'prog',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'My Course',
            'slug' => 'c',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $module = Module::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'Mod',
            'slug' => 'm',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'module_id' => $module->id,
            'title' => 'L1',
            'slug' => 'l1',
            'lesson_type' => 'text',
            'sort_order' => 0,
            'is_published' => true,
        ]);

        $user = User::factory()->create();
        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'program_id' => $program->id,
            'course_id' => null,
            'source' => 'free',
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $this->get('/my-learning')
            ->assertOk()
            ->assertSee('My Course', false)
            ->assertSee('Space', false)
            ->assertSee('Start course', false);
    }

    public function test_my_learning_empty_when_not_enrolled(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/my-learning')
            ->assertOk()
            ->assertSee('do not have any enrollments', false);
    }

    public function test_my_learning_shows_explore_spaces_for_catalog_tenant_user_not_joined(): void
    {
        $other = Tenant::query()->create(['name' => 'Other Studio', 'slug' => 'other-studio']);
        Program::query()->create([
            'tenant_id' => $other->id,
            'title' => 'Live',
            'slug' => 'live',
            'sort_order' => 0,
            'is_published' => true,
        ]);

        $this->actingAs(User::factory()->create());

        $this->get('/my-learning')
            ->assertOk()
            ->assertSee('Explore spaces', false)
            ->assertSee('Other Studio', false)
            ->assertSee('Browse catalog', false);
    }

    public function test_my_learning_hides_courses_after_program_is_deleted(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Adeola Coaching', 'slug' => 'adeola']);
        $keptProgram = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'Leadership Master Program',
            'slug' => 'lmp',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $keptCourse = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $keptProgram->id,
            'title' => 'Leadership Core',
            'slug' => 'leadership-core',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $deletedProgram = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'Influence Track',
            'slug' => 'influence-track',
            'sort_order' => 1,
            'is_published' => true,
        ]);
        $deletedCourse = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $deletedProgram->id,
            'title' => 'Week 31 | Influence without Authority',
            'slug' => 'week-31-influence',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $module = Module::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $deletedCourse->id,
            'title' => 'Week 31',
            'slug' => 'week-31',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $lesson = Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $deletedCourse->id,
            'module_id' => $module->id,
            'title' => 'Day 1 – Why Influence matters more than Hierarchy',
            'slug' => 'day-1',
            'lesson_type' => 'video',
            'sort_order' => 0,
            'is_published' => true,
        ]);

        $user = User::factory()->create();
        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'program_id' => $keptProgram->id,
            'course_id' => $keptCourse->id,
            'source' => 'free',
            'status' => 'active',
        ]);
        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'program_id' => $deletedProgram->id,
            'course_id' => $deletedCourse->id,
            'source' => 'free',
            'status' => 'active',
        ]);

        $deletedProgram->delete();

        $this->assertDatabaseMissing('programs', ['id' => $deletedProgram->id]);
        $this->assertDatabaseMissing('courses', ['id' => $deletedCourse->id]);
        $this->assertDatabaseMissing('lessons', ['id' => $lesson->id]);
        $this->assertDatabaseMissing('enrollments', [
            'user_id' => $user->id,
            'course_id' => $deletedCourse->id,
        ]);

        $this->actingAs($user);

        $this->get('/my-learning')
            ->assertOk()
            ->assertSee('Leadership Core', false)
            ->assertDontSee('Week 31 | Influence without Authority', false)
            ->assertDontSee('Day 1 – Why Influence matters more than Hierarchy', false);

        $this->get(route('learn.lesson', [$tenant, $lesson]))->assertNotFound();
        $this->get(route('learn.course', [$tenant, $deletedCourse]))->assertNotFound();
    }

    public function test_my_learning_hides_course_after_course_is_deleted(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Space', 'slug' => 'sp2']);
        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => null,
            'title' => 'Standalone to remove',
            'slug' => 'standalone-remove',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $lesson = Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'module_id' => null,
            'title' => 'Ghost lesson',
            'slug' => 'ghost',
            'lesson_type' => 'text',
            'sort_order' => 0,
            'is_published' => true,
        ]);

        $user = User::factory()->create();
        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'program_id' => null,
            'course_id' => $course->id,
            'source' => 'free',
            'status' => 'active',
        ]);

        $courseId = $course->id;
        $lessonId = $lesson->id;
        $course->delete();

        $this->assertDatabaseMissing('courses', ['id' => $courseId]);
        $this->assertDatabaseMissing('lessons', ['id' => $lessonId]);
        $this->assertDatabaseMissing('enrollments', [
            'user_id' => $user->id,
            'course_id' => $courseId,
        ]);

        $this->actingAs($user);

        $this->get('/my-learning')
            ->assertOk()
            ->assertDontSee('Standalone to remove', false)
            ->assertSee('do not have any enrollments', false);
    }

}

<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Program;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\Traits\CanConfigureMigrationCommands;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Orphan program_id rows require disabling SQLite FK checks. That PRAGMA is a
 * no-op inside a transaction, so this suite migrates without RefreshDatabase's
 * transactional wrapper. Rollback is skipped because some down() migrations are
 * unsafe on SQLite; later RefreshDatabase tests remigrate via migrate:fresh.
 */
class OrphanedCourseAccessTest extends TestCase
{
    use CanConfigureMigrationCommands;
    use DatabaseMigrations;

    public function runDatabaseMigrations(): void
    {
        $this->artisan('migrate:fresh', $this->migrateFreshUsing());
        $this->app[Kernel::class]->setArtisan(null);

        $this->beforeApplicationDestroyed(function (): void {
            RefreshDatabaseState::$migrated = false;
        });
    }

    public function test_my_learning_hides_orphaned_program_course_even_with_active_enrollment(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Orphan Space', 'slug' => 'orphan-space']);

        $aliveProgram = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'Alive Program',
            'slug' => 'alive-program',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $aliveCourse = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $aliveProgram->id,
            'title' => 'Alive Program Course',
            'slug' => 'alive-program-course',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $aliveCourse->id,
            'module_id' => null,
            'title' => 'Alive lesson',
            'slug' => 'alive-lesson',
            'lesson_type' => 'text',
            'sort_order' => 0,
            'is_published' => true,
        ]);

        $standalone = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => null,
            'title' => 'Standalone Keep',
            'slug' => 'standalone-keep',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $standalone->id,
            'module_id' => null,
            'title' => 'Standalone lesson',
            'slug' => 'standalone-lesson',
            'lesson_type' => 'text',
            'sort_order' => 0,
            'is_published' => true,
        ]);

        // Simulate MyISAM leftover: course.program_id points at a deleted/non-existent
        // program while the course row and enrollment remain.
        $orphanCourse = Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $aliveProgram->id,
            'title' => 'Orphan Influence Course',
            'slug' => 'orphan-influence',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        $orphanLesson = Lesson::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $orphanCourse->id,
            'module_id' => null,
            'title' => 'Orphan lesson content',
            'slug' => 'orphan-lesson',
            'lesson_type' => 'text',
            'sort_order' => 0,
            'is_published' => true,
        ]);

        $user = User::factory()->create();
        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'program_id' => $aliveProgram->id,
            'course_id' => $aliveCourse->id,
            'source' => 'free',
            'status' => 'active',
        ]);
        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'program_id' => null,
            'course_id' => $standalone->id,
            'source' => 'free',
            'status' => 'active',
        ]);
        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'program_id' => $aliveProgram->id,
            'course_id' => $orphanCourse->id,
            'source' => 'free',
            'status' => 'active',
        ]);

        $missingProgramId = 999_999;
        Schema::disableForeignKeyConstraints();
        DB::table('courses')
            ->where('id', $orphanCourse->id)
            ->update(['program_id' => $missingProgramId]);
        DB::table('enrollments')
            ->where('course_id', $orphanCourse->id)
            ->update(['program_id' => $missingProgramId]);
        Schema::enableForeignKeyConstraints();

        $orphanCourse->refresh();
        $this->assertSame($missingProgramId, (int) $orphanCourse->program_id);
        $this->assertDatabaseMissing('programs', ['id' => $missingProgramId]);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $user->id,
            'course_id' => $orphanCourse->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $this->get('/my-learning')
            ->assertOk()
            ->assertSee('Alive Program Course', false)
            ->assertSee('Standalone Keep', false)
            ->assertDontSee('Orphan Influence Course', false)
            ->assertDontSee('Orphan lesson content', false);

        $this->get(route('learn.course', [$tenant, $orphanCourse]))->assertNotFound();
        $this->get(route('learn.lesson', [$tenant, $orphanLesson]))->assertNotFound();

        $this->get(route('learn.course', [$tenant, $aliveCourse]))->assertOk();
        $this->get(route('learn.course', [$tenant, $standalone]))->assertOk();
    }
}

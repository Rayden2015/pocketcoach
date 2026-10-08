<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseSearchWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_browse_featured_on_search(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Featured Space', 'slug' => 'feat-g', 'status' => Tenant::STATUS_ACTIVE]);
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'P',
            'slug' => 'p',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'Guest visible course',
            'slug' => 'guest-vis',
            'sort_order' => 0,
            'is_published' => true,
            'is_featured' => true,
            'catalog_view_count' => 100,
        ]);

        $this->get('/search')
            ->assertOk()
            ->assertSee('Featured across PocketCoach', false)
            ->assertSee('Guest visible course', false);
    }

    public function test_search_finds_course_in_user_space(): void
    {
        $tenant = Tenant::query()->create(['name' => 'S', 'slug' => 's', 'status' => Tenant::STATUS_ACTIVE]);
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'P',
            'slug' => 'p',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'Advanced Baking Workshop',
            'slug' => 'bake',
            'summary' => 'Cookies and more',
            'sort_order' => 0,
            'is_published' => true,
        ]);

        $user = User::factory()->create();
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'learner',
        ]);

        $this->actingAs($user);

        $this->get('/search?q=baking')
            ->assertOk()
            ->assertSee('Advanced Baking Workshop', false)
            ->assertSee('S', false);
    }

    public function test_search_discovers_public_course_without_membership(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Public Studio', 'slug' => 'public-studio', 'status' => Tenant::STATUS_ACTIVE]);
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'Open Program',
            'slug' => 'open',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'Discoverable Leadership Lab',
            'slug' => 'lead-lab',
            'summary' => 'For new managers',
            'sort_order' => 0,
            'is_published' => true,
        ]);

        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/search?q=Leadership')
            ->assertOk()
            ->assertSee('Discoverable Leadership Lab', false)
            ->assertSee('Public Studio', false)
            ->assertSee('View course', false);
    }

    public function test_search_hides_unpublished_courses(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Hidden', 'slug' => 'hidden', 'status' => Tenant::STATUS_ACTIVE]);
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'Live shell',
            'slug' => 'live',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'Secret Draft Course Title',
            'slug' => 'draft',
            'sort_order' => 0,
            'is_published' => false,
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

        $this->get('/search?q=Secret')
            ->assertOk()
            ->assertDontSee('Secret Draft Course Title', false);
    }

    public function test_search_shows_featured_when_query_empty(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Featured Space', 'slug' => 'feat', 'status' => Tenant::STATUS_ACTIVE]);
        $program = Program::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'P',
            'slug' => 'p',
            'sort_order' => 0,
            'is_published' => true,
        ]);
        Course::query()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'title' => 'Featured Spotlight Course',
            'slug' => 'spot',
            'sort_order' => 0,
            'is_published' => true,
            'is_featured' => true,
            'catalog_view_count' => 999,
        ]);

        $this->actingAs(User::factory()->create());

        $this->get('/search')
            ->assertOk()
            ->assertSee('Featured across PocketCoach', false)
            ->assertSee('Featured Spotlight Course', false);
    }
}

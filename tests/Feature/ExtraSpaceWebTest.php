<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtraSpaceWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_logged_in_coach_can_create_space_without_slug(): void
    {
        $user = User::factory()->create();
        Tenant::query()->create(['name' => 'First', 'slug' => 'first', 'status' => Tenant::STATUS_ACTIVE]);
        TenantMembership::query()->create([
            'tenant_id' => Tenant::query()->first()->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);

        $this->actingAs($user)
            ->post(route('spaces.store'), [
                'space_name' => 'Second Studio',
            ])
            ->assertRedirect();

        $second = Tenant::query()->where('name', 'Second Studio')->first();
        $this->assertNotNull($second);
        $this->assertSame('second-studio', $second->slug);
        $this->assertDatabaseHas('tenant_memberships', [
            'tenant_id' => $second->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);
    }
}

<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_update_accepts_avatar_upload_via_multipart_post(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $file = UploadedFile::fake()->image('avatar.jpg');

        $this->post('/api/v1/profile', [
            'name' => 'Jordan',
            'avatar_photo' => $file,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Jordan')
            ->assertJsonStructure(['data' => ['resolved_avatar_url']]);

        $user->refresh();
        $this->assertNotNull($user->avatar_disk_path);
        Storage::disk('public')->assertExists($user->avatar_disk_path);
    }
}

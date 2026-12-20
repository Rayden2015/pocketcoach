<?php

namespace Tests\Unit;

use App\Models\LessonResource;
use App\Models\Tenant;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LessonResourceResolvedUrlTest extends TestCase
{
    public function test_link_resource_normalizes_scheme(): void
    {
        $resource = new LessonResource([
            'kind' => LessonResource::KIND_LINK,
            'external_url' => 'example.com/sheet',
        ]);

        $this->assertSame('https://example.com/sheet', $resource->resolvedUrl());
    }

    public function test_file_resource_uses_signed_learn_route_when_tenant_known(): void
    {
        $tenant = new Tenant(['slug' => 'adeola']);
        $tenant->id = 7;

        $resource = new LessonResource([
            'kind' => LessonResource::KIND_FILE,
            'disk_path' => 'lessons/7/3/resources/clip.mp3',
            'lesson_id' => 3,
        ]);
        $resource->id = 42;

        $url = $resource->resolvedUrl($tenant);

        $this->assertNotNull($url);
        $this->assertStringContainsString('/adeola/learn/lessons/3/resources/42/file', $url);
        $this->assertStringContainsString('signature=', $url);
        $this->assertStringNotContainsString('/storage/', $url);
    }

    public function test_file_resource_falls_back_to_public_disk_without_tenant(): void
    {
        Storage::fake('public');

        $resource = new LessonResource([
            'kind' => LessonResource::KIND_FILE,
            'disk_path' => 'lessons/1/2/resources/clip.mp3',
        ]);

        $this->assertSame(
            Storage::disk('public')->url('lessons/1/2/resources/clip.mp3'),
            $resource->resolvedUrl(),
        );
    }
}

<?php

namespace Tests\Unit;

use App\Models\Tenant;
use App\Services\TenantSlugGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantSlugGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_from_space_name_when_slug_omitted(): void
    {
        $generator = new TenantSlugGenerator;

        $slug = $generator->generate(null, 'Adeola Coaching');

        $this->assertSame('adeola-coaching', $slug);
    }

    public function test_generates_short_random_slug_when_name_has_no_latin_slug(): void
    {
        $generator = new TenantSlugGenerator;

        $slug = $generator->generate(null, '🔥');

        $this->assertMatchesRegularExpression('/^s-[a-z0-9]{7}$/', $slug);
    }

    public function test_ensures_uniqueness_against_existing_tenants(): void
    {
        Tenant::query()->create(['name' => 'A', 'slug' => 'adeola-coaching', 'status' => Tenant::STATUS_ACTIVE]);

        $generator = new TenantSlugGenerator;
        $slug = $generator->generate(null, 'Adeola Coaching');

        $this->assertSame('adeola-coaching-2', $slug);
    }
}

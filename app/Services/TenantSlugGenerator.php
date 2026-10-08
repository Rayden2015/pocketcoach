<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class TenantSlugGenerator
{
    /**
     * @return array<int, mixed>
     */
    public function optionalInputRules(?int $ignoreTenantId = null): array
    {
        $reserved = array_map('strtolower', config('tenancy.reserved_slugs', []));

        return [
            'nullable',
            'string',
            'max:63',
            'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
            Rule::notIn($reserved),
            Rule::unique('tenants', 'slug')->ignore($ignoreTenantId),
        ];
    }

    public function generate(?string $requestedSlug, string $fromName, ?int $ignoreTenantId = null): string
    {
        $reserved = array_map('strtolower', config('tenancy.reserved_slugs', []));

        $normalized = $this->normalize($requestedSlug);
        if ($normalized === null) {
            $fromSlug = Str::slug($fromName);
            $normalized = $fromSlug !== '' ? Str::limit($fromSlug, 63, '') : null;
        }
        if ($normalized === null || in_array($normalized, $reserved, true)) {
            $normalized = $this->randomSlug();
        }

        return $this->ensureUnique($normalized, $ignoreTenantId);
    }

    private function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = Str::lower(trim($value));
        if ($value === '') {
            return null;
        }
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value)) {
            return null;
        }

        return Str::limit($value, 63, '');
    }

    private function randomSlug(): string
    {
        return 's-'.Str::lower(Str::random(7));
    }

    private function ensureUnique(string $base, ?int $ignoreTenantId): string
    {
        $slug = $base;
        $n = 2;
        while ($this->taken($slug, $ignoreTenantId)) {
            $suffix = '-'.$n;
            $trimmed = Str::limit($base, max(1, 63 - strlen($suffix)), '');
            $slug = $trimmed.$suffix;
            $n++;
            if ($n > 500) {
                $base = $this->randomSlug();
                $slug = $base;
                $n = 2;
            }
        }

        return $slug;
    }

    private function taken(string $slug, ?int $ignoreTenantId): bool
    {
        return Tenant::query()
            ->when($ignoreTenantId !== null, fn ($q) => $q->where('id', '!=', $ignoreTenantId))
            ->where('slug', $slug)
            ->exists();
    }
}

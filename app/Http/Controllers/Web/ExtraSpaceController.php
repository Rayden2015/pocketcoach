<?php

namespace App\Http\Controllers\Web;

use App\Enums\TenantRole;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Services\TenantSlugGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExtraSpaceController extends Controller
{
    public function __construct(
        private TenantSlugGenerator $tenantSlugs,
    ) {}

    public function create(): View
    {
        return view('spaces.create-extra');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'space_name' => ['required', 'string', 'max:255'],
            'slug' => $this->tenantSlugs->optionalInputRules(),
            'welcome_headline' => ['nullable', 'string', 'max:500'],
            'primary_color' => ['nullable', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $slug = $this->tenantSlugs->generate($validated['slug'] ?? null, $validated['space_name']);

        $tenant = DB::transaction(function () use ($validated, $slug, $user): Tenant {
            $tenant = Tenant::query()->create([
                'name' => $validated['space_name'],
                'slug' => $slug,
                'status' => Tenant::STATUS_ACTIVE,
                'branding' => array_filter([
                    'primary' => $validated['primary_color'] ?? '#0d9488',
                    'accent' => '#f59e0b',
                    'welcome_headline' => $validated['welcome_headline'] ?? null,
                ]),
            ]);

            TenantMembership::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'role' => TenantRole::Owner->value,
            ]);

            return $tenant;
        });

        return redirect()
            ->route('coach.programs.index', $tenant)
            ->with('status', 'Space created. Share: '.$tenant->publicUrl());
    }
}

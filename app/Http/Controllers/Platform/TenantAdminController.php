<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\TenantSlugGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantAdminController extends Controller
{
    public function __construct(
        private TenantSlugGenerator $tenantSlugs,
    ) {}

    public function index(): View
    {
        $tenants = Tenant::query()->orderBy('name')->paginate(20);

        return view('platform.tenants.index', ['tenants' => $tenants]);
    }

    public function create(): View
    {
        return view('platform.tenants.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => $this->tenantSlugs->optionalInputRules(),
            'status' => ['required', Rule::in([Tenant::STATUS_ACTIVE, Tenant::STATUS_SUSPENDED])],
            'custom_domain' => ['nullable', 'string', 'max:255'],
        ]);

        $tenant = Tenant::query()->create([
            'name' => $validated['name'],
            'slug' => $this->tenantSlugs->generate($validated['slug'] ?? null, $validated['name']),
            'status' => $validated['status'],
            'custom_domain' => $validated['custom_domain'] ?? null,
            'branding' => ['primary' => '#0d9488'],
        ]);

        return redirect()
            ->route('platform.tenants.edit', ['adminTenant' => $tenant->id])
            ->with('status', 'Space created. A coach can claim it via Create a space using this slug, or assign an owner later.');
    }

    public function edit(Tenant $adminTenant): View
    {
        return view('platform.tenants.edit', ['record' => $adminTenant]);
    }

    public function update(Request $request, Tenant $adminTenant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => $this->tenantSlugs->optionalInputRules($adminTenant->id),
            'status' => ['required', Rule::in([Tenant::STATUS_ACTIVE, Tenant::STATUS_SUSPENDED])],
            'custom_domain' => ['nullable', 'string', 'max:255'],
            'branding_json' => ['nullable', 'string', 'max:65535'],
        ]);

        $branding = $adminTenant->branding ?? [];
        $rawBranding = isset($validated['branding_json']) ? trim((string) $validated['branding_json']) : '';
        if ($rawBranding !== '') {
            $decoded = json_decode($rawBranding, true);
            if (! is_array($decoded)) {
                return back()->withErrors(['branding_json' => 'Invalid JSON.'])->withInput();
            }
            $branding = $decoded;
        }

        $slugInput = trim((string) ($validated['slug'] ?? ''));
        $slug = $slugInput !== ''
            ? Str::lower($slugInput)
            : ($adminTenant->slug ?: $this->tenantSlugs->generate(null, $validated['name'], $adminTenant->id));

        $adminTenant->fill([
            'name' => $validated['name'],
            'slug' => $slug,
            'status' => $validated['status'],
            'custom_domain' => $validated['custom_domain'] ?: null,
            'branding' => $branding,
        ])->save();

        return redirect()->route('platform.tenants.edit', ['adminTenant' => $adminTenant->id])->with('status', 'Space updated.');
    }
}

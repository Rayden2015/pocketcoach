<?php

namespace App\View\Composers;

use App\Enums\TenantRole;
use App\Models\Tenant;
use Illuminate\Support\Collection;
use Illuminate\View\View;

final class AppLayoutComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();
        if ($user === null) {
            return;
        }

        $routeTenant = request()->route('tenant');
        $contextTenant = $routeTenant instanceof Tenant ? $routeTenant : null;

        $membershipTenantIds = $user->memberships()->pluck('tenant_id');
        $enrollmentTenantIds = $user->enrollments()->pluck('tenant_id');
        $learnerSpaceIds = $membershipTenantIds->merge($enrollmentTenantIds)->unique();

        /** @var Collection<int, Tenant> $learnerSpaces */
        $learnerSpaces = Tenant::query()
            ->whereIn('id', $learnerSpaceIds)
            ->where(function ($q): void {
                $q->where('status', Tenant::STATUS_ACTIVE)->orWhereNull('status');
            })
            ->orderBy('name')
            ->get();

        $coachSpaceIds = $user->memberships()
            ->whereIn('role', TenantRole::staffValues())
            ->pluck('tenant_id');

        /** @var Collection<int, Tenant> $coachSpaces */
        $coachSpaces = Tenant::query()
            ->whereIn('id', $coachSpaceIds)
            ->where(function ($q): void {
                $q->where('status', Tenant::STATUS_ACTIVE)->orWhereNull('status');
            })
            ->orderBy('name')
            ->get();

        $view->with([
            'headerContextTenant' => $contextTenant,
            'headerLearnerSpaces' => $learnerSpaces,
            'headerCoachSpaces' => $coachSpaces,
        ]);
    }
}

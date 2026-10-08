<?php

namespace App\Services\Auth;

use App\Models\User;

final class PostAuthRedirect
{
    /**
     * Default URL after global sign-in or sign-up (no tenant-prefixed session).
     * Always land on the cross-space hub so users choose a space — never auto-jump to one tenant.
     */
    public static function defaultUrl(User $user): string
    {
        if ($user->is_super_admin) {
            return route('my-coaching');
        }

        if ($user->coachesAnySpace()) {
            return route('my-coaching');
        }

        return route('my-learning');
    }
}

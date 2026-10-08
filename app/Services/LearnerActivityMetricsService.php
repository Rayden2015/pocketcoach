<?php

namespace App\Services;

use App\Models\LessonProgress;
use Carbon\CarbonInterface;

final class LearnerActivityMetricsService
{
    /**
     * Estimated minutes of learning activity in a tenant for the given window.
     * Uses watch/listen position when recorded; otherwise ~3 minutes per completion in the window.
     */
    public function minutesLearned(int $userId, int $tenantId, int $days): int
    {
        $days = max(1, min($days, 365));
        $since = now()->subDays($days);

        $rows = LessonProgress::query()
            ->where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($since): void {
                $q->where('updated_at', '>=', $since)
                    ->orWhere(function ($q2) use ($since): void {
                        $q2->whereNotNull('completed_at')->where('completed_at', '>=', $since);
                    });
            })
            ->get(['position_seconds', 'completed_at']);

        $seconds = 0;
        foreach ($rows as $row) {
            $pos = (int) $row->position_seconds;
            if ($pos > 0) {
                $seconds += min($pos, 7200);

                continue;
            }
            if ($row->completed_at instanceof CarbonInterface && $row->completed_at >= $since) {
                $seconds += 180;
            }
        }

        return (int) max(0, round($seconds / 60));
    }
}

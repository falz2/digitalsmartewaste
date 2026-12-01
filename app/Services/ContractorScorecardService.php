<?php

namespace App\Services;

use App\Models\Collection;
use App\Models\User;

class ContractorScorecardService
{
    public function scores()
    {
        return User::where('role', 'collector')->get()->map(function (User $collector): array {
            $collections = $collector->collections()->get();
            $completed = $collections->where('status', 'completed');
            $scheduled = $completed->filter(fn (Collection $collection) => $collection->scheduled_at !== null);
            $onTimeCount = $scheduled->filter(
                fn (Collection $collection) => $collection->collected_at && $collection->collected_at <= $collection->scheduled_at,
            )->count();
            $completionRate = $collections->isNotEmpty() ? $completed->count() / $collections->count() * 100 : 0;
            $onTimeRate = $collections->isEmpty()
                ? 0
                : ($scheduled->isNotEmpty() ? $onTimeCount / $scheduled->count() * 100 : 100);
            $verified = $completed->whereNotNull('proof_verified_at')->count();
            $proofRate = $completed->isNotEmpty() ? $verified / $completed->count() * 100 : 0;

            return [
                'collector_id' => $collector->id,
                'name' => $collector->name,
                'assigned' => $collections->count(),
                'completed' => $completed->count(),
                'verified' => $verified,
                'score' => (int) round($completionRate * 0.5 + $onTimeRate * 0.3 + $proofRate * 0.2),
            ];
        });
    }
}

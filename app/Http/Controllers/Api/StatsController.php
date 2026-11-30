<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Interview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    /**
     * Summary numbers for the authenticated user's job search.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $counts = $user->applications()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = [];
        foreach (ApplicationStatus::cases() as $status) {
            $byStatus[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        $total = array_sum($byStatus);

        // An application got a response once it moved past "applied",
        // except when the user withdrew it themselves.
        $responded = $total - $byStatus['applied'] - $byStatus['withdrawn'];
        $answerable = $total - $byStatus['withdrawn'];

        $withInterviews = $user->applications()->has('interviews')->count();

        return response()->json([
            'data' => [
                'total_applications' => $total,
                'active_applications' => array_sum(array_map(
                    fn (ApplicationStatus $status) => $byStatus[$status->value],
                    ApplicationStatus::active(),
                )),
                'by_status' => $byStatus,
                'response_rate' => $answerable > 0 ? round($responded / $answerable, 4) : null,
                'interview_rate' => $total > 0 ? round($withInterviews / $total, 4) : null,
                'upcoming_interviews' => Interview::query()
                    ->whereHas('application', fn ($query) => $query->where('user_id', $user->id))
                    ->where('completed', false)
                    ->where('scheduled_at', '>=', now())
                    ->count(),
            ],
        ]);
    }
}

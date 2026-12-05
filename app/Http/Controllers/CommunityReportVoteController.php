<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommunityReportVoteRequest;
use App\Models\CommunityReport;
use App\Services\CommunityReportVoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommunityReportVoteController extends Controller
{
    public function __construct(
        protected CommunityReportVoteService $voteService
    ) {}

    /**
     * Cast or toggle a vote on a community report.
     */
    public function store(StoreCommunityReportVoteRequest $request, int $id): JsonResponse
    {
        $report = CommunityReport::with('address')->findOrFail($id);

        Gate::authorize('vote', $report);

        $result = $this->voteService->castVote(
            $report,
            $request->user(),
            (string) $request->validated('type'),
            $request->ip(),
            $request->userAgent()
        );

        return response()->json([
            'message' => $result['message'],
            'action' => $result['action'],
            'report' => [
                'id' => $result['report']->id,
                'upvotes_count' => $result['report']->upvotes_count,
                'downvotes_count' => $result['report']->downvotes_count,
                'score' => $result['report']->score,
                'votes_count' => $result['report']->votes_count,
                'local_upvotes_count' => $result['report']->local_upvotes_count,
                'local_downvotes_count' => $result['report']->local_downvotes_count,
                'local_score' => $result['report']->local_score,
                'is_promoted' => $result['report']->is_promoted,
                'promoted_at' => $result['report']->promoted_at,
                'quorum_percentage' => $result['report']->quorum_percentage,
                'user_vote' => $result['user_vote'],
            ],
        ]);
    }

    /**
     * Explicitly remove the authenticated user's vote.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $report = CommunityReport::with('address')->findOrFail($id);

        Gate::authorize('unvote', $report);

        $result = $this->voteService->removeVote(
            $report,
            $request->user(),
            $request->ip(),
            $request->userAgent()
        );

        return response()->json([
            'message' => $result['message'],
            'action' => $result['action'],
            'report' => [
                'id' => $result['report']->id,
                'upvotes_count' => $result['report']->upvotes_count,
                'downvotes_count' => $result['report']->downvotes_count,
                'score' => $result['report']->score,
                'votes_count' => $result['report']->votes_count,
                'local_upvotes_count' => $result['report']->local_upvotes_count,
                'local_downvotes_count' => $result['report']->local_downvotes_count,
                'local_score' => $result['report']->local_score,
                'is_promoted' => $result['report']->is_promoted,
                'promoted_at' => $result['report']->promoted_at,
                'quorum_percentage' => $result['report']->quorum_percentage,
                'user_vote' => null,
            ],
        ]);
    }
}

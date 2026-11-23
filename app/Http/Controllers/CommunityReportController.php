<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommunityReportRequest;
use App\Http\Requests\UpdateCommunityReportRequest;
use App\Models\Address;
use App\Models\CommunityReport;
use App\Services\CommunityReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommunityReportController extends Controller
{
    public function __construct(
        protected CommunityReportService $reportService
    ) {}

    /**
     * Public paginated listing of community reports with filters.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = CommunityReport::query()->with([
            'address',
            'user:id,name',
        ]);

        if ($user) {
            $query->with(['votes' => function ($q) use ($user) {
                $q->where('user_id', $user->id);
            }]);
        }

        if ($request->filled('neighborhood')) {
            $query->byNeighborhood((string) $request->input('neighborhood'));
        }

        if ($request->filled('category')) {
            $query->byCategory((string) $request->input('category'));
        }

        if ($request->filled('status')) {
            $query->byStatus((string) $request->input('status'));
        } else {
            // Default to open reports if status filter is omitted
            $query->byStatus('aberto');
        }

        if ($request->filled('search')) {
            $query->search((string) $request->input('search'));
        }

        // Sorting: most_supported (score DESC) or default latest
        if ($request->input('sort') === 'most_supported') {
            $query->orderByDesc('score')->latest('created_at');
        } else {
            $query->latest('created_at');
        }

        $reports = $query->paginate(
            perPage: (int) $request->input('per_page', 15)
        );

        $reports->getCollection()->transform(function (CommunityReport $report) use ($user) {
            $userVote = null;
            if ($user && $report->relationLoaded('votes')) {
                $userVote = $report->votes->first()?->vote_type;
                $report->unsetRelation('votes');
            }
            $report->user_vote = $userVote;
            return $report;
        });

        return response()->json($reports);
    }

    /**
     * Public list of distinct neighborhoods with community reports.
     */
    public function neighborhoods(): JsonResponse
    {
        $neighborhoods = Address::query()
            ->where('addressable_type', CommunityReport::class)
            ->whereNotNull('bairro')
            ->where('bairro', '!=', '')
            ->distinct()
            ->orderBy('bairro')
            ->pluck('bairro');

        return response()->json(['data' => $neighborhoods]);
    }

    /**
     * Public details of a single report.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $query = CommunityReport::with(['address', 'user:id,name']);

        if ($user) {
            $query->with(['votes' => function ($q) use ($user) {
                $q->where('user_id', $user->id);
            }]);
        }

        $report = $query->findOrFail($id);

        $userVote = null;
        if ($user && $report->relationLoaded('votes')) {
            $userVote = $report->votes->first()?->vote_type;
            $report->unsetRelation('votes');
        }
        $report->user_vote = $userVote;

        return response()->json(['data' => $report]);
    }

    /**
     * Store a new community report (authenticated).
     */
    public function store(StoreCommunityReportRequest $request): JsonResponse
    {
        $report = $this->reportService->createReport(
            user: $request->user(),
            data: $request->validated()
        );

        return response()->json(['data' => $report], 201);
    }

    /**
     * List user's own community reports (authenticated).
     */
    public function myReports(Request $request): JsonResponse
    {
        $user = $request->user();

        $reports = CommunityReport::query()
            ->where('user_id', $user->id)
            ->with([
                'address',
                'votes' => function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                },
            ])
            ->latest('created_at')
            ->paginate((int) $request->input('per_page', 15));

        $reports->getCollection()->transform(function (CommunityReport $report) {
            $userVote = $report->relationLoaded('votes') ? $report->votes->first()?->vote_type : null;
            $report->unsetRelation('votes');
            $report->user_vote = $userVote;
            return $report;
        });

        return response()->json($reports);
    }

    /**
     * Update an open community report (author only).
     */
    public function update(UpdateCommunityReportRequest $request, int $id): JsonResponse
    {
        $report = CommunityReport::findOrFail($id);
        Gate::authorize('update', $report);

        $updated = $this->reportService->updateReport($report, $request->validated());

        return response()->json(['data' => $updated]);
    }

    /**
     * Mark an open report as resolved (author only).
     */
    public function resolve(int $id): JsonResponse
    {
        $report = CommunityReport::findOrFail($id);
        Gate::authorize('resolve', $report);

        $resolved = $this->reportService->resolveReport($report);

        return response()->json(['data' => $resolved]);
    }

    /**
     * Public listing of priority reports promoted by reaching 60%+ quorum.
     */
    public function priority(Request $request): JsonResponse
    {
        $status = $request->query('status', 'aberto');
        $limit = min(12, max(1, (int) $request->query('limit', 6)));

        $query = CommunityReport::with(['address', 'user:id,name'])
            ->promoted();

        if ($status) {
            $query->byStatus($status);
        }

        $reports = $query->orderByDesc('quorum_percentage')
            ->orderByDesc('promoted_at')
            ->limit($limit)
            ->get();

        return response()->json(['data' => $reports]);
    }

    /**
     * Cancel an open community report (author only).
     */
    public function destroy(int $id): JsonResponse
    {
        $report = CommunityReport::findOrFail($id);
        Gate::authorize('delete', $report);

        $this->reportService->cancelReport($report);

        return response()->json(['message' => 'Relato cancelado com sucesso.']);
    }
}

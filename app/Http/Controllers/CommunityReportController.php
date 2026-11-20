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
        $query = CommunityReport::query()->with(['address', 'user:id,name']);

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

        $reports = $query->latest('created_at')->paginate(
            perPage: (int) $request->input('per_page', 15)
        );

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
    public function show(int $id): JsonResponse
    {
        $report = CommunityReport::with(['address', 'user:id,name'])->findOrFail($id);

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
        $reports = CommunityReport::query()
            ->where('user_id', $request->user()->id)
            ->with(['address'])
            ->latest('created_at')
            ->paginate((int) $request->input('per_page', 15));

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

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Address;
use App\Models\CommunityReport;
use App\Models\CommunityReportVote;
use App\Models\CommunityReportVoteHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CommunityReportVoteService
{
    /**
     * Cast or toggle a vote on a community report.
     *
     * @return array{message: string, action: string, user_vote: string|null, report: CommunityReport}
     */
    public function castVote(
        CommunityReport $report,
        User $user,
        string $type,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        return DB::transaction(function () use ($report, $user, $type, $ipAddress, $userAgent) {
            /** @var CommunityReport $lockedReport */
            $lockedReport = CommunityReport::where('id', $report->id)
                ->with('address')
                ->lockForUpdate()
                ->firstOrFail();

            $isLocal = $this->isLocalResident($lockedReport, $user);

            $existingVote = CommunityReportVote::where('community_report_id', $lockedReport->id)
                ->where('user_id', $user->id)
                ->first();

            // 1. Toggle: Se o mesmo tipo de voto já estava ativo, cancela o voto
            if ($existingVote && $existingVote->vote_type === $type) {
                return $this->removeVoteInsideTransaction(
                    $lockedReport,
                    $user,
                    $existingVote,
                    $ipAddress,
                    $userAgent
                );
            }

            // 2. Alternância: O usuário já tinha voto oposto e está mudando
            if ($existingVote && $existingVote->vote_type !== $type) {
                $previousType = $existingVote->vote_type;
                $wasLocal = (bool) $existingVote->is_local_resident;

                if ($previousType === 'favorable') {
                    $lockedReport->upvotes_count = max(0, $lockedReport->upvotes_count - 1);
                    $lockedReport->downvotes_count += 1;
                    if ($wasLocal) {
                        $lockedReport->local_upvotes_count = max(0, $lockedReport->local_upvotes_count - 1);
                    }
                    if ($isLocal) {
                        $lockedReport->local_downvotes_count += 1;
                    }
                } else {
                    $lockedReport->downvotes_count = max(0, $lockedReport->downvotes_count - 1);
                    $lockedReport->upvotes_count += 1;
                    if ($wasLocal) {
                        $lockedReport->local_downvotes_count = max(0, $lockedReport->local_downvotes_count - 1);
                    }
                    if ($isLocal) {
                        $lockedReport->local_upvotes_count += 1;
                    }
                }

                $existingVote->update([
                    'vote_type' => $type,
                    'is_local_resident' => $isLocal,
                ]);

                CommunityReportVoteHistory::create([
                    'community_report_id' => $lockedReport->id,
                    'user_id' => $user->id,
                    'action' => $type,
                    'previous_action' => $previousType,
                    'is_local_resident' => $isLocal,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                ]);

                $this->syncScores($lockedReport);

                $message = $type === 'favorable'
                    ? 'Apoio registrado com sucesso!'
                    : 'Contestação registrada com sucesso!';

                return [
                    'message' => $message,
                    'action' => 'alternated',
                    'user_vote' => $type,
                    'report' => $lockedReport,
                ];
            }

            // 3. Novo Voto: Usuário ainda não havia votado
            CommunityReportVote::create([
                'community_report_id' => $lockedReport->id,
                'user_id' => $user->id,
                'vote_type' => $type,
                'is_local_resident' => $isLocal,
            ]);

            if ($type === 'favorable') {
                $lockedReport->upvotes_count += 1;
                if ($isLocal) {
                    $lockedReport->local_upvotes_count += 1;
                }
            } else {
                $lockedReport->downvotes_count += 1;
                if ($isLocal) {
                    $lockedReport->local_downvotes_count += 1;
                }
            }

            CommunityReportVoteHistory::create([
                'community_report_id' => $lockedReport->id,
                'user_id' => $user->id,
                'action' => $type,
                'previous_action' => null,
                'is_local_resident' => $isLocal,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);

            $this->syncScores($lockedReport);

            $message = $type === 'favorable'
                ? 'Apoio registrado com sucesso!'
                : 'Contestação registrada com sucesso!';

            return [
                'message' => $message,
                'action' => 'created',
                'user_vote' => $type,
                'report' => $lockedReport,
            ];
        });
    }

    /**
     * Remove explicit vote on a community report.
     *
     * @return array{message: string, action: string, user_vote: string|null, report: CommunityReport}
     */
    public function removeVote(
        CommunityReport $report,
        User $user,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        return DB::transaction(function () use ($report, $user, $ipAddress, $userAgent) {
            /** @var CommunityReport $lockedReport */
            $lockedReport = CommunityReport::where('id', $report->id)
                ->with('address')
                ->lockForUpdate()
                ->firstOrFail();

            $existingVote = CommunityReportVote::where('community_report_id', $lockedReport->id)
                ->where('user_id', $user->id)
                ->first();

            if (! $existingVote) {
                return [
                    'message' => 'Nenhum voto ativo encontrado.',
                    'action' => 'none',
                    'user_vote' => null,
                    'report' => $lockedReport,
                ];
            }

            return $this->removeVoteInsideTransaction(
                $lockedReport,
                $user,
                $existingVote,
                $ipAddress,
                $userAgent
            );
        });
    }

    /**
     * Logic to remove vote inside an active transaction.
     */
    private function removeVoteInsideTransaction(
        CommunityReport $lockedReport,
        User $user,
        CommunityReportVote $existingVote,
        ?string $ipAddress,
        ?string $userAgent
    ): array {
        $previousType = $existingVote->vote_type;
        $wasLocal = (bool) $existingVote->is_local_resident;

        if ($previousType === 'favorable') {
            $lockedReport->upvotes_count = max(0, $lockedReport->upvotes_count - 1);
            if ($wasLocal) {
                $lockedReport->local_upvotes_count = max(0, $lockedReport->local_upvotes_count - 1);
            }
        } else {
            $lockedReport->downvotes_count = max(0, $lockedReport->downvotes_count - 1);
            if ($wasLocal) {
                $lockedReport->local_downvotes_count = max(0, $lockedReport->local_downvotes_count - 1);
            }
        }

        $existingVote->delete();

        CommunityReportVoteHistory::create([
            'community_report_id' => $lockedReport->id,
            'user_id' => $user->id,
            'action' => 'cancelled',
            'previous_action' => $previousType,
            'is_local_resident' => $wasLocal,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);

        $this->syncScores($lockedReport);

        return [
            'message' => 'Voto removido com sucesso!',
            'action' => 'cancelled',
            'user_vote' => null,
            'report' => $lockedReport,
        ];
    }

    /**
     * Recalculates and saves scores on the report.
     */
    private function syncScores(CommunityReport $report): void
    {
        $report->votes_count = $report->upvotes_count;
        $report->score = (int) $report->upvotes_count - (int) $report->downvotes_count;
        $report->local_score = (int) $report->local_upvotes_count - (int) $report->local_downvotes_count;

        $bairro = $report->address?->bairro;
        $totalResidents = $bairro ? $this->getNeighborhoodResidentCount($bairro) : 0;

        if ($totalResidents > 0) {
            $rawQuorum = ($report->local_score / $totalResidents) * 100;
            $report->quorum_percentage = round(max(0.0, min(100.0, $rawQuorum)), 1);
        } else {
            $report->quorum_percentage = 0.0;
        }

        // Promoção automática: quórum >= 60.0% e piso mínimo de 3 votos favoráveis locais
        if ($report->quorum_percentage >= 60.0 && $report->local_upvotes_count >= 3) {
            $report->is_promoted = true;
            if (! $report->promoted_at) {
                $report->promoted_at = now();
            }
        } else {
            $report->is_promoted = false;
            $report->promoted_at = null;
        }

        $report->save();
    }

    /**
     * Check if the user resides in the same neighborhood as the report.
     */
    public function isLocalResident(CommunityReport $report, User $user): bool
    {
        $reportBairro = $report->address?->bairro;
        $userBairro = $user->address?->bairro;

        if (! $reportBairro || ! $userBairro) {
            return false;
        }

        return trim(mb_strtolower($reportBairro)) === trim(mb_strtolower($userBairro));
    }

    /**
     * Get total registered residents in a given neighborhood.
     */
    public function getNeighborhoodResidentCount(string $bairro): int
    {
        $normalizedBairro = trim(mb_strtolower($bairro));
        if ($normalizedBairro === '') {
            return 0;
        }

        return Address::where('addressable_type', User::class)
            ->whereRaw('LOWER(TRIM(bairro)) = ?', [$normalizedBairro])
            ->count();
    }
}

<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CommunityReport;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CommunityReportVotePolicy
{
    /**
     * Determine whether the user can cast or toggle a vote on the report.
     */
    public function vote(User $user, CommunityReport $report): Response
    {
        if ($user->id === $report->user_id) {
            return Response::deny('Você é o autor deste relato e não pode votar nele.');
        }

        if ($report->status !== 'aberto') {
            return Response::deny('Este relato não está aberto para votação.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can remove their vote from the report.
     */
    public function unvote(User $user, CommunityReport $report): Response
    {
        if ($user->id === $report->user_id) {
            return Response::deny('Você é o autor deste relato.');
        }

        if ($report->status !== 'aberto') {
            return Response::deny('Este relato não está aberto para alteração de votos.');
        }

        return Response::allow();
    }
}

<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CommunityReport;
use App\Models\User;

class CommunityReportPolicy
{
    /**
     * Determine whether anyone (including unauthenticated visitors) can view the list of reports.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * Determine whether anyone (including unauthenticated visitors) can view a specific report.
     */
    public function view(?User $user, CommunityReport $communityReport): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create reports.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the report.
     * Only the author can update while the report is open.
     */
    public function update(User $user, CommunityReport $communityReport): bool
    {
        return $user->id === $communityReport->user_id && $communityReport->status === 'aberto';
    }

    /**
     * Determine whether the user can mark the report as resolved.
     * Only the author can mark as resolved while the report is open.
     */
    public function resolve(User $user, CommunityReport $communityReport): bool
    {
        return $user->id === $communityReport->user_id && $communityReport->status === 'aberto';
    }

    /**
     * Determine whether the user can cancel/delete the report.
     * Only the author can cancel while the report is open.
     */
    public function delete(User $user, CommunityReport $communityReport): bool
    {
        return $user->id === $communityReport->user_id && $communityReport->status === 'aberto';
    }
}

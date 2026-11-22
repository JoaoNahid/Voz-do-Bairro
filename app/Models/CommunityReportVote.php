<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityReportVote extends Model
{
    use HasFactory;

    protected $fillable = [
        'community_report_id',
        'user_id',
        'vote_type',
        'is_local_resident',
    ];

    protected $casts = [
        'is_local_resident' => 'boolean',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(CommunityReport::class, 'community_report_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

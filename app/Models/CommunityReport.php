<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class CommunityReport extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'category',
        'status',
        'votes_count',
        'upvotes_count',
        'downvotes_count',
        'score',
        'local_upvotes_count',
        'local_downvotes_count',
        'local_score',
        'is_promoted',
        'promoted_at',
        'quorum_percentage',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'bairro_residents_count',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'votes_count' => 'integer',
        'upvotes_count' => 'integer',
        'downvotes_count' => 'integer',
        'score' => 'integer',
        'local_upvotes_count' => 'integer',
        'local_downvotes_count' => 'integer',
        'local_score' => 'integer',
        'is_promoted' => 'boolean',
        'promoted_at' => 'datetime',
        'quorum_percentage' => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Munícipe author of the report.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Polymorphic address of the infrastructure issue.
     */
    public function address(): MorphOne
    {
        return $this->morphOne(Address::class, 'addressable');
    }

    /**
     * Active votes on this report.
     */
    public function votes(): HasMany
    {
        return $this->hasMany(CommunityReportVote::class);
    }

    /**
     * Immutable vote audit histories on this report.
     */
    public function voteHistories(): HasMany
    {
        return $this->hasMany(CommunityReportVoteHistory::class);
    }

    /**
     * Scope query by neighborhood through address.
     */
    public function scopeByNeighborhood(Builder $query, string $neighborhood): Builder
    {
        return $query->whereHas('address', function (Builder $q) use ($neighborhood) {
            $q->where('bairro', $neighborhood);
        });
    }

    /**
     * Scope query by ODS category.
     */
    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /**
     * Scope query by status.
     */
    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope query by title or description keyword.
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        $term = "%{$search}%";

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', $term)
                ->orWhere('description', 'like', $term);
        });
    }

    /**
     * Scope query by promoted status.
     */
    public function scopePromoted(Builder $query): Builder
    {
        return $query->where('is_promoted', true);
    }

    /**
     * Total registered residents in the report's neighborhood.
     */
    public function getBairroResidentsCountAttribute(): int
    {
        $bairro = $this->relationLoaded('address') ? $this->address?->bairro : null;
        if (! $bairro) {
            return 0;
        }

        return \App\Models\Address::where('addressable_type', \App\Models\User::class)
            ->whereRaw('LOWER(TRIM(bairro)) = ?', [mb_strtolower(trim($bairro))])
            ->count();
    }
}

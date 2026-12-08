<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'group_id',
    'published_title',
    'abstract',
    'keywords',
    'authors_snapshot_json',
    'adviser_confirmed_by',
    'adviser_confirmed_at',
    'adviser_remarks',
    'defense_grade',
    'is_verified',
    'verified_by_admin',
    'verified_at',
    'external_links_json',
    'views_count',
])]
class PublicPublication extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'authors_snapshot_json' => 'array',
            'adviser_confirmed_at' => 'datetime',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'external_links_json' => 'array',
            'views_count' => 'integer',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ResearchGroup::class, 'group_id');
    }

    public function adviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adviser_confirmed_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_admin');
    }
}

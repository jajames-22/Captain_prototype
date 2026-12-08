<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'group_id',
    'created_by',
    'title',
    'description',
    'slug',
    'type',
    'is_active',
    'schema_json',
    'testing_notes',
])]
class Survey extends Model
{
    protected static function booted(): void
    {
        static::creating(function (self $survey): void {
            if (! $survey->slug) {
                $survey->slug = Str::lower(Str::random(12));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'schema_json' => 'array',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ResearchGroup::class, 'group_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class)->orderByDesc('created_at')->orderByDesc('id');
    }
}

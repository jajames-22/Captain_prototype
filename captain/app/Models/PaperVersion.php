<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'group_id',
    'version_label',
    'commit_message',
    'snapshot_json',
    'saved_by',
])]
class PaperVersion extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot_json' => 'array',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ResearchGroup::class, 'group_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saved_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'group_id',
    'type',
    'file_path',
    'file_name',
    'mime_type',
    'file_size',
    'title',
    'caption',
    'figure_number',
    'citation_metadata_json',
    'uploaded_by',
])]
class InventoryItem extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'citation_metadata_json' => 'array',
            'file_size' => 'integer',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ResearchGroup::class, 'group_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

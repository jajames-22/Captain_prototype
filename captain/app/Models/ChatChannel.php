<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'group_id',
    'name',
    'slug',
    'description',
])]
class ChatChannel extends Model
{
    public function group(): BelongsTo
    {
        return $this->belongsTo(ResearchGroup::class, 'group_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'channel_id')->orderBy('created_at')->orderBy('id');
    }
}

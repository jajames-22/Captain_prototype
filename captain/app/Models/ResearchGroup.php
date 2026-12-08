<?php

namespace App\Models;

use Database\Factories\ResearchGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'title',
    'subject',
    'department',
    'theme',
    'objectives',
    'phase',
    'proposal_date',
    'defense_date',
    'paper_format',
    'citation_style',
    'invite_code',
    'is_open_for_inclusion',
    'created_by',
])]
class ResearchGroup extends Model
{
    /** @use HasFactory<ResearchGroupFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (self $group): void {
            if (! $group->invite_code) {
                $group->invite_code = static::generateUniqueInviteCode();
            }
        });
    }

    public static function generateUniqueInviteCode(): string
    {
        do {
            $code = 'CPT-'.mb_strtoupper(Str::random(6));
        } while (static::where('invite_code', $code)->exists());

        return $code;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'proposal_date' => 'datetime',
            'defense_date' => 'datetime',
            'is_open_for_inclusion' => 'boolean',
        ];
    }

    public function displayTitle(): string
    {
        return $this->title ?: $this->name;
    }

    public function phaseLabel(): string
    {
        return match ($this->phase) {
            'proposal' => 'Phase 1: Title Proposal',
            'setup' => 'Phase 3: Initial Setup',
            'active' => 'Phase 4: Active Research',
            'defended' => 'Defended (Pending Publication)',
            'published' => 'Published & Archived',
            'cancelled' => 'Archived / Cancelled',
            default => ucfirst((string) $this->phase),
        };
    }

    public function formatLabel(): string
    {
        return match ($this->paper_format) {
            'imrad' => 'IMRaD Format',
            'thesis_5_chapter' => 'Multi-Chapter Thesis (Ch. 1–5)',
            'thematic' => 'Thematic Structure',
            'custom' => 'Custom Structure',
            default => 'Unconfigured',
        };
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMembership::class, 'group_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_memberships', 'group_id', 'user_id')
            ->withPivot(['role', 'joined_at', 'last_seen_at', 'active_chapter_id'])
            ->withTimestamps();
    }

    public function researchers(): BelongsToMany
    {
        return $this->users()->wherePivotIn('role', ['leader', 'member']);
    }

    public function advisers(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'adviser');
    }

    public function leader(): ?User
    {
        return $this->users()->wherePivot('role', 'leader')->first();
    }

    public function adviser(): ?User
    {
        return $this->advisers()->first();
    }

    public function inclusionRequests(): HasMany
    {
        return $this->hasMany(InclusionRequest::class, 'group_id');
    }

    public function titleProposals(): HasMany
    {
        return $this->hasMany(TitleProposal::class, 'group_id');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(PaperChapter::class, 'group_id')->orderBy('order_index')->orderBy('id');
    }

    public function rootChapters(): HasMany
    {
        return $this->hasMany(PaperChapter::class, 'group_id')
            ->whereNull('parent_id')
            ->orderBy('order_index')
            ->orderBy('id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PaperVersion::class, 'group_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function versionRequests(): HasMany
    {
        return $this->hasMany(VersionRequest::class, 'group_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class, 'group_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function surveys(): HasMany
    {
        return $this->hasMany(Survey::class, 'group_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function testingLogs(): HasMany
    {
        return $this->hasMany(TestingLog::class, 'group_id')->orderBy('id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'group_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function chatChannels(): HasMany
    {
        return $this->hasMany(ChatChannel::class, 'group_id')->orderBy('id');
    }

    public function publication(): HasOne
    {
        return $this->hasOne(PublicPublication::class, 'group_id');
    }
}

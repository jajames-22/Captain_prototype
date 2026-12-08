<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'first_name',
    'middle_name',
    'last_name',
    'name',
    'email',
    'password',
    'academic_status',
    'schools',
    'major_field',
    'bio',
    'credentials',
    'avatar_url',
    'notification_preferences',
    'active_context',
    'active_group_id',
    'is_system_admin',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if ($user->first_name || $user->last_name) {
                $parts = array_filter([
                    $user->first_name,
                    $user->middle_name ? mb_substr($user->middle_name, 0, 1).'.' : null,
                    $user->last_name,
                ]);

                if ($parts !== []) {
                    $user->name = implode(' ', $parts);
                }
            } elseif ($user->name && ! $user->first_name) {
                $segments = preg_split('/\s+/', trim($user->name)) ?: [];
                $user->first_name = $segments[0] ?? $user->name;
                $user->last_name = count($segments) > 1 ? implode(' ', array_slice($segments, 1)) : '';
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'schools' => 'array',
            'credentials' => 'array',
            'notification_preferences' => 'array',
            'is_system_admin' => 'boolean',
        ];
    }

    public function displayFirstName(): string
    {
        if ($this->first_name) {
            return $this->first_name;
        }

        $segments = preg_split('/\s+/', trim((string) $this->name)) ?: [];

        return $segments[0] ?? 'Researcher';
    }

    public function initials(): string
    {
        $first = mb_substr($this->displayFirstName(), 0, 1);
        $last = $this->last_name ? mb_substr($this->last_name, 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMembership::class);
    }

    public function researchGroups(): BelongsToMany
    {
        return $this->belongsToMany(ResearchGroup::class, 'group_memberships', 'user_id', 'group_id')
            ->withPivot(['role', 'joined_at', 'last_seen_at', 'active_chapter_id'])
            ->withTimestamps();
    }

    public function researcherGroups(): BelongsToMany
    {
        return $this->researchGroups()->wherePivotIn('role', ['leader', 'member']);
    }

    public function advisedGroups(): BelongsToMany
    {
        return $this->researchGroups()->wherePivot('role', 'adviser');
    }

    public function activeGroup(): BelongsTo
    {
        return $this->belongsTo(ResearchGroup::class, 'active_group_id');
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function captainNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function roleInGroup(ResearchGroup|int $group): ?string
    {
        $groupId = $group instanceof ResearchGroup ? $group->id : $group;

        return $this->memberships()
            ->where('group_id', $groupId)
            ->value('role');
    }

    public function isLeaderOf(ResearchGroup|int $group): bool
    {
        return $this->roleInGroup($group) === 'leader';
    }

    public function isMemberOf(ResearchGroup|int $group): bool
    {
        return in_array($this->roleInGroup($group), ['leader', 'member'], true);
    }

    public function isAdviserOf(ResearchGroup|int $group): bool
    {
        return $this->roleInGroup($group) === 'adviser';
    }
}

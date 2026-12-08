<?php

namespace App\Http\Controllers;

use App\Models\ResearchGroup;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContextController extends Controller
{
    public function switchContext(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'context' => ['nullable', 'string', 'in:researcher,adviser'],
            'group_id' => ['nullable', 'integer', 'exists:research_groups,id'],
            'redirect_to' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $updates = [];

        if (! empty($validated['context'])) {
            $updates['active_context'] = $validated['context'];
        }

        if (! empty($validated['group_id'])) {
            $group = ResearchGroup::findOrFail($validated['group_id']);
            $role = $user->roleInGroup($group);

            if (! $role && ! $user->is_system_admin) {
                abort(403, 'You do not belong to this research group.');
            }

            $updates['active_group_id'] = $group->id;
            if ($role === 'adviser') {
                $updates['active_context'] = 'adviser';
            } elseif (in_array($role, ['leader', 'member'], true)) {
                $updates['active_context'] = 'researcher';
            }
        }

        if ($updates !== []) {
            $user->update($updates);
        }

        if (! empty($validated['redirect_to']) && str_starts_with($validated['redirect_to'], '/')) {
            return redirect($validated['redirect_to']);
        }

        if (($updates['active_context'] ?? $user->active_context) === 'adviser') {
            return redirect()->route('adviser.dashboard')->with('status', 'Switched to Adviser Monitoring View.');
        }

        return redirect()->route('dashboard')->with('status', 'Workspace context updated.');
    }

    public function markNotificationRead(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->update(['is_read' => true]);

        if ($notification->action_url && str_starts_with($notification->action_url, '/')) {
            return redirect($notification->action_url);
        }

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->captainNotifications()->where('is_read', false)->update(['is_read' => true]);

        return back()->with('status', 'All notifications marked as read.');
    }
}

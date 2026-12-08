<?php

namespace App\Http\Controllers;

use App\Models\ResearchGroup;
use App\Models\Task;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request, ResearchGroup $group): View
    {
        $user = $request->user();
        $role = $user->roleInGroup($group);
        abort_unless($role !== null || $user->is_system_admin, 403);

        $group->load(['tasks.assignee', 'tasks.assigner', 'tasks.chapter', 'researchers', 'chapters']);

        return view('tasks.index', [
            'group' => $group,
            'role' => $role ?? 'admin',
        ]);
    }

    public function store(Request $request, ResearchGroup $group): RedirectResponse
    {
        $user = $request->user();
        $role = $user->roleInGroup($group);
        abort_unless(in_array($role, ['leader', 'member'], true), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1500'],
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
            'chapter_id' => ['nullable', 'integer', 'exists:paper_chapters,id'],
            'due_at' => ['nullable', 'date'],
        ]);

        abort_unless($group->researchers()->where('users.id', $validated['assigned_to'])->exists(), 422);

        $approvalStatus = $role === 'leader' ? 'approved' : 'pending_leader';

        $task = Task::create([
            'group_id' => $group->id,
            'chapter_id' => $validated['chapter_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'assigned_to' => $validated['assigned_to'],
            'assigned_by' => $user->id,
            'approval_status' => $approvalStatus,
            'status' => 'todo',
            'due_at' => $validated['due_at'] ?? null,
        ]);

        if ($approvalStatus === 'approved') {
            UserNotification::create([
                'user_id' => $task->assigned_to,
                'group_id' => $group->id,
                'type' => 'task_assigned',
                'title' => 'New Task Assignment',
                'body' => $validated['description'] ?: "You were tasked: {$task->title}",
                'action_url' => route('tasks.index', ['group' => $group->id], false),
            ]);

            return back()->with('status', 'Task assigned directly.');
        }

        $leader = $group->leader();
        if ($leader) {
            UserNotification::create([
                'user_id' => $leader->id,
                'group_id' => $group->id,
                'type' => 'task_approval',
                'title' => 'Task Pending Leader Approval',
                'body' => "{$user->displayFirstName()} proposed a task: \"{$task->title}\". Review to confirm.",
                'action_url' => route('tasks.index', ['group' => $group->id], false),
            ]);
        }

        return back()->with('status', 'Task submitted and awaiting Group Leader approval.');
    }

    public function reviewApproval(Request $request, ResearchGroup $group, Task $task): RedirectResponse
    {
        abort_unless($request->user()->isLeaderOf($group), 403);
        abort_unless($task->group_id === $group->id, 404);

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approved,rejected'],
        ]);

        $task->update(['approval_status' => $validated['decision']]);

        if ($validated['decision'] === 'approved') {
            UserNotification::create([
                'user_id' => $task->assigned_to,
                'group_id' => $group->id,
                'type' => 'task_assigned',
                'title' => 'New Task Assignment',
                'body' => $task->description ?: "Approved task assigned to you: {$task->title}",
                'action_url' => route('tasks.index', ['group' => $group->id], false),
            ]);
        }

        return back()->with('status', 'Task '.$validated['decision'].'.');
    }

    public function updateStatus(Request $request, ResearchGroup $group, Task $task): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isMemberOf($group), 403);
        abort_unless($task->group_id === $group->id, 404);

        if ($task->approval_status !== 'approved') {
            return back()->withErrors(['task' => 'Pending tasks must be approved by the Group Leader first.']);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:todo,in_progress,done'],
        ]);

        $task->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'done' ? now() : null,
        ]);

        return back()->with('status', 'Task status updated.');
    }
}

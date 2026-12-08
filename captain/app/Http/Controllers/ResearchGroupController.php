<?php

namespace App\Http\Controllers;

use App\Models\GroupMembership;
use App\Models\InclusionRequest;
use App\Models\ResearchGroup;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\PaperStructureService;
use App\Services\SvgQrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ResearchGroupController extends Controller
{
    public function index(Request $request, PaperStructureService $structure): View
    {
        $user = $request->user();

        $myGroups = $user->researchGroups()
            ->with(['users', 'chapters', 'tasks'])
            ->orderByDesc('research_groups.updated_at')
            ->get()
            ->map(function (ResearchGroup $group) use ($structure) {
                $group->setAttribute('computed_progress', $structure->calculateProgressPercentage($group));

                return $group;
            });

        $discoverableGroups = ResearchGroup::query()
            ->where('is_open_for_inclusion', true)
            ->whereNotIn('phase', ['cancelled', 'published'])
            ->whereDoesntHave('memberships', fn ($q) => $q->where('user_id', $user->id))
            ->with('users')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return view('groups.index', [
            'myGroups' => $myGroups,
            'discoverableGroups' => $discoverableGroups,
        ]);
    }

    public function store(Request $request, PaperStructureService $structure): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'subject' => ['required', 'string', 'max:180'],
            'department' => ['nullable', 'string', 'max:180'],
            'theme' => ['nullable', 'string', 'max:255'],
            'proposal_date' => ['nullable', 'date'],
        ]);

        $user = $request->user();

        $group = DB::transaction(function () use ($validated, $user, $structure): ResearchGroup {
            $group = ResearchGroup::create([
                'name' => $validated['name'],
                'subject' => $validated['subject'],
                'department' => $validated['department'] ?? null,
                'theme' => $validated['theme'] ?? null,
                'phase' => 'proposal',
                'proposal_date' => $validated['proposal_date'] ?? now()->addDays(10),
                'citation_style' => 'APA',
                'created_by' => $user->id,
            ]);

            GroupMembership::create([
                'group_id' => $group->id,
                'user_id' => $user->id,
                'role' => 'leader',
                'joined_at' => now(),
            ]);

            $structure->initializeDefaultChannels($group);

            $user->update([
                'active_group_id' => $group->id,
                'active_context' => 'researcher',
            ]);

            return $group;
        });

        return redirect()
            ->route('groups.show', $group)
            ->with('status', 'Research group initialized! Generate or draft your Phase 1 Title Proposals below.');
    }

    public function show(
        Request $request,
        ResearchGroup $group,
        PaperStructureService $structure,
        SvgQrService $qrService
    ): View {
        $user = $request->user();
        $role = $user->roleInGroup($group);
        abort_unless($role !== null || $user->is_system_admin, 403);

        $user->updateQuietly(['active_group_id' => $group->id]);

        $group->load([
            'users',
            'titleProposals.author',
            'rootChapters.children',
            'chapters',
            'versions.author',
            'versionRequests.requester',
            'tasks.assignee',
            'inclusionRequests.user',
            'publication',
        ]);

        $joinUrl = route('groups.join.link', ['code' => $group->invite_code]);

        return view('groups.show', [
            'group' => $group,
            'role' => $role ?? 'admin',
            'progressPercent' => $structure->calculateProgressPercentage($group),
            'contributions' => $structure->calculateContributionBreakdown($group),
            'qrSvg' => $qrService->renderInviteSvg($joinUrl),
            'joinUrl' => $joinUrl,
        ]);
    }

    public function joinByCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invite_code' => ['required', 'string', 'max:32'],
        ]);

        return $this->processJoinCode($request->user(), $validated['invite_code']);
    }

    public function joinByLink(Request $request, string $code): RedirectResponse
    {
        return $this->processJoinCode($request->user(), $code);
    }

    public function requestInclusion(Request $request, ResearchGroup $group): RedirectResponse
    {
        $user = $request->user();

        if ($user->roleInGroup($group) !== null) {
            return back()->withErrors(['inclusion' => 'You already hold a role in this research group (Conflict-of-Interest safeguard).']);
        }

        $validated = $request->validate([
            'requested_role' => ['required', 'string', 'in:member,adviser'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        InclusionRequest::updateOrCreate(
            ['group_id' => $group->id, 'user_id' => $user->id],
            [
                'requested_role' => $validated['requested_role'],
                'message' => $validated['message'] ?? 'Requesting inclusion to collaborate on this research project.',
                'status' => 'pending',
            ]
        );

        $leader = $group->leader();
        if ($leader) {
            UserNotification::create([
                'user_id' => $leader->id,
                'group_id' => $group->id,
                'type' => 'inclusion_request',
                'title' => 'Inclusion Request',
                'body' => "{$user->name} sent an inclusion request ({$validated['requested_role']}) in your group research. Click to view.",
                'action_url' => route('network.index', ['group' => $group->id], false),
            ]);
        }

        return back()->with('status', 'Inclusion request sent to the Group Leader.');
    }

    public function reviewInclusionRequest(
        Request $request,
        ResearchGroup $group,
        InclusionRequest $inclusionRequest
    ): RedirectResponse {
        abort_unless($request->user()->isLeaderOf($group), 403);
        abort_unless($inclusionRequest->group_id === $group->id, 404);

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approved,rejected'],
        ]);

        if ($validated['decision'] === 'approved') {
            $existingRole = $inclusionRequest->user->roleInGroup($group);
            if ($existingRole !== null) {
                return back()->withErrors(['inclusion' => 'Conflict-of-Interest: User already holds a role in this group.']);
            }

            GroupMembership::create([
                'group_id' => $group->id,
                'user_id' => $inclusionRequest->user_id,
                'role' => $inclusionRequest->requested_role,
                'joined_at' => now(),
            ]);

            UserNotification::create([
                'user_id' => $inclusionRequest->user_id,
                'group_id' => $group->id,
                'type' => 'inclusion_request',
                'title' => 'Inclusion Request Approved',
                'body' => "Your request to join \"{$group->displayTitle()}\" as {$inclusionRequest->requested_role} was approved.",
                'action_url' => route('groups.show', $group, false),
            ]);
        }

        $inclusionRequest->update([
            'status' => $validated['decision'],
            'reviewed_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Inclusion request '.$validated['decision'].'.');
    }

    public function network(Request $request, SvgQrService $qrService): View
    {
        $user = $request->user();
        $groupId = $request->integer('group') ?: $user->active_group_id;
        $activeGroup = $groupId ? ResearchGroup::with(['users', 'inclusionRequests.user'])->find($groupId) : null;

        if ($activeGroup && ! $user->roleInGroup($activeGroup) && ! $user->is_system_admin) {
            $activeGroup = null;
        }

        $qrSvg = $activeGroup
            ? $qrService->renderInviteSvg(route('groups.join.link', ['code' => $activeGroup->invite_code]))
            : null;

        $openGroups = ResearchGroup::query()
            ->where('is_open_for_inclusion', true)
            ->whereNotIn('phase', ['cancelled'])
            ->whereDoesntHave('memberships', fn ($q) => $q->where('user_id', $user->id))
            ->with('users')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('groups.network', [
            'activeGroup' => $activeGroup,
            'role' => $activeGroup ? $user->roleInGroup($activeGroup) : null,
            'qrSvg' => $qrSvg,
            'openGroups' => $openGroups,
        ]);
    }

    public function settings(Request $request, ResearchGroup $group, SvgQrService $qrService): View
    {
        $user = $request->user();
        $role = $user->roleInGroup($group);
        abort_unless($role !== null || $user->is_system_admin, 403);

        $group->load(['users', 'inclusionRequests.user']);

        return view('groups.settings', [
            'group' => $group,
            'role' => $role ?? 'admin',
            'qrSvg' => $qrService->renderInviteSvg(route('groups.join.link', ['code' => $group->invite_code])),
        ]);
    }

    public function updateSettings(Request $request, ResearchGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isLeaderOf($group) || $request->user()->is_system_admin, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'title' => ['nullable', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:180'],
            'department' => ['nullable', 'string', 'max:180'],
            'theme' => ['nullable', 'string', 'max:255'],
            'objectives' => ['nullable', 'string', 'max:2000'],
            'paper_format' => ['nullable', 'string', 'in:imrad,thesis_5_chapter,thematic,custom'],
            'citation_style' => ['required', 'string', 'in:APA,MLA,Chicago,IEEE'],
            'proposal_date' => ['nullable', 'date'],
            'defense_date' => ['nullable', 'date'],
            'is_open_for_inclusion' => ['nullable', 'boolean'],
        ]);

        $group->update([
            ...$validated,
            'is_open_for_inclusion' => $request->boolean('is_open_for_inclusion'),
        ]);

        return back()->with('status', 'Research group settings saved.');
    }

    public function regenerateInvite(Request $request, ResearchGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isLeaderOf($group), 403);

        $group->update([
            'invite_code' => ResearchGroup::generateUniqueInviteCode(),
        ]);

        return back()->with('status', 'New Invite Code and QR Code generated.');
    }

    public function assignAdviser(Request $request, ResearchGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isLeaderOf($group), 403);

        $validated = $request->validate([
            'adviser_email' => ['required', 'email', 'exists:users,email'],
        ]);

        $adviserUser = User::where('email', $validated['adviser_email'])->firstOrFail();

        $existingRole = $adviserUser->roleInGroup($group);
        if (in_array($existingRole, ['leader', 'member'], true)) {
            return back()->withErrors([
                'adviser_email' => 'Conflict-of-Interest Constraint: A researcher who is already a Group Leader or Member in this group cannot be assigned as its Adviser.',
            ]);
        }

        if ($existingRole === 'adviser') {
            return back()->with('status', "{$adviserUser->name} is already assigned as Adviser.");
        }

        GroupMembership::create([
            'group_id' => $group->id,
            'user_id' => $adviserUser->id,
            'role' => 'adviser',
            'joined_at' => now(),
        ]);

        UserNotification::create([
            'user_id' => $adviserUser->id,
            'group_id' => $group->id,
            'type' => 'adviser_evaluation',
            'title' => 'Assigned as Research Adviser',
            'body' => "You have been assigned as Research Adviser for \"{$group->displayTitle()}\".",
            'action_url' => route('adviser.dashboard', [], false),
        ]);

        return back()->with('status', "{$adviserUser->name} assigned as Research Adviser.");
    }

    public function removeMember(Request $request, ResearchGroup $group, User $member): RedirectResponse
    {
        abort_unless($request->user()->isLeaderOf($group), 403);

        if ($member->id === $request->user()->id) {
            return back()->withErrors(['member' => 'Transfer leadership first before removing yourself from the group.']);
        }

        $group->memberships()->where('user_id', $member->id)->delete();

        return back()->with('status', "{$member->name} removed from the research group.");
    }

    public function transferLeadership(Request $request, ResearchGroup $group): RedirectResponse
    {
        $leader = $request->user();
        abort_unless($leader->isLeaderOf($group), 403);

        $validated = $request->validate([
            'new_leader_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $targetMembership = $group->memberships()
            ->where('user_id', $validated['new_leader_id'])
            ->where('role', 'member')
            ->first();

        if (! $targetMembership) {
            return back()->withErrors(['new_leader_id' => 'Leadership can only be transferred to an active Group Member.']);
        }

        DB::transaction(function () use ($group, $leader, $targetMembership): void {
            $group->memberships()->where('user_id', $leader->id)->update(['role' => 'member']);
            $targetMembership->update(['role' => 'leader']);
        });

        return back()->with('status', 'Group Leadership successfully transferred.');
    }

    public function leaveGroup(Request $request, ResearchGroup $group): RedirectResponse
    {
        $user = $request->user();
        $role = $user->roleInGroup($group);
        abort_unless($role !== null, 403);

        if ($role === 'leader') {
            $otherMembersCount = $group->memberships()->where('role', 'member')->count();
            if ($otherMembersCount > 0) {
                return back()->withErrors([
                    'governance' => 'Leadership Continuity Rule: You must transfer Group Leadership to another member before leaving the group.',
                ]);
            }
        }

        $group->memberships()->where('user_id', $user->id)->delete();
        if ($user->active_group_id === $group->id) {
            $user->update(['active_group_id' => null]);
        }

        return redirect()->route('groups.index')->with('status', 'You have left the research group.');
    }

    public function archiveOrDelete(Request $request, ResearchGroup $group): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isLeaderOf($group) || $user->is_system_admin, 403);

        $validated = $request->validate([
            'action_type' => ['required', 'string', 'in:archive,delete'],
        ]);

        if ($validated['action_type'] === 'delete') {
            $group->delete();

            return redirect()->route('groups.index')->with('status', 'Research group permanently deleted.');
        }

        $group->update(['phase' => 'cancelled', 'is_open_for_inclusion' => false]);

        return redirect()->route('groups.show', $group)->with('status', 'Research group archived.');
    }

    private function processJoinCode(User $user, string $rawCode): RedirectResponse
    {
        $code = mb_strtoupper(trim($rawCode));
        $group = ResearchGroup::where('invite_code', $code)->first();

        if (! $group) {
            return back()->withErrors(['invite_code' => 'Invalid Invite Code. Please verify the code with your Group Leader.']);
        }

        $existingRole = $user->roleInGroup($group);
        if ($existingRole === 'adviser') {
            return back()->withErrors([
                'invite_code' => 'Conflict-of-Interest Constraint: You are already the assigned Adviser for this group and cannot join as a Researcher.',
            ]);
        }

        if (! $existingRole) {
            GroupMembership::create([
                'group_id' => $group->id,
                'user_id' => $user->id,
                'role' => 'member',
                'joined_at' => now(),
            ]);
        }

        $user->update([
            'active_group_id' => $group->id,
            'active_context' => 'researcher',
        ]);

        return redirect()->route('groups.show', $group)->with('status', "Joined \"{$group->displayTitle()}\"!");
    }
}

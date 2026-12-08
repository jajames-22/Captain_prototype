<?php

namespace App\Http\Controllers;

use App\Models\PublicPublication;
use App\Models\ResearchGroup;
use App\Models\UserNotification;
use App\Services\PaperStructureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdviserEvaluationController extends Controller
{
    public function peerReviewsHub(Request $request, PaperStructureService $structure): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->active_context === 'adviser' || $user->advisedGroups()->exists() && ! $user->researcherGroups()->exists()) {
            return redirect()->route('adviser.dashboard');
        }

        $groupId = $user->active_group_id ?: $user->memberships()->value('group_id');
        if (! $groupId) {
            return redirect()->route('adviser.dashboard');
        }

        $group = ResearchGroup::with([
            'chapters.comments.author',
            'versions.author',
            'versionRequests.requester',
            'advisers',
            'researchers',
            'publication',
        ])->findOrFail($groupId);

        abort_unless($user->roleInGroup($group) !== null || $user->is_system_admin, 403);

        return view('reviews.index', [
            'group' => $group,
            'role' => $user->roleInGroup($group) ?? 'admin',
            'contributions' => $structure->calculateContributionBreakdown($group),
        ]);
    }

    public function dashboard(Request $request, PaperStructureService $structure): View
    {
        $user = $request->user();

        $advisedGroups = $user->advisedGroups()
            ->with(['researchers', 'chapters.comments', 'versions.author', 'publication'])
            ->orderByDesc('research_groups.updated_at')
            ->get()
            ->map(function (ResearchGroup $group) use ($structure) {
                $group->setAttribute('computed_progress', $structure->calculateProgressPercentage($group));
                $group->setAttribute('contributions', $structure->calculateContributionBreakdown($group));

                return $group;
            });

        return view('adviser.dashboard', [
            'advisedGroups' => $advisedGroups,
        ]);
    }

    public function confirmDefense(Request $request, ResearchGroup $group): RedirectResponse
    {
        $adviser = $request->user();
        abort_unless($adviser->isAdviserOf($group), 403);

        $validated = $request->validate([
            'published_title' => ['required', 'string', 'max:255'],
            'abstract' => ['required', 'string', 'max:4000'],
            'keywords_text' => ['nullable', 'string', 'max:500'],
            'defense_grade' => ['nullable', 'string', 'max:32'],
            'adviser_remarks' => ['required', 'string', 'max:2000'],
        ]);

        $keywords = array_values(array_filter(array_map('trim', explode(',', (string) ($validated['keywords_text'] ?? '')))));
        $authorsSnapshot = $group->researchers()->get()->map(fn ($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'major_field' => $u->major_field,
        ])->all();

        $publication = PublicPublication::updateOrCreate(
            ['group_id' => $group->id],
            [
                'published_title' => $validated['published_title'],
                'abstract' => $validated['abstract'],
                'keywords' => $keywords,
                'authors_snapshot_json' => $authorsSnapshot,
                'adviser_confirmed_by' => $adviser->id,
                'adviser_confirmed_at' => now(),
                'adviser_remarks' => $validated['adviser_remarks'],
                'defense_grade' => $validated['defense_grade'] ?? 'Passed',
            ]
        );

        $group->update([
            'title' => $validated['published_title'],
            'phase' => 'published',
            'defense_date' => $group->defense_date ?? now(),
        ]);

        foreach ($group->researchers as $researcher) {
            UserNotification::create([
                'user_id' => $researcher->id,
                'group_id' => $group->id,
                'type' => 'adviser_evaluation',
                'title' => 'Final Defense Confirmed & Published!',
                'body' => "Adviser {$adviser->name} confirmed your final thesis evaluation and published it to Captain's Public Research Feed.",
                'action_url' => route('explore.show', $publication, false),
            ]);
        }

        return redirect()
            ->route('explore.show', $publication)
            ->with('status', 'Final defense evaluation confirmed! Research is now live on Captain Explore.');
    }
}

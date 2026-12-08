<?php

namespace App\Http\Controllers;

use App\Models\PublicPublication;
use App\Models\ResearchGroup;
use App\Services\PaperStructureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, PaperStructureService $structure): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->active_context === 'adviser' && ! $request->boolean('force_researcher')) {
            if ($user->advisedGroups()->exists()) {
                return redirect()->route('adviser.dashboard');
            }
        }

        $researcherGroups = $user->researcherGroups()
            ->with(['chapters', 'tasks', 'versions'])
            ->orderByDesc('research_groups.updated_at')
            ->get();

        $activeGroup = null;
        if ($user->active_group_id) {
            $activeGroup = $researcherGroups->firstWhere('id', $user->active_group_id);
        }
        if (! $activeGroup && $researcherGroups->isNotEmpty()) {
            $activeGroup = $researcherGroups->first();
            $user->updateQuietly(['active_group_id' => $activeGroup->id]);
        }

        $progressPercent = $activeGroup ? $structure->calculateProgressPercentage($activeGroup) : 0;

        $notifications = $user->captainNotifications()
            ->with('group')
            ->limit(8)
            ->get();

        $searchQuery = trim($request->string('q')->toString());
        $searchResults = null;
        if ($searchQuery !== '') {
            $searchResults = [
                'groups' => ResearchGroup::query()
                    ->where(function ($q) use ($searchQuery) {
                        $q->where('name', 'like', "%{$searchQuery}%")
                            ->orWhere('title', 'like', "%{$searchQuery}%")
                            ->orWhere('subject', 'like', "%{$searchQuery}%");
                    })
                    ->limit(6)
                    ->get(),
                'publications' => PublicPublication::query()
                    ->where('published_title', 'like', "%{$searchQuery}%")
                    ->orWhere('abstract', 'like', "%{$searchQuery}%")
                    ->limit(6)
                    ->get(),
            ];
        }

        return view('dashboard.index', [
            'user' => $user,
            'activeGroup' => $activeGroup,
            'researcherGroups' => $researcherGroups,
            'advisedGroupsCount' => $user->advisedGroups()->count(),
            'progressPercent' => $progressPercent,
            'notifications' => $notifications,
            'searchQuery' => $searchQuery,
            'searchResults' => $searchResults,
        ]);
    }

    public function documentation(): View
    {
        return view('dashboard.documentation');
    }
}

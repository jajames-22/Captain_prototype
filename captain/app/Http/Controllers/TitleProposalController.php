<?php

namespace App\Http\Controllers;

use App\Models\PaperVersion;
use App\Models\ResearchGroup;
use App\Models\TitleProposal;
use App\Services\PaperStructureService;
use App\Services\ResearchAiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TitleProposalController extends Controller
{
    public function generateAi(Request $request, ResearchGroup $group, ResearchAiService $ai): RedirectResponse
    {
        abort_unless($request->user()->isMemberOf($group), 403);

        $validated = $request->validate([
            'focus_prompt' => ['nullable', 'string', 'max:255'],
        ]);

        $generated = $ai->generateTitleProposals($group, $validated['focus_prompt'] ?? null);

        foreach ($generated as $item) {
            TitleProposal::create([
                'group_id' => $group->id,
                'created_by' => $request->user()->id,
                'title' => $item['title'],
                'abstract' => $item['abstract'],
                'presentation_outline' => $item['presentation_outline'],
                'gist' => $item['gist'],
                'status' => 'draft',
                'is_ai_generated' => true,
            ]);
        }

        return back()->with('status', 'AI Title Proposal Assistant generated 3 customized proposals.');
    }

    public function store(Request $request, ResearchGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isMemberOf($group), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'abstract' => ['required', 'string', 'max:3000'],
            'outline_text' => ['nullable', 'string', 'max:2000'],
            'gist' => ['nullable', 'string', 'max:1500'],
        ]);

        $outline = array_values(array_filter(array_map(
            'trim',
            preg_split('/\r\n|\r|\n/', (string) ($validated['outline_text'] ?? '')) ?: []
        )));

        TitleProposal::create([
            'group_id' => $group->id,
            'created_by' => $request->user()->id,
            'title' => $validated['title'],
            'abstract' => $validated['abstract'],
            'presentation_outline' => $outline,
            'gist' => $validated['gist'] ?? null,
            'status' => 'draft',
            'is_ai_generated' => false,
        ]);

        return back()->with('status', 'Title proposal candidate added.');
    }

    public function update(Request $request, ResearchGroup $group, TitleProposal $proposal): RedirectResponse
    {
        abort_unless($request->user()->isMemberOf($group), 403);
        abort_unless($proposal->group_id === $group->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'abstract' => ['required', 'string', 'max:3000'],
            'outline_text' => ['nullable', 'string', 'max:2000'],
            'gist' => ['nullable', 'string', 'max:1500'],
        ]);

        $outline = array_values(array_filter(array_map(
            'trim',
            preg_split('/\r\n|\r|\n/', (string) ($validated['outline_text'] ?? '')) ?: []
        )));

        $proposal->update([
            'title' => $validated['title'],
            'abstract' => $validated['abstract'],
            'presentation_outline' => $outline,
            'gist' => $validated['gist'] ?? null,
        ]);

        return back()->with('status', 'Proposal details updated.');
    }

    public function destroy(Request $request, ResearchGroup $group, TitleProposal $proposal): RedirectResponse
    {
        abort_unless($request->user()->isMemberOf($group), 403);
        abort_unless($proposal->group_id === $group->id, 404);

        $proposal->delete();

        return back()->with('status', 'Title proposal removed.');
    }

    public function updateSchedule(Request $request, ResearchGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isLeaderOf($group), 403);

        $validated = $request->validate([
            'proposal_date' => ['required', 'date'],
        ]);

        $group->update(['proposal_date' => $validated['proposal_date']]);

        return back()->with('status', 'Title Proposal Defense Date scheduled.');
    }

    public function recordVerdict(Request $request, ResearchGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isLeaderOf($group) || $request->user()->isAdviserOf($group), 403);

        $validated = $request->validate([
            'verdict' => ['required', 'string', 'in:approved,approved_with_revisions,none_approved,cancel_group'],
            'proposal_id' => ['nullable', 'required_if:verdict,approved,approved_with_revisions', 'integer', 'exists:title_proposals,id'],
            'revised_title' => ['nullable', 'string', 'max:255'],
            'objectives' => ['nullable', 'string', 'max:2500'],
            'panel_feedback' => ['nullable', 'string', 'max:1500'],
        ]);

        if ($validated['verdict'] === 'cancel_group') {
            $group->update(['phase' => 'cancelled', 'is_open_for_inclusion' => false]);

            return redirect()->route('groups.show', $group)->with('status', 'Research group archived following proposal outcome.');
        }

        if ($validated['verdict'] === 'none_approved') {
            $group->titleProposals()->where('status', 'draft')->update([
                'status' => 'rejected',
                'panel_feedback' => $validated['panel_feedback'] ?? 'Panel requested a fresh set of title proposals.',
            ]);
            $group->update(['phase' => 'proposal', 'proposal_date' => now()->addDays(14)]);

            return back()->with('status', 'Outcome recorded as None Approved. Group returned to Phase 1 to prepare new proposals.');
        }

        $selected = TitleProposal::where('group_id', $group->id)->findOrFail($validated['proposal_id']);
        $finalTitle = ($validated['verdict'] === 'approved_with_revisions' && ! empty($validated['revised_title']))
            ? $validated['revised_title']
            : $selected->title;

        $group->titleProposals()->where('id', '!=', $selected->id)->update(['status' => 'rejected']);
        $selected->update([
            'title' => $finalTitle,
            'status' => $validated['verdict'],
            'panel_feedback' => $validated['panel_feedback'] ?? null,
        ]);

        $group->update([
            'title' => $finalTitle,
            'objectives' => $validated['objectives'] ?: $selected->gist,
            'phase' => 'setup',
        ]);

        return redirect()
            ->route('groups.show', $group)
            ->with('status', 'Proposal approved! Configure your Phase 3 Research Paper Format and Citation Style to enter the Workspace.');
    }

    public function completeSetup(
        Request $request,
        ResearchGroup $group,
        PaperStructureService $structure
    ): RedirectResponse {
        abort_unless($request->user()->isLeaderOf($group), 403);

        $validated = $request->validate([
            'paper_format' => ['required', 'string', 'in:imrad,thesis_5_chapter,thematic,custom'],
            'citation_style' => ['required', 'string', 'in:APA,MLA,Chicago,IEEE'],
        ]);

        $group->update([
            'paper_format' => $validated['paper_format'],
            'citation_style' => $validated['citation_style'],
            'phase' => 'active',
        ]);

        $structure->scaffoldFormat($group, $validated['paper_format'], $request->user());

        $chaptersSnapshot = $group->chapters()->get()->map(fn ($ch) => $ch->only([
            'id', 'parent_id', 'title', 'order_index', 'content_html', 'content_json', 'word_count',
        ]))->all();

        PaperVersion::create([
            'group_id' => $group->id,
            'version_label' => 'v0.1',
            'commit_message' => 'Initialized '.$group->formatLabel().' structure ('.$validated['citation_style'].')',
            'snapshot_json' => ['chapters' => $chaptersSnapshot],
            'saved_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('sheet.editor', ['group' => $group->id])
            ->with('status', 'Workspace initialized! Welcome to your Research Paper Sheet.');
    }
}

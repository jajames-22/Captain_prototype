<?php

namespace App\Http\Controllers;

use App\Models\PaperChapter;
use App\Models\PaperVersion;
use App\Models\ResearchGroup;
use App\Models\UserNotification;
use App\Models\VersionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaperVersionController extends Controller
{
    public function index(Request $request, ResearchGroup $group): View
    {
        $user = $request->user();
        $role = $user->roleInGroup($group);
        abort_unless($role !== null || $user->is_system_admin, 403);

        $group->load(['versions.author', 'versionRequests.requester', 'chapters']);

        return view('sheet.versions', [
            'group' => $group,
            'role' => $role ?? 'admin',
        ]);
    }

    public function storeSnapshot(Request $request, ResearchGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isLeaderOf($group), 403);

        $validated = $request->validate([
            'version_label' => ['nullable', 'string', 'max:50'],
            'commit_message' => ['required', 'string', 'max:255'],
        ]);

        $version = $this->createGroupSnapshot(
            $group,
            $request->user()->id,
            $validated['commit_message'],
            $validated['version_label'] ?? null
        );

        return back()->with('status', "Saved version snapshot {$version->version_label}.");
    }

    public function rollback(Request $request, ResearchGroup $group, PaperVersion $version): RedirectResponse
    {
        abort_unless($request->user()->isLeaderOf($group), 403);
        abort_unless($version->group_id === $group->id, 404);

        $snapshotChapters = $version->snapshot_json['chapters'] ?? [];
        if ($snapshotChapters === []) {
            return back()->withErrors(['version' => 'Selected version snapshot contains no chapters.']);
        }

        DB::transaction(function () use ($group, $snapshotChapters, $version, $request): void {
            $group->chapters()->delete();

            $idMap = [];
            // First pass: root chapters
            foreach ($snapshotChapters as $ch) {
                if (empty($ch['parent_id'])) {
                    $created = PaperChapter::create([
                        'group_id' => $group->id,
                        'parent_id' => null,
                        'title' => $ch['title'],
                        'order_index' => $ch['order_index'] ?? 0,
                        'content_html' => $ch['content_html'] ?? '',
                        'content_json' => $ch['content_json'] ?? [],
                        'word_count' => $ch['word_count'] ?? 0,
                        'last_edited_by' => $request->user()->id,
                    ]);
                    $idMap[$ch['id']] = $created->id;
                }
            }

            // Second pass: child subsections
            foreach ($snapshotChapters as $ch) {
                if (! empty($ch['parent_id'])) {
                    PaperChapter::create([
                        'group_id' => $group->id,
                        'parent_id' => $idMap[$ch['parent_id']] ?? null,
                        'title' => $ch['title'],
                        'order_index' => $ch['order_index'] ?? 0,
                        'content_html' => $ch['content_html'] ?? '',
                        'content_json' => $ch['content_json'] ?? [],
                        'word_count' => $ch['word_count'] ?? 0,
                        'last_edited_by' => $request->user()->id,
                    ]);
                }
            }

            $this->createGroupSnapshot(
                $group,
                $request->user()->id,
                "Rolled back manuscript state to {$version->version_label}"
            );
        });

        return redirect()
            ->route('sheet.editor', ['group' => $group->id])
            ->with('status', "Manuscript rolled back to {$version->version_label} (authorship attribution preserved).");
    }

    public function requestSave(Request $request, ResearchGroup $group): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isMemberOf($group), 403);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ]);

        VersionRequest::create([
            'group_id' => $group->id,
            'requested_by' => $user->id,
            'note' => $validated['note'],
            'status' => 'pending',
        ]);

        $leader = $group->leader();
        if ($leader && $leader->id !== $user->id) {
            UserNotification::create([
                'user_id' => $leader->id,
                'group_id' => $group->id,
                'type' => 'version_request',
                'title' => 'Save Version Request',
                'body' => "{$user->displayFirstName()} requested a version checkpoint: \"{$validated['note']}\"",
                'action_url' => route('versions.index', ['group' => $group->id], false),
            ]);
        }

        return back()->with('status', 'Save Version Request sent to your Group Leader.');
    }

    public function handleRequest(
        Request $request,
        ResearchGroup $group,
        VersionRequest $versionRequest
    ): RedirectResponse {
        abort_unless($request->user()->isLeaderOf($group), 403);
        abort_unless($versionRequest->group_id === $group->id, 404);

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approved,dismissed'],
        ]);

        $versionRequest->update([
            'status' => $validated['decision'],
            'reviewed_by' => $request->user()->id,
        ]);

        if ($validated['decision'] === 'approved') {
            $commitNote = $versionRequest->note ?: 'Approved checkpoint from '.$versionRequest->requester->displayFirstName();
            $version = $this->createGroupSnapshot($group, $request->user()->id, $commitNote);

            UserNotification::create([
                'user_id' => $versionRequest->requested_by,
                'group_id' => $group->id,
                'type' => 'version_request',
                'title' => 'Version Checkpoint Saved',
                'body' => "Group Leader saved {$version->version_label} from your request.",
                'action_url' => route('versions.index', ['group' => $group->id], false),
            ]);

            return back()->with('status', "Approved request and saved {$version->version_label}.");
        }

        return back()->with('status', 'Save Version Request dismissed.');
    }

    private function createGroupSnapshot(
        ResearchGroup $group,
        int $savedByUserId,
        string $commitMessage,
        ?string $customLabel = null
    ): PaperVersion {
        $count = $group->versions()->count();
        $label = $customLabel ?: ('v1.'.$count);

        $chaptersSnapshot = $group->chapters()->get()->map(fn (PaperChapter $ch) => [
            'id' => $ch->id,
            'parent_id' => $ch->parent_id,
            'title' => $ch->title,
            'order_index' => $ch->order_index,
            'content_html' => $ch->content_html,
            'content_json' => $ch->content_json,
            'word_count' => $ch->word_count,
        ])->all();

        return PaperVersion::create([
            'group_id' => $group->id,
            'version_label' => $label,
            'commit_message' => $commitMessage,
            'snapshot_json' => [
                'title' => $group->displayTitle(),
                'citation_style' => $group->citation_style,
                'chapters' => $chaptersSnapshot,
            ],
            'saved_by' => $savedByUserId,
        ]);
    }
}

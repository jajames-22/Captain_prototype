<?php

namespace App\Http\Controllers;

use App\Models\ChapterComment;
use App\Models\PaperChapter;
use App\Models\ResearchGroup;
use App\Services\CitationFormatterService;
use App\Services\DocxCompilerService;
use App\Services\PaperStructureService;
use App\Services\ResearchAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaperSheetController extends Controller
{
    public function draftsHub(Request $request): RedirectResponse
    {
        $user = $request->user();
        $groupId = $user->active_group_id ?: $user->memberships()->value('group_id');

        if (! $groupId) {
            return redirect()->route('groups.index')->with('status', 'Create or join a research group first to open the Paper Sheet.');
        }

        return redirect()->route('sheet.editor', ['group' => $groupId]);
    }

    public function editor(
        Request $request,
        ResearchGroup $group,
        CitationFormatterService $citations,
        PaperStructureService $structure,
        ?PaperChapter $chapter = null
    ): View|RedirectResponse {
        $user = $request->user();
        $role = $user->roleInGroup($group);
        abort_unless($role !== null || $user->is_system_admin, 403);

        if (in_array($group->phase, ['proposal', 'setup'], true) && $group->chapters()->doesntExist()) {
            return redirect()
                ->route('groups.show', $group)
                ->with('status', 'Complete your Title Proposal & Initial Setup first to unlock the Research Paper Sheet.');
        }

        $user->updateQuietly(['active_group_id' => $group->id]);

        $group->load([
            'rootChapters.children',
            'chapters.lastEditor',
            'inventoryItems',
            'versions.author',
            'versionRequests.requester',
            'users',
        ]);

        $activeChapter = $chapter && $chapter->group_id === $group->id
            ? $chapter
            : $group->rootChapters->first();

        if ($activeChapter) {
            $activeChapter->load(['comments.author', 'lastEditor']);
            $group->memberships()
                ->where('user_id', $user->id)
                ->update([
                    'last_seen_at' => now(),
                    'active_chapter_id' => $activeChapter->id,
                ]);
        }

        $rrlItems = $group->inventoryItems->where('type', 'rrl_pdf')->values();
        $figureItems = $group->inventoryItems->whereIn('type', ['figure', 'image'])->values();
        $bibliography = $citations->compileBibliography($rrlItems, $group->citation_style ?: 'APA');

        $activeCollaborators = $group->memberships()
            ->with('user')
            ->whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', now()->subMinutes(10))
            ->get();

        return view('sheet.editor', [
            'group' => $group,
            'role' => $role ?? 'admin',
            'canEdit' => in_array($role, ['leader', 'member'], true),
            'activeChapter' => $activeChapter,
            'rrlItems' => $rrlItems,
            'figureItems' => $figureItems,
            'bibliography' => $bibliography,
            'contributions' => $structure->calculateContributionBreakdown($group),
            'activeCollaborators' => $activeCollaborators,
        ]);
    }

    public function updateChapter(
        Request $request,
        ResearchGroup $group,
        PaperChapter $chapter,
        PaperStructureService $structure
    ): RedirectResponse|JsonResponse {
        $user = $request->user();
        abort_unless($user->isMemberOf($group), 403);
        abort_unless($chapter->group_id === $group->id, 404);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content_html' => ['nullable', 'string'],
        ]);

        $cleanHtml = $this->sanitizeSheetHtml((string) ($validated['content_html'] ?? ''));
        $attributedBlocks = $structure->syncAttributedBlocks($cleanHtml, $chapter->content_json, $user);
        $plainWords = str_word_count(trim(strip_tags($cleanHtml)));

        $chapter->update([
            'title' => $validated['title'] ?? $chapter->title,
            'content_html' => $cleanHtml,
            'content_json' => $attributedBlocks,
            'word_count' => $plainWords,
            'last_edited_by' => $user->id,
        ]);

        $group->memberships()
            ->where('user_id', $user->id)
            ->update([
                'last_seen_at' => now(),
                'active_chapter_id' => $chapter->id,
            ]);

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => true,
                'word_count' => $plainWords,
                'updated_at' => $chapter->updated_at?->diffForHumans(),
                'blocks' => $attributedBlocks,
            ]);
        }

        return back()->with('status', "Saved \"{$chapter->title}\" with authorship attribution.");
    }

    public function storeChapter(Request $request, ResearchGroup $group, PaperStructureService $structure): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isMemberOf($group), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:paper_chapters,id'],
        ]);

        if (! empty($validated['parent_id'])) {
            abort_unless(PaperChapter::where('group_id', $group->id)->where('id', $validated['parent_id'])->exists(), 422);
        }

        $maxOrder = (int) PaperChapter::where('group_id', $group->id)
            ->where('parent_id', $validated['parent_id'] ?? null)
            ->max('order_index');

        $initialHtml = '<p>Begin drafting '.e($validated['title']).'...</p>';
        $blocks = $structure->syncAttributedBlocks($initialHtml, [], $user);

        $newChapter = PaperChapter::create([
            'group_id' => $group->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'title' => $validated['title'],
            'order_index' => $maxOrder + 1,
            'content_html' => $initialHtml,
            'content_json' => $blocks,
            'word_count' => str_word_count(strip_tags($initialHtml)),
            'last_edited_by' => $user->id,
        ]);

        return redirect()
            ->route('sheet.editor', ['group' => $group->id, 'chapter' => $newChapter->id])
            ->with('status', 'New section added to manuscript navigator.');
    }

    public function reorderChapter(Request $request, ResearchGroup $group, PaperChapter $chapter): RedirectResponse
    {
        abort_unless($request->user()->isMemberOf($group), 403);
        abort_unless($chapter->group_id === $group->id, 404);

        $validated = $request->validate([
            'direction' => ['required', 'string', 'in:up,down'],
        ]);

        $siblings = PaperChapter::where('group_id', $group->id)
            ->where('parent_id', $chapter->parent_id)
            ->orderBy('order_index')
            ->orderBy('id')
            ->get()
            ->values();

        $currentIndex = $siblings->search(fn (PaperChapter $item) => $item->id === $chapter->id);
        if ($currentIndex === false) {
            return back();
        }

        $swapIndex = $validated['direction'] === 'up' ? $currentIndex - 1 : $currentIndex + 1;
        if (isset($siblings[$swapIndex])) {
            $target = $siblings[$swapIndex];
            $siblings[$currentIndex] = $target;
            $siblings[$swapIndex] = $chapter;

            foreach ($siblings as $idx => $item) {
                $item->update(['order_index' => $idx]);
            }
        }

        return back()->with('status', 'Chapter structure reordered.');
    }

    public function destroyChapter(Request $request, ResearchGroup $group, PaperChapter $chapter): RedirectResponse
    {
        abort_unless($request->user()->isMemberOf($group), 403);
        abort_unless($chapter->group_id === $group->id, 404);

        if ($group->chapters()->count() <= 1) {
            return back()->withErrors(['chapter' => 'The manuscript must retain at least one section.']);
        }

        $chapter->delete();

        return redirect()->route('sheet.editor', ['group' => $group->id])->with('status', 'Section deleted.');
    }

    public function presence(Request $request, ResearchGroup $group): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->roleInGroup($group) !== null || $user->is_system_admin, 403);

        $chapterId = $request->integer('chapter_id') ?: null;
        $group->memberships()
            ->where('user_id', $user->id)
            ->update([
                'last_seen_at' => now(),
                'active_chapter_id' => $chapterId,
            ]);

        $collaborators = $group->memberships()
            ->with(['user', 'activeChapter'])
            ->whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', now()->subMinutes(10))
            ->get()
            ->map(fn ($m) => [
                'user_id' => $m->user_id,
                'name' => $m->user->displayFirstName(),
                'initials' => $m->user->initials(),
                'role' => $m->role,
                'chapter_title' => $m->activeChapter?->title,
            ]);

        $chapterMeta = $chapterId ? PaperChapter::where('group_id', $group->id)->find($chapterId) : null;

        return response()->json([
            'collaborators' => $collaborators,
            'chapter_updated_at' => $chapterMeta?->updated_at?->toIso8601String(),
            'last_editor' => $chapterMeta?->lastEditor?->displayFirstName(),
        ]);
    }

    public function storeComment(Request $request, ResearchGroup $group, PaperChapter $chapter): RedirectResponse
    {
        $user = $request->user();
        $role = $user->roleInGroup($group);
        abort_unless($role !== null, 403);
        abort_unless($chapter->group_id === $group->id, 404);

        $validated = $request->validate([
            'type' => ['nullable', 'string', 'in:comment,suggestion,adviser_review'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        ChapterComment::create([
            'chapter_id' => $chapter->id,
            'user_id' => $user->id,
            'type' => $role === 'adviser' ? 'adviser_review' : ($validated['type'] ?? 'comment'),
            'excerpt' => $validated['excerpt'] ?? null,
            'body' => $validated['body'],
        ]);

        return back()->with('status', 'Review comment posted on section.');
    }

    public function resolveComment(Request $request, ResearchGroup $group, ChapterComment $comment): RedirectResponse
    {
        abort_unless($request->user()->roleInGroup($group) !== null, 403);
        abort_unless($comment->chapter->group_id === $group->id, 404);

        $comment->update(['is_resolved' => ! $comment->is_resolved]);

        return back()->with('status', 'Comment resolution state updated.');
    }

    public function askAi(Request $request, ResearchGroup $group, ResearchAiService $ai): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->roleInGroup($group) !== null, 403);

        $validated = $request->validate([
            'mode' => ['required', 'string', 'in:polish,paraphrase,summarize,expand,consistency,qa'],
            'input_text' => ['nullable', 'string', 'max:5000'],
            'chapter_id' => ['nullable', 'integer'],
        ]);

        $chapter = ! empty($validated['chapter_id'])
            ? PaperChapter::where('group_id', $group->id)->find($validated['chapter_id'])
            : null;

        $result = $ai->assistWorkspace(
            $group,
            $validated['mode'],
            (string) ($validated['input_text'] ?? ''),
            $chapter
        );

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return back()->with('ai_result', $result);
    }

    public function exportDocx(
        Request $request,
        ResearchGroup $group,
        DocxCompilerService $compiler
    ): BinaryFileResponse {
        abort_unless($request->user()->roleInGroup($group) !== null || $request->user()->is_system_admin, 403);

        $tempPath = $compiler->compileToTempFile($group);
        $slug = Str::slug($group->displayTitle()) ?: 'captain-manuscript';

        return response()
            ->download($tempPath, "{$slug}.docx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])
            ->deleteFileAfterSend(true);
    }

    private function sanitizeSheetHtml(string $html): string
    {
        $withoutScripts = preg_replace('/<(script|style|iframe|object|embed|form)[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        $allowed = '<p><br><b><strong><i><em><u><h1><h2><h3><h4><ul><ol><li><blockquote><table><thead><tbody><tr><th><td><caption><figure><figcaption><img><span><a>';
        $stripped = strip_tags($withoutScripts, $allowed);

        // Strip inline event handlers and javascript: URIs
        $stripped = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $stripped) ?? $stripped;

        return preg_replace('/(href|src)\s*=\s*([\'"]?)\s*javascript:[^\'">\s]*\2/i', '$1="#"', $stripped) ?? $stripped;
    }
}

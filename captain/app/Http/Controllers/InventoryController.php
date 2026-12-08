<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\ResearchGroup;
use App\Services\CitationFormatterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function libraryHub(Request $request): RedirectResponse
    {
        $user = $request->user();
        $groupId = $user->active_group_id ?: $user->memberships()->value('group_id');

        if (! $groupId) {
            return redirect()->route('groups.index')->with('status', 'Create or join a research group first to access the Research Library.');
        }

        return redirect()->route('inventory.index', ['group' => $groupId]);
    }

    public function index(
        Request $request,
        ResearchGroup $group,
        CitationFormatterService $citations
    ): View {
        $user = $request->user();
        $role = $user->roleInGroup($group);
        abort_unless($role !== null || $user->is_system_admin, 403);

        $user->updateQuietly(['active_group_id' => $group->id]);

        $filterType = $request->query('type');
        $itemsQuery = $group->inventoryItems()->with('uploader');
        if (in_array($filterType, ['rrl_pdf', 'figure', 'image', 'media'], true)) {
            $itemsQuery->where('type', $filterType);
        }
        $items = $itemsQuery->get();

        $rrlItems = $group->inventoryItems()->where('type', 'rrl_pdf')->get();
        $compiledCitations = collect($citations->compileBibliography($rrlItems, $group->citation_style ?: 'APA'))
            ->keyBy('id');

        return view('inventory.index', [
            'group' => $group,
            'role' => $role ?? 'admin',
            'canUpload' => in_array($role, ['leader', 'member'], true),
            'items' => $items,
            'filterType' => $filterType,
            'compiledCitations' => $compiledCitations,
        ]);
    }

    public function store(Request $request, ResearchGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isMemberOf($group), 403);

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:rrl_pdf,figure,image,media'],
            'title' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:1000'],
            'figure_number' => ['nullable', 'string', 'max:32'],
            'asset_file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp,gif,mp4,mp3,wav,csv', 'max:15360'],
            'authors' => ['nullable', 'required_if:type,rrl_pdf', 'string', 'max:255'],
            'year' => ['nullable', 'required_if:type,rrl_pdf', 'string', 'max:16'],
            'journal' => ['nullable', 'string', 'max:255'],
            'volume' => ['nullable', 'string', 'max:32'],
            'issue' => ['nullable', 'string', 'max:32'],
            'pages' => ['nullable', 'string', 'max:64'],
            'doi' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:500'],
            'summary' => ['nullable', 'string', 'max:1500'],
        ]);

        $filePath = null;
        $fileName = null;
        $mimeType = null;
        $fileSize = null;

        if ($request->hasFile('asset_file')) {
            $uploaded = $request->file('asset_file');
            $stored = $uploaded->store("inventory/group_{$group->id}", 'public');
            $filePath = '/storage/'.$stored;
            $fileName = $uploaded->getClientOriginalName();
            $mimeType = $uploaded->getClientMimeType();
            $fileSize = $uploaded->getSize();
        }

        $figureNumber = $validated['figure_number'] ?? null;
        if (in_array($validated['type'], ['figure', 'image'], true) && empty($figureNumber)) {
            $nextFig = $group->inventoryItems()->whereIn('type', ['figure', 'image'])->count() + 1;
            $figureNumber = "Figure 1.{$nextFig}";
        }

        $citationMeta = $validated['type'] === 'rrl_pdf' ? [
            'authors' => $validated['authors'] ?? 'Unknown Author',
            'year' => $validated['year'] ?? date('Y'),
            'journal' => $validated['journal'] ?? null,
            'volume' => $validated['volume'] ?? null,
            'issue' => $validated['issue'] ?? null,
            'pages' => $validated['pages'] ?? null,
            'doi' => $validated['doi'] ?? null,
            'url' => $validated['url'] ?? null,
            'summary' => $validated['summary'] ?? null,
        ] : null;

        InventoryItem::create([
            'group_id' => $group->id,
            'type' => $validated['type'],
            'file_path' => $filePath,
            'file_name' => $fileName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'figure_number' => $figureNumber,
            'citation_metadata_json' => $citationMeta,
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Asset added to the United Research Inventory.');
    }

    public function destroy(Request $request, ResearchGroup $group, InventoryItem $item): RedirectResponse
    {
        abort_unless($request->user()->isMemberOf($group), 403);
        abort_unless($item->group_id === $group->id, 404);

        $item->delete();

        return back()->with('status', 'Inventory item removed.');
    }
}

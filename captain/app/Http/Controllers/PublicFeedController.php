<?php

namespace App\Http\Controllers;

use App\Models\PublicPublication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicFeedController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $verifiedOnly = $request->boolean('verified');

        $query = PublicPublication::query()
            ->with(['group', 'adviser', 'verifier'])
            ->orderByDesc('is_verified')
            ->orderByDesc('adviser_confirmed_at')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('published_title', 'like', "%{$search}%")
                    ->orWhere('abstract', 'like', "%{$search}%");
            });
        }

        if ($verifiedOnly) {
            $query->where('is_verified', true);
        }

        return view('explore.index', [
            'publications' => $query->paginate(10)->withQueryString(),
            'search' => $search,
            'verifiedOnly' => $verifiedOnly,
        ]);
    }

    public function show(PublicPublication $publication): View
    {
        $publication->increment('views_count');
        $publication->load(['group.rootChapters.children', 'group.inventoryItems', 'adviser', 'verifier']);

        return view('explore.show', [
            'publication' => $publication,
        ]);
    }

    public function verifyPublication(Request $request, PublicPublication $publication): RedirectResponse
    {
        abort_unless($request->user()->is_system_admin, 403);

        $validated = $request->validate([
            'google_scholar' => ['nullable', 'url', 'max:500'],
            'researchgate' => ['nullable', 'url', 'max:500'],
            'institutional_repo' => ['nullable', 'url', 'max:500'],
            'doi' => ['nullable', 'string', 'max:255'],
            'revoke' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('revoke')) {
            $publication->update([
                'is_verified' => false,
                'verified_by_admin' => null,
                'verified_at' => null,
            ]);

            return back()->with('status', 'System Admin Verification Tag revoked.');
        }

        $publication->update([
            'is_verified' => true,
            'verified_by_admin' => $request->user()->id,
            'verified_at' => now(),
            'external_links_json' => array_filter([
                'google_scholar' => $validated['google_scholar'] ?? null,
                'researchgate' => $validated['researchgate'] ?? null,
                'institutional_repo' => $validated['institutional_repo'] ?? null,
                'doi' => $validated['doi'] ?? null,
            ]),
        ]);

        return back()->with('status', 'Official System Admin Verified Tag issued!');
    }
}

<x-layouts.app :title="$publication->published_title.' — Explore'">
    <div class="mx-auto max-w-4xl space-y-5">
        <a href="{{ route('explore.index') }}" class="inline-block text-xs font-bold text-[#43189E] hover:underline">← Back to Public Research Feed</a>

        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-2xs">
            <div class="flex flex-wrap items-center gap-2">
                @if ($publication->is_verified)
                    <span class="rounded-md bg-emerald-100 px-2.5 py-1 text-xs font-extrabold text-emerald-800">
                        ✓ Official System Admin Verified Tag (Externally Indexed)
                    </span>
                @else
                    <span class="rounded-md bg-purple-50 px-2.5 py-1 text-xs font-bold text-[#43189E]">
                        Adviser Confirmed Publication
                    </span>
                @endif
                @if ($publication->defense_grade)
                    <span class="rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">{{ $publication->defense_grade }}</span>
                @endif
            </div>

            <h1 class="mt-3 text-2xl font-extrabold text-gray-900">{{ $publication->published_title }}</h1>

            <div class="mt-2 text-xs text-gray-600">
                <div><strong>Authors:</strong> {{ collect($publication->authors_snapshot_json ?? [])->pluck('name')->implode(', ') }}</div>
                @if ($publication->adviser)
                    <div class="mt-0.5"><strong>Confirmed by Adviser:</strong> {{ $publication->adviser->name }} ({{ $publication->adviser_confirmed_at?->format('M d, Y') }})</div>
                @endif
                @if ($publication->adviser_remarks)
                    <div class="mt-1 italic text-gray-500">"{{ $publication->adviser_remarks }}"</div>
                @endif
            </div>

            <div class="mt-5 border-t border-gray-100 pt-4">
                <h2 class="text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">Abstract</h2>
                <p class="mt-2 font-serif text-sm leading-relaxed text-gray-800">{{ $publication->abstract }}</p>
            </div>

            @if (!empty($publication->external_links_json))
                <div class="mt-5 rounded-md border border-emerald-200 bg-emerald-50/50 p-3.5 text-xs">
                    <div class="font-extrabold text-emerald-900">Verified External Repository Indexing</div>
                    <div class="mt-2 flex flex-wrap gap-3">
                        @foreach ($publication->external_links_json as $label => $link)
                            <a href="{{ str_starts_with($link, 'http') ? $link : 'https://doi.org/'.$link }}" target="_blank" class="font-bold text-[#43189E] underline">
                                {{ strtoupper(str_replace('_', ' ', $label)) }}: {{ $link }} ↗
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- System Admin External Publication Verification Panel --}}
        @if (auth()->user()->is_system_admin)
            <div class="rounded-lg border-2 border-emerald-300 bg-emerald-50/40 p-4">
                <h2 class="text-sm font-extrabold text-emerald-900">System Admin — External Indexing Verification</h2>
                <p class="mt-0.5 text-xs text-gray-600">Confirm external indexing (Google Scholar, ResearchGate, Institutional Repository, or DOI) to issue the official System Admin Verified Tag.</p>

                <form method="POST" action="{{ route('explore.verify', $publication) }}" class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    @csrf
                    <input type="url" name="google_scholar" value="{{ $publication->external_links_json['google_scholar'] ?? '' }}" placeholder="Google Scholar URL" class="rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                    <input type="url" name="researchgate" value="{{ $publication->external_links_json['researchgate'] ?? '' }}" placeholder="ResearchGate URL" class="rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                    <input type="url" name="institutional_repo" value="{{ $publication->external_links_json['institutional_repo'] ?? '' }}" placeholder="Institutional Repository URL" class="rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                    <input type="text" name="doi" value="{{ $publication->external_links_json['doi'] ?? '' }}" placeholder="DOI (e.g., 10.5281/zenodo.12345)" class="rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                    <div class="flex items-center gap-2 sm:col-span-2">
                        <button type="submit" class="cursor-pointer rounded-md bg-emerald-600 px-4 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">
                            ✓ Issue / Update System Admin Verified Tag
                        </button>
                        @if ($publication->is_verified)
                            <button type="submit" name="revoke" value="1" class="cursor-pointer rounded-md border border-rose-300 bg-white px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-50">
                                Revoke Tag
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-layouts.app>


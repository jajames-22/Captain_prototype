<x-layouts.app title="Explore Public Research Feed — Captain">
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#3B1E77]">Explore — Public Research Feed</h1>
                <p class="text-xs text-gray-600">Adviser-confirmed theses and externally indexed studies verified by Captain System Administrators.</p>
            </div>

            <form method="GET" action="{{ route('explore.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search title or abstract..." class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs focus:border-[#6D28D9] focus:outline-none">
                <label class="flex items-center gap-1.5 rounded-md border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700">
                    <input type="checkbox" name="verified" value="1" @checked($verifiedOnly) onchange="this.form.submit()">
                    <span>✓ System Admin Verified Only</span>
                </label>
                <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#351280]">Filter</button>
            </form>
        </div>

        <div class="space-y-3.5">
            @forelse ($publications as $pub)
                <div class="rounded-lg border {{ $pub->is_verified ? 'border-emerald-200 bg-white' : 'border-gray-200 bg-white' }} p-4 shadow-2xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($pub->is_verified)
                                <span class="inline-flex items-center gap-1 rounded-md bg-emerald-100 px-2.5 py-0.5 text-[11px] font-extrabold text-emerald-800">
                                    ✓ System Admin Verified Tag
                                </span>
                            @else
                                <span class="rounded-md bg-purple-50 px-2 py-0.5 text-[11px] font-bold text-[#43189E]">
                                    Adviser Confirmed
                                </span>
                            @endif
                            <span class="text-xs text-gray-500">{{ $pub->group?->department ?? $pub->group?->subject }}</span>
                        </div>
                        <span class="text-[11px] text-gray-400">{{ $pub->adviser_confirmed_at?->format('M d, Y') }} • {{ $pub->views_count }} views</span>
                    </div>

                    <h2 class="mt-2 text-base font-extrabold text-gray-900">
                        <a href="{{ route('explore.show', $pub) }}" class="hover:text-[#6D28D9]">{{ $pub->published_title }}</a>
                    </h2>

                    <p class="mt-1 text-xs font-semibold text-gray-600">
                        Authors: {{ collect($pub->authors_snapshot_json ?? [])->pluck('name')->implode(', ') }}
                        @if ($pub->adviser)
                            • Adviser: {{ $pub->adviser->name }}
                        @endif
                    </p>

                    <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-gray-700">{{ $pub->abstract }}</p>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-2.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach ($pub->keywords ?? [] as $kw)
                                <span class="rounded-sm bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-600">#{{ $kw }}</span>
                            @endforeach
                        </div>
                        <a href="{{ route('explore.show', $pub) }}" class="text-xs font-bold text-[#43189E] hover:underline">Read Archive & Indexing Links →</a>
                    </div>
                </div>
            @empty
                <div class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center text-xs text-gray-500">
                    No published works match your filter yet.
                </div>
            @endforelse
        </div>

        <div>{{ $publications->links() }}</div>
    </div>
</x-layouts.app>


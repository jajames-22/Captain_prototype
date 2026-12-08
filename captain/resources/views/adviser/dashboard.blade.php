<x-layouts.app title="Adviser Monitoring Dashboard — Captain">
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#3B1E77]">Adviser Monitoring & Defense Evaluation Dashboard</h1>
                <p class="text-xs text-gray-600">Unified supervision view of all assigned research groups, authorship breakdowns, version snapshots, and final defense confirmations.</p>
            </div>
        </div>

        <div class="space-y-4">
            @forelse ($advisedGroups as $group)
                <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-2xs">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-md bg-[#43189E] px-2 py-0.5 text-[11px] font-bold text-white">{{ $group->phaseLabel() }}</span>
                                <span class="text-xs text-gray-500">{{ $group->subject }} • {{ $group->department }}</span>
                            </div>
                            <h2 class="mt-1.5 text-base font-extrabold text-gray-900">{{ $group->displayTitle() }}</h2>
                            <p class="mt-0.5 text-xs text-gray-500">
                                Researchers: {{ $group->researchers->pluck('name')->implode(', ') }}
                                @if ($group->proposal_date)
                                    • Proposal Date: <strong>{{ $group->proposal_date->format('M d, Y') }}</strong>
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('groups.show', $group) }}" class="rounded-md border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">Lifecycle</a>
                            @if ($group->chapters->isNotEmpty())
                                <a href="{{ route('sheet.editor', $group) }}" class="rounded-md bg-[#6D28D9] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#5B21B6]">Review Paper Sheet →</a>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
                        {{-- Progress & Recent Snapshots --}}
                        <div>
                            <div class="mb-1 flex justify-between text-xs font-bold text-[#3B1E77]">
                                <span>Manuscript Completion</span>
                                <span>{{ $group->computed_progress }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200">
                                <div class="h-full rounded-full bg-[#43189E]" style="width: {{ $group->computed_progress }}%;"></div>
                            </div>
                            <div class="mt-3 text-[11px] font-bold text-gray-500 uppercase">Recent Version Snapshots</div>
                            <div class="mt-1 space-y-1 text-xs">
                                @forelse ($group->versions->take(3) as $ver)
                                    <div class="flex justify-between text-gray-700">
                                        <span><strong>{{ $ver->version_label }}</strong> — {{ \Illuminate\Support\Str::limit($ver->commit_message, 28) }}</span>
                                        <span class="text-[11px] text-gray-400">{{ $ver->created_at?->format('M d') }}</span>
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-400">No snapshots saved yet.</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- Authorship Breakdown --}}
                        <div>
                            <div class="mb-1.5 text-[11px] font-bold text-gray-500 uppercase">Member Contribution Breakdown</div>
                            <div class="space-y-1.5">
                                @forelse ($group->contributions as $c)
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-medium text-gray-800">{{ $c['name'] }}</span>
                                        <span class="font-bold text-[#43189E]">{{ $c['percentage'] }}% ({{ $c['words'] }}w)</span>
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-400">No drafted chapters yet.</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- Confirm Final Defense Evaluation --}}
                        <div class="rounded-md border border-purple-100 bg-[#F5F3FF] p-3">
                            @if ($group->publication)
                                <div class="text-xs font-extrabold text-emerald-800">✓ Final Evaluation Confirmed</div>
                                <p class="mt-1 text-xs text-gray-700">Published on Explore ({{ $group->publication->defense_grade }}).</p>
                                <a href="{{ route('explore.show', $group->publication) }}" class="mt-2 inline-block text-xs font-bold text-[#43189E] underline">Open Public Entry →</a>
                            @else
                                <details>
                                    <summary class="cursor-pointer text-xs font-extrabold text-[#3B1E77]">🎓 Confirm Final Defense & Publish to Explore</summary>
                                    <form method="POST" action="{{ route('groups.confirm_defense', $group) }}" class="mt-2.5 space-y-2">
                                        @csrf
                                        <input type="text" name="published_title" value="{{ $group->displayTitle() }}" required class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1 text-xs font-semibold">
                                        <textarea name="abstract" rows="3" required placeholder="Approved Public Abstract..." class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1 text-xs">{{ strip_tags((string) $group->chapters->first()?->content_html) }}</textarea>
                                        <input type="text" name="keywords_text" placeholder="Keywords (comma-separated)" class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1 text-xs">
                                        <input type="text" name="defense_grade" value="Passed with Distinction" placeholder="Defense Rating / Grade" class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1 text-xs">
                                        <input type="text" name="adviser_remarks" required placeholder="Official Adviser Evaluation Remarks *" class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1 text-xs">
                                        <button type="submit" class="w-full cursor-pointer rounded-md bg-emerald-600 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">
                                            Confirm Evaluation & Publish
                                        </button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center text-xs text-gray-500">
                    No research groups are currently assigned to you as Adviser. Group Leaders can assign you via Group Settings using your email (<code>{{ auth()->user()->email }}</code>).
                </div>
            @endforelse
        </div>
    </div>
</x-layouts.app>


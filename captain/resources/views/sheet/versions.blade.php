<x-layouts.app :title="$group->displayTitle().' — Version History'" :activeGroup="$group">
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#3B1E77]">GitHub-Style Version History & Checkpoints</h1>
                <p class="text-xs text-gray-600">{{ $group->displayTitle() }}</p>
            </div>
            <a href="{{ route('sheet.editor', $group) }}" class="rounded-md bg-[#43189E] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#351280]">
                ← Return to Paper Sheet
            </a>
        </div>

        {{-- Save Snapshot / Member Request Bar --}}
        @if ($role === 'leader')
            <div class="rounded-lg border border-purple-200 bg-[#F5F3FF] p-4">
                <h2 class="mb-2 text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">Save New Version Snapshot</h2>
                <form method="POST" action="{{ route('versions.store', $group) }}" class="flex flex-wrap gap-2">
                    @csrf
                    <input type="text" name="version_label" placeholder="v1.{{ $group->versions->count() }}" class="w-28 rounded-md border border-purple-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                    <input type="text" name="commit_message" required placeholder="Commit summary (e.g., Added methodology sampling table & APA citations)" class="min-w-60 flex-1 rounded-md border border-purple-300 bg-white px-3 py-1.5 text-xs">
                    <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-4 py-1.5 text-xs font-bold text-white hover:bg-[#351280]">Save Snapshot</button>
                </form>
            </div>
        @elseif ($role === 'member')
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                <h2 class="mb-2 text-xs font-extrabold tracking-wider text-amber-900 uppercase">Request Save Version (Member Checkpoint Request)</h2>
                <form method="POST" action="{{ route('versions.request', $group) }}" class="flex flex-wrap gap-2">
                    @csrf
                    <input type="text" name="note" required placeholder="Describe completed edits for the Group Leader to review and snapshot..." class="min-w-60 flex-1 rounded-md border border-amber-300 bg-white px-3 py-1.5 text-xs">
                    <button type="submit" class="cursor-pointer rounded-md bg-amber-600 px-4 py-1.5 text-xs font-bold text-white hover:bg-amber-700">Request Save Version</button>
                </form>
            </div>
        @endif

        {{-- Pending Member Save Version Requests --}}
        @php
            $pendingVerReqs = $group->versionRequests->where('status', 'pending');
        @endphp
        @if ($pendingVerReqs->isNotEmpty())
            <div class="rounded-lg border border-amber-200 bg-white p-4">
                <h2 class="mb-2.5 text-sm font-extrabold text-amber-900">Pending Save Version Requests ({{ $pendingVerReqs->count() }})</h2>
                <div class="space-y-2">
                    @foreach ($pendingVerReqs as $vReq)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-amber-200 bg-amber-50/50 p-3 text-xs">
                            <div>
                                <span class="font-bold text-gray-900">{{ $vReq->requester->name }}</span>
                                <span class="ml-1 text-gray-500">• {{ $vReq->created_at?->diffForHumans() }}</span>
                                <p class="mt-0.5 text-gray-700">"{{ $vReq->note }}"</p>
                            </div>
                            @if ($role === 'leader')
                                <div class="flex items-center gap-1.5">
                                    <form method="POST" action="{{ route('versions.handle_request', [$group, $vReq]) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="approved">
                                        <button type="submit" class="cursor-pointer rounded-md bg-emerald-600 px-3 py-1 font-bold text-white hover:bg-emerald-700">Approve & Save Snapshot</button>
                                    </form>
                                    <form method="POST" action="{{ route('versions.handle_request', [$group, $vReq]) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="dismissed">
                                        <button type="submit" class="cursor-pointer rounded-md border border-gray-300 bg-white px-2.5 py-1 font-semibold text-gray-700">Dismiss</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Commit History Timeline --}}
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <h2 class="mb-3 text-sm font-extrabold text-[#3B1E77]">Saved Manuscript Snapshots ({{ $group->versions->count() }})</h2>
            <div class="divide-y divide-gray-100">
                @forelse ($group->versions as $ver)
                    <div class="py-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="rounded-md bg-[#EDE9FE] px-2 py-0.5 font-mono text-xs font-extrabold text-[#43189E]">{{ $ver->version_label }}</span>
                                <span class="text-sm font-bold text-gray-900">{{ $ver->commit_message }}</span>
                            </div>

                            <div class="flex items-center gap-2 text-xs">
                                <span class="text-gray-500">by <strong>{{ $ver->author->name }}</strong> • {{ $ver->created_at?->format('M d, Y h:i A') }}</span>
                                @if ($role === 'leader')
                                    <form method="POST" action="{{ route('versions.rollback', [$group, $ver]) }}" onsubmit="return confirm('Roll back the entire Paper Sheet to {{ $ver->version_label }}?');">
                                        @csrf
                                        <button type="submit" class="cursor-pointer rounded-md border border-purple-200 bg-purple-50 px-2.5 py-1 font-bold text-[#43189E] hover:bg-purple-100">
                                            ↺ Roll Back
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <details class="mt-2">
                            <summary class="cursor-pointer text-xs font-semibold text-gray-500 hover:text-[#43189E]">
                                Inspect Snapshot Sections ({{ count($ver->snapshot_json['chapters'] ?? []) }} chapters)
                            </summary>
                            <div class="mt-2 space-y-1.5 rounded-md border border-gray-100 bg-gray-50 p-3 text-xs">
                                @foreach ($ver->snapshot_json['chapters'] ?? [] as $snapCh)
                                    <div>
                                        <span class="font-bold text-gray-800">{{ $snapCh['title'] }}</span>
                                        <span class="text-gray-400">({{ $snapCh['word_count'] ?? 0 }} words)</span>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    </div>
                @empty
                    <p class="py-4 text-center text-xs text-gray-500">No version checkpoints saved yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>


<x-layouts.app :title="$group->displayTitle().' — Peer & Adviser Reviews'" :activeGroup="$group">
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#3B1E77]">Peer Reviews, Chapter Feedback & Defense Readiness</h1>
                <p class="text-xs text-gray-600">{{ $group->displayTitle() }} • Assigned Adviser: <strong>{{ $group->advisers->first()?->name ?? 'None assigned yet' }}</strong></p>
            </div>
            <a href="{{ route('sheet.editor', $group) }}" class="rounded-md bg-[#43189E] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#351280]">Open Paper Sheet →</a>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <h2 class="mb-3 text-sm font-extrabold text-[#3B1E77]">Section Comments & Adviser Suggestions</h2>
                    @php
                        $allComments = $group->chapters->flatMap(fn ($ch) => $ch->comments->map(fn ($c) => ['chapter' => $ch, 'comment' => $c]));
                    @endphp
                    <div class="space-y-2.5">
                        @forelse ($allComments as $entry)
                            @php
                                $ch = $entry['chapter'];
                                $c = $entry['comment'];
                            @endphp
                            <div class="rounded-md border {{ $c->is_resolved ? 'border-gray-100 bg-gray-50 opacity-70' : 'border-purple-200 bg-[#F5F3FF]/60' }} p-3 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="font-bold text-gray-900">{{ $c->author->name }}</span>
                                        <span class="ml-1 rounded-sm bg-purple-100 px-1.5 py-0.5 text-[10px] font-bold text-[#43189E] uppercase">{{ str_replace('_', ' ', $c->type) }}</span>
                                        <a href="{{ route('sheet.editor', ['group' => $group->id, 'chapter' => $ch->id]) }}" class="ml-1 font-semibold text-[#6D28D9] hover:underline">on {{ $ch->title }}</a>
                                    </div>
                                    <form method="POST" action="{{ route('sheet.comments.resolve', [$group, $c]) }}">
                                        @csrf
                                        <button type="submit" class="cursor-pointer rounded-sm border border-gray-200 bg-white px-2 py-0.5 text-[10px] font-bold text-gray-700">
                                            {{ $c->is_resolved ? 'Reopen' : '✓ Resolve' }}
                                        </button>
                                    </form>
                                </div>
                                <p class="mt-1 text-gray-700">{{ $c->body }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500">No review comments recorded across chapters yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <h2 class="mb-2.5 text-sm font-extrabold text-[#3B1E77]">Transparent Contribution Tracking</h2>
                    <div class="space-y-2.5">
                        @forelse ($contributions as $cStat)
                            <div>
                                <div class="flex justify-between text-xs">
                                    <span class="font-semibold text-gray-800">{{ $cStat['name'] }}</span>
                                    <span class="font-bold text-[#43189E]">{{ $cStat['percentage'] }}% ({{ $cStat['blocks'] }} blocks)</span>
                                </div>
                                <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-gray-100">
                                    <div class="h-full rounded-full bg-[#6D28D9]" style="width: {{ $cStat['percentage'] }}%;"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500">No attributed blocks yet.</p>
                        @endforelse
                    </div>
                </div>

                @if ($group->publication)
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-xs">
                        <div class="font-extrabold text-emerald-900">✓ Final Defense Confirmed</div>
                        <p class="mt-1 text-emerald-800">Grade/Outcome: <strong>{{ $group->publication->defense_grade }}</strong></p>
                        <a href="{{ route('explore.show', $group->publication) }}" class="mt-2 inline-block font-bold text-emerald-900 underline">View on Public Research Feed →</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>


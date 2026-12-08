<x-layouts.app :title="$group->displayTitle().' — Group Discussions'" :activeGroup="$group">
    <div class="mx-auto max-w-6xl">
        <div class="grid h-[calc(100vh-7.5rem)] grid-cols-1 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-2xs lg:grid-cols-12">
            {{-- Channels Sidebar --}}
            <div class="flex flex-col border-b border-gray-200 bg-gray-50 p-3 lg:col-span-3 lg:border-r lg:border-b-0">
                <div class="mb-2 text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">Group Channels</div>
                <div class="flex-1 space-y-1 overflow-y-auto">
                    @foreach ($channels as $ch)
                        <a
                            href="{{ route('chat.index', ['group' => $group->id, 'channel' => $ch->id]) }}"
                            class="block rounded-md px-2.5 py-2 text-xs font-semibold transition {{ $activeChannel && $activeChannel->id === $ch->id ? 'bg-[#43189E] text-white' : 'text-gray-700 hover:bg-purple-100/60' }}"
                        >
                            <div># {{ $ch->name }}</div>
                            @if ($ch->description)
                                <div class="truncate text-[10px] {{ $activeChannel && $activeChannel->id === $ch->id ? 'text-purple-200' : 'text-gray-400' }}">{{ $ch->description }}</div>
                            @endif
                        </a>
                    @endforeach
                </div>

                @if (in_array($role, ['leader', 'member'], true))
                    <form method="POST" action="{{ route('chat.channels.store', $group) }}" class="mt-3 space-y-1.5 border-t border-gray-200 pt-2.5">
                        @csrf
                        <input type="text" name="name" required placeholder="New channel (e.g., survey-ops)" class="w-full rounded-md border border-gray-300 bg-white px-2 py-1 text-xs">
                        <button type="submit" class="w-full cursor-pointer rounded-md bg-[#6D28D9] py-1 text-xs font-bold text-white hover:bg-[#5B21B6]">+ Create Channel</button>
                    </form>
                @endif
            </div>

            {{-- Live Channel Stream --}}
            <div class="flex flex-col lg:col-span-6">
                @if ($activeChannel)
                    <div class="border-b border-gray-200 px-4 py-2.5">
                        <div class="text-sm font-extrabold text-[#3B1E77]"># {{ $activeChannel->name }}</div>
                        <div class="text-[11px] text-gray-500">{{ $activeChannel->description ?? 'Team research discussion channel' }}</div>
                    </div>

                    <div id="chat-messages-box" class="flex-1 space-y-3 overflow-y-auto p-4">
                        @forelse ($messages as $msg)
                            <div class="flex items-start gap-2.5" data-message-id="{{ $msg->id }}">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#EDE9FE] text-[11px] font-extrabold text-[#3B1E77]">
                                    {{ $msg->sender->initials() }}
                                </span>
                                <div class="min-w-0 flex-1 rounded-lg border border-gray-100 bg-gray-50 px-3 py-2 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-gray-900">{{ $msg->sender->name }}</span>
                                        <span class="text-[10px] text-gray-400">{{ $msg->created_at?->format('h:i A') }}</span>
                                    </div>
                                    <p class="mt-0.5 whitespace-pre-line text-gray-700">{{ $msg->content }}</p>
                                </div>
                            </div>
                        @empty
                            <p id="empty-chat-hint" class="py-8 text-center text-xs text-gray-400">Start the conversation in #{{ $activeChannel->name }}!</p>
                        @endforelse
                    </div>

                    <form id="chat-send-form" method="POST" action="{{ route('chat.messages.store', [$group, $activeChannel]) }}" class="flex gap-2 border-t border-gray-200 p-3">
                        @csrf
                        <input
                            type="text"
                            id="chat-input"
                            name="content"
                            required
                            placeholder="Message #{{ $activeChannel->name }} (mention @chapter or RRL notes)..."
                            class="flex-1 rounded-md border border-gray-300 px-3 py-2 text-xs focus:border-[#6D28D9] focus:outline-none"
                        >
                        <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-4 py-2 text-xs font-bold text-white hover:bg-[#351280]">Send</button>
                    </form>
                @endif
            </div>

            {{-- Right Panel: Active Group Tasks Quick-View --}}
            <div class="hidden flex-col border-l border-gray-200 bg-gray-50 p-3 lg:col-span-3 lg:flex">
                <div class="mb-2 flex items-center justify-between">
                    <span class="text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">Team Tasks</span>
                    <a href="{{ route('tasks.index', $group) }}" class="text-[11px] font-bold text-[#6D28D9] hover:underline">Manage →</a>
                </div>
                <div class="flex-1 space-y-2 overflow-y-auto">
                    @forelse ($group->tasks->take(8) as $task)
                        <div class="rounded-md border border-gray-200 bg-white p-2.5 text-xs">
                            <div class="font-bold text-gray-900">{{ $task->title }}</div>
                            <div class="mt-1 flex items-center justify-between text-[10px] text-gray-500">
                                <span>{{ $task->assignee->displayFirstName() }}</span>
                                <span class="rounded-sm bg-purple-50 px-1.5 py-0.5 font-bold text-[#43189E] uppercase">{{ str_replace('_', ' ', $task->status) }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">No tasks assigned yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @if ($activeChannel)
    @push('scripts')
    <script>
        (function () {
            const box = document.getElementById('chat-messages-box');
            if (box) box.scrollTop = box.scrollHeight;

            let lastId = {{ $messages->last()?->id ?? 0 }};

            setInterval(function () {
                fetch('{{ route('chat.messages.poll', [$group, $activeChannel]) }}?after_id=' + lastId, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    if (!Array.isArray(data.messages) || data.messages.length === 0) return;
                    document.getElementById('empty-chat-hint')?.remove();
                    data.messages.forEach(m => {
                        lastId = Math.max(lastId, m.id);
                        const row = document.createElement('div');
                        row.className = 'flex items-start gap-2.5';
                        row.innerHTML = `<span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#EDE9FE] text-[11px] font-extrabold text-[#3B1E77]">${m.sender_initials}</span>
                            <div class="min-w-0 flex-1 rounded-lg border border-gray-100 bg-gray-50 px-3 py-2 text-xs">
                                <div class="flex items-center justify-between"><span class="font-bold text-gray-900">${m.sender_name}</span><span class="text-[10px] text-gray-400">${m.time}</span></div>
                                <p class="mt-0.5 whitespace-pre-line text-gray-700"></p>
                            </div>`;
                        row.querySelector('p').textContent = m.content;
                        box.appendChild(row);
                        box.scrollTop = box.scrollHeight;
                    });
                })
                .catch(() => {});
            }, 6000);
        })();
    </script>
    @endpush
    @endif
</x-layouts.app>


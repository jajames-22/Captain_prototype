<x-layouts.app :title="$group->displayTitle().' — Task Tracker'" :activeGroup="$group">
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#3B1E77]">Task Management & Approval Tracker</h1>
                <p class="text-xs text-gray-600">Leaders assign tasks directly; Member-created assignments enter <strong>Pending Approval</strong> until confirmed by the Group Leader.</p>
            </div>
        </div>

        @if (in_array($role, ['leader', 'member'], true))
            <div class="rounded-lg border border-gray-200 bg-white p-4">
                <h2 class="mb-2.5 text-sm font-extrabold text-[#3B1E77]">
                    {{ $role === 'leader' ? 'Assign New Task (Direct Assignment)' : 'Propose Task Assignment (Requires Leader Approval)' }}
                </h2>
                <form method="POST" action="{{ route('tasks.store', $group) }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-12">
                    @csrf
                    <input type="text" name="title" required placeholder="Task Title *" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs sm:col-span-4">
                    <select name="assigned_to" required class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs sm:col-span-3">
                        @foreach ($group->researchers as $researcher)
                            <option value="{{ $researcher->id }}">Assignee: {{ $researcher->name }}</option>
                        @endforeach
                    </select>
                    <select name="chapter_id" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs sm:col-span-3">
                        <option value="">Linked Section (Optional)</option>
                        @foreach ($group->chapters as $ch)
                            <option value="{{ $ch->id }}">{{ \Illuminate\Support\Str::limit($ch->title, 28) }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="due_at" class="rounded-md border border-gray-300 px-2 py-1.5 text-xs sm:col-span-2">
                    <input type="text" name="description" placeholder="Task instructions or deliverable details..." class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs sm:col-span-10">
                    <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] py-1.5 text-xs font-bold text-white hover:bg-[#351280] sm:col-span-2">
                        {{ $role === 'leader' ? '+ Assign Task' : '+ Submit Task' }}
                    </button>
                </form>
            </div>
        @endif

        {{-- Pending Leader Approval Queue --}}
        @php
            $pendingTasks = $group->tasks->where('approval_status', 'pending_leader');
            $approvedTasks = $group->tasks->where('approval_status', 'approved');
        @endphp

        @if ($pendingTasks->isNotEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-4">
                <h2 class="mb-2.5 text-sm font-extrabold text-amber-900">Pending Group Leader Approval ({{ $pendingTasks->count() }})</h2>
                <div class="space-y-2">
                    @foreach ($pendingTasks as $pt)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-amber-200 bg-white p-3 text-xs">
                            <div>
                                <span class="rounded-sm bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 uppercase">Pending Approval</span>
                                <span class="ml-1 font-bold text-gray-900">{{ $pt->title }}</span>
                                <span class="ml-1 text-gray-500">→ For {{ $pt->assignee->name }} (by {{ $pt->assigner->displayFirstName() }})</span>
                                @if ($pt->description)
                                    <p class="mt-0.5 text-gray-600">{{ $pt->description }}</p>
                                @endif
                            </div>

                            @if ($role === 'leader')
                                <div class="flex items-center gap-1.5">
                                    <form method="POST" action="{{ route('tasks.approval', [$group, $pt]) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="approved">
                                        <button type="submit" class="cursor-pointer rounded-md bg-emerald-600 px-2.5 py-1 font-bold text-white hover:bg-emerald-700">Confirm</button>
                                    </form>
                                    <form method="POST" action="{{ route('tasks.approval', [$group, $pt]) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <button type="submit" class="cursor-pointer rounded-md bg-rose-600 px-2.5 py-1 font-bold text-white hover:bg-rose-700">Reject</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 3-Column Status Board --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach (['todo' => 'To Do', 'in_progress' => 'In Progress', 'done' => 'Completed'] as $statusKey => $statusLabel)
                <div class="rounded-lg border border-gray-200 bg-white p-3.5">
                    <div class="mb-3 flex items-center justify-between border-b border-gray-100 pb-2">
                        <h3 class="text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">{{ $statusLabel }}</h3>
                        <span class="rounded-md bg-purple-50 px-2 py-0.5 text-[11px] font-bold text-[#43189E]">
                            {{ $approvedTasks->where('status', $statusKey)->count() }}
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @forelse ($approvedTasks->where('status', $statusKey) as $task)
                            <div class="rounded-md border border-gray-200 bg-gray-50/70 p-3 text-xs">
                                <div class="font-bold text-gray-900">{{ $task->title }}</div>
                                @if ($task->description)
                                    <p class="mt-0.5 text-gray-600">{{ $task->description }}</p>
                                @endif
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-1 text-[11px] text-gray-500">
                                    <span>👤 {{ $task->assignee->displayFirstName() }}</span>
                                    @if ($task->due_at)
                                        <span>📅 {{ $task->due_at->format('M d') }}</span>
                                    @endif
                                </div>
                                @if ($task->chapter)
                                    <a href="{{ route('sheet.editor', ['group' => $group->id, 'chapter' => $task->chapter->id]) }}" class="mt-1 inline-block text-[11px] font-semibold text-[#6D28D9] hover:underline">
                                        📄 {{ \Illuminate\Support\Str::limit($task->chapter->title, 30) }}
                                    </a>
                                @endif

                                @if (in_array($role, ['leader', 'member'], true))
                                    <form method="POST" action="{{ route('tasks.status', [$group, $task]) }}" class="mt-2 border-t border-gray-200/70 pt-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()" class="w-full rounded-md border border-gray-300 bg-white px-2 py-1 text-[11px] font-semibold">
                                            <option value="todo" @selected($task->status === 'todo')>Move to: To Do</option>
                                            <option value="in_progress" @selected($task->status === 'in_progress')>Move to: In Progress</option>
                                            <option value="done" @selected($task->status === 'done')>Move to: Completed</option>
                                        </select>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-gray-400">No tasks in {{ $statusLabel }}.</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.app>


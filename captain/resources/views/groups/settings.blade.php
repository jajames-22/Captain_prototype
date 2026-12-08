<x-layouts.app :title="$group->name.' — Settings'" :activeGroup="$group">
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-extrabold text-[#3B1E77]">Research Group Settings</h1>
                <p class="text-xs text-gray-600">Configure manuscript standards, membership access, adviser assignment, and leadership governance.</p>
            </div>
            <a href="{{ route('groups.show', $group) }}" class="rounded-md border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">← Back to Group</a>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            {{-- General Configuration --}}
            <div class="rounded-lg border border-gray-200 bg-white p-4 lg:col-span-2">
                <h2 class="mb-3 text-sm font-extrabold text-[#3B1E77]">General & Structural Standards</h2>
                <form method="POST" action="{{ route('groups.settings.update', $group) }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Group Name *</label>
                            <input type="text" name="name" value="{{ old('name', $group->name) }}" required @disabled($role !== 'leader' && !auth()->user()->is_system_admin) class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Subject / Course *</label>
                            <input type="text" name="subject" value="{{ old('subject', $group->subject) }}" required @disabled($role !== 'leader' && !auth()->user()->is_system_admin) class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">Approved / Working Research Title</label>
                        <input type="text" name="title" value="{{ old('title', $group->title) }}" @disabled($role !== 'leader' && !auth()->user()->is_system_admin) class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Department / College</label>
                            <input type="text" name="department" value="{{ old('department', $group->department) }}" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Research Theme</label>
                            <input type="text" name="theme" value="{{ old('theme', $group->theme) }}" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">Research Objectives</label>
                        <textarea name="objectives" rows="2" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">{{ old('objectives', $group->objectives) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Paper Format</label>
                            <select name="paper_format" class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-xs">
                                @foreach (['thesis_5_chapter' => 'Chapters 1–5', 'imrad' => 'IMRaD', 'thematic' => 'Thematic', 'custom' => 'Custom'] as $val => $lbl)
                                    <option value="{{ $val }}" @selected($group->paper_format === $val)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Citation Style</label>
                            <select name="citation_style" class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-xs">
                                @foreach (['APA', 'MLA', 'Chicago', 'IEEE'] as $style)
                                    <option value="{{ $style }}" @selected($group->citation_style === $style)>{{ $style }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Proposal Date</label>
                            <input type="date" name="proposal_date" value="{{ $group->proposal_date?->format('Y-m-d') }}" class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Final Defense Date</label>
                            <input type="date" name="defense_date" value="{{ $group->defense_date?->format('Y-m-d') }}" class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-xs">
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-gray-700">
                        <input type="checkbox" name="is_open_for_inclusion" value="1" @checked($group->is_open_for_inclusion)>
                        <span>Allow other Captain users to discover this group and send Inclusion Requests</span>
                    </label>

                    @if ($role === 'leader' || auth()->user()->is_system_admin)
                        <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-4 py-2 text-xs font-bold text-white hover:bg-[#351280]">
                            Save Group Settings
                        </button>
                    @endif
                </form>
            </div>

            {{-- Invite & Adviser Assignment --}}
            <div class="space-y-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4 text-center">
                    <h3 class="text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">Invite Code & QR</h3>
                    <div class="my-2 flex justify-center">{!! $qrSvg !!}</div>
                    <div class="font-mono text-sm font-bold text-[#43189E]">{{ $group->invite_code }}</div>
                    @if ($role === 'leader')
                        <form method="POST" action="{{ route('groups.settings.regenerate_invite', $group) }}" class="mt-2">
                            @csrf
                            <button type="submit" class="cursor-pointer rounded-md border border-purple-200 bg-purple-50 px-3 py-1 text-xs font-bold text-[#43189E] hover:bg-purple-100">
                                Regenerate Code & QR
                            </button>
                        </form>
                    @endif
                </div>

                @if ($role === 'leader')
                    <div class="rounded-lg border border-gray-200 bg-white p-4">
                        <h3 class="text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">Assign Research Adviser</h3>
                        <p class="mt-1 text-[11px] text-gray-500">Conflict-of-interest rule enforced: members of this group cannot be assigned as its Adviser.</p>
                        <form method="POST" action="{{ route('groups.settings.assign_adviser', $group) }}" class="mt-2.5 space-y-2">
                            @csrf
                            <input type="email" name="adviser_email" required placeholder="adviser@captain.edu" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                            <button type="submit" class="w-full cursor-pointer rounded-md bg-[#6D28D9] py-1.5 text-xs font-bold text-white hover:bg-[#5B21B6]">
                                Assign Adviser
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        {{-- Membership & Governance Safeguards --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div class="rounded-lg border border-gray-200 bg-white p-4">
                <h2 class="mb-2.5 text-sm font-extrabold text-[#3B1E77]">Members & Advisers</h2>
                <div class="divide-y divide-gray-100">
                    @foreach ($group->users as $member)
                        <div class="flex items-center justify-between py-2 text-xs">
                            <div>
                                <span class="font-bold text-gray-900">{{ $member->name }}</span>
                                <span class="ml-1 rounded-sm bg-purple-50 px-1.5 py-0.5 text-[10px] font-bold text-[#43189E] uppercase">{{ $member->pivot->role }}</span>
                            </div>
                            @if ($role === 'leader' && $member->id !== auth()->id())
                                <form method="POST" action="{{ route('groups.settings.remove_member', [$group, $member]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cursor-pointer text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="space-y-3 rounded-lg border border-rose-200 bg-rose-50/40 p-4">
                <h2 class="text-sm font-extrabold text-rose-900">Governance, Leadership Continuity & Archive</h2>

                @if ($role === 'leader')
                    @php
                        $eligibleMembers = $group->users->filter(fn ($u) => $u->pivot->role === 'member');
                    @endphp
                    @if ($eligibleMembers->isNotEmpty())
                        <form method="POST" action="{{ route('groups.settings.transfer_leadership', $group) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <select name="new_leader_id" class="flex-1 rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                                @foreach ($eligibleMembers as $m)
                                    <option value="{{ $m->id }}">Transfer Leadership to {{ $m->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="cursor-pointer rounded-md bg-amber-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-amber-700">
                                Transfer Leadership
                            </button>
                        </form>
                    @endif
                @endif

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <form method="POST" action="{{ route('groups.settings.leave', $group) }}">
                        @csrf
                        <button type="submit" class="cursor-pointer rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                            Leave Group
                        </button>
                    </form>

                    @if ($role === 'leader' || auth()->user()->is_system_admin)
                        <form method="POST" action="{{ route('groups.settings.governance', $group) }}">
                            @csrf
                            <input type="hidden" name="action_type" value="archive">
                            <button type="submit" class="cursor-pointer rounded-md border border-amber-300 bg-amber-100 px-3 py-1.5 text-xs font-bold text-amber-900 hover:bg-amber-200">
                                Archive Group
                            </button>
                        </form>

                        <form method="POST" action="{{ route('groups.settings.governance', $group) }}" onsubmit="return confirm('Permanently delete this research group and all chapters?');">
                            @csrf
                            <input type="hidden" name="action_type" value="delete">
                            <button type="submit" class="cursor-pointer rounded-md bg-rose-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-rose-700">
                                Delete Permanently
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>


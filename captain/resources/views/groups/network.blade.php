<x-layouts.app title="Network & Inclusion — Captain" :activeGroup="$activeGroup">
    <div class="mx-auto max-w-6xl space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#3B1E77]">Research Network & Group Membership</h1>
            <p class="text-xs text-gray-600">Manage co-researcher invitations, review inclusion requests, and discover active thesis teams.</p>
        </div>

        @if ($activeGroup)
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                {{-- Roster & Pending Inclusion Requests --}}
                <div class="space-y-4 lg:col-span-2">
                    <div class="rounded-lg border border-gray-200 bg-white p-4">
                        <h2 class="mb-3 text-sm font-extrabold text-[#3B1E77]">Roster — {{ $activeGroup->displayTitle() }}</h2>
                        <div class="divide-y divide-gray-100">
                            @foreach ($activeGroup->users as $member)
                                <div class="flex items-center justify-between py-2 text-xs">
                                    <div>
                                        <span class="font-bold text-gray-900">{{ $member->name }}</span>
                                        <span class="ml-1 text-gray-500">({{ $member->email }})</span>
                                        @if ($member->major_field)
                                            <span class="ml-1 text-[11px] text-gray-400">• {{ $member->major_field }}</span>
                                        @endif
                                    </div>
                                    <span class="rounded-md bg-purple-50 px-2 py-0.5 text-[11px] font-bold text-[#43189E] uppercase">
                                        {{ $member->pivot->role }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Inclusion Requests --}}
                    <div class="rounded-lg border border-gray-200 bg-white p-4">
                        <h2 class="mb-2.5 text-sm font-extrabold text-[#3B1E77]">Inclusion Requests</h2>
                        @php
                            $pendingRequests = $activeGroup->inclusionRequests->where('status', 'pending');
                        @endphp
                        <div class="space-y-2.5">
                            @forelse ($pendingRequests as $req)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-purple-200 bg-[#F5F3FF] p-3 text-xs">
                                    <div>
                                        <div class="font-bold text-gray-900">
                                            {{ $req->user->name }}
                                            <span class="ml-1 rounded-sm bg-white px-1.5 py-0.5 text-[10px] font-bold text-[#43189E] uppercase">As {{ $req->requested_role }}</span>
                                        </div>
                                        <p class="mt-0.5 text-gray-600">{{ $req->message }}</p>
                                    </div>
                                    @if ($role === 'leader')
                                        <div class="flex items-center gap-1.5">
                                            <form method="POST" action="{{ route('groups.inclusion.review', [$activeGroup, $req]) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="approved">
                                                <button type="submit" class="cursor-pointer rounded-md bg-emerald-600 px-2.5 py-1 font-bold text-white hover:bg-emerald-700">Approve</button>
                                            </form>
                                            <form method="POST" action="{{ route('groups.inclusion.review', [$activeGroup, $req]) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="rejected">
                                                <button type="submit" class="cursor-pointer rounded-md bg-rose-600 px-2.5 py-1 font-bold text-white hover:bg-rose-700">Decline</button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-gray-500">No pending inclusion requests for this group.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- QR & Code Panel --}}
                <div class="rounded-lg border border-gray-200 bg-white p-4 text-center">
                    <h3 class="text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">Share Group Access</h3>
                    @if ($qrSvg)
                        <div class="my-3 flex justify-center">{!! $qrSvg !!}</div>
                    @endif
                    <div class="rounded-md bg-purple-50 py-1.5 text-sm font-extrabold tracking-widest text-[#43189E]">
                        {{ $activeGroup->invite_code }}
                    </div>
                    <p class="mt-2 text-xs text-gray-500">Direct Join Link:</p>
                    <input type="text" readonly value="{{ route('groups.join.link', ['code' => $activeGroup->invite_code]) }}" class="mt-1 w-full rounded-md border border-gray-200 bg-gray-50 px-2 py-1 text-center text-[11px] text-gray-600">
                </div>
            </div>
        @endif

        {{-- Open Research Groups Directory --}}
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <h2 class="mb-3 text-sm font-extrabold text-[#3B1E77]">Discover Open Research Groups (Send Inclusion Request)</h2>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                @forelse ($openGroups as $openGroup)
                    <div class="rounded-lg border border-gray-200 p-3.5">
                        <div class="text-xs font-bold text-[#43189E]">{{ $openGroup->subject }}</div>
                        <h3 class="mt-0.5 text-sm font-bold text-gray-900">{{ $openGroup->displayTitle() }}</h3>
                        <p class="mt-0.5 text-xs text-gray-500">Members: {{ $openGroup->users->count() }} • {{ $openGroup->phaseLabel() }}</p>

                        <form method="POST" action="{{ route('groups.inclusion.store', $openGroup) }}" class="mt-3 flex flex-wrap gap-1.5">
                            @csrf
                            <select name="requested_role" class="rounded-md border border-gray-300 px-2 py-1 text-xs">
                                <option value="member">Join as Researcher</option>
                                <option value="adviser">Offer Adviser Supervision</option>
                            </select>
                            <input type="text" name="message" placeholder="Short note to Group Leader..." class="min-w-0 flex-1 rounded-md border border-gray-300 px-2.5 py-1 text-xs">
                            <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-3 py-1 text-xs font-bold text-white hover:bg-[#351280]">Request</button>
                        </form>
                    </div>
                @empty
                    <p class="col-span-2 text-xs text-gray-500">No additional open groups outside your current memberships.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>


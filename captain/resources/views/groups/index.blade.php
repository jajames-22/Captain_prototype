<x-layouts.app title="My Projects — Captain">
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#3B1E77]">My Research Projects</h1>
                <p class="text-xs text-gray-600">Create a new research group, join via Invite Code, or jump into any active thesis workspace.</p>
            </div>
        </div>

        {{-- Create & Join Cards --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="rounded-lg border border-gray-200 bg-white p-4 lg:col-span-2">
                <h2 class="mb-3 text-sm font-extrabold text-[#3B1E77]">Initialize New Research Group (Phase 1)</h2>
                <form method="POST" action="{{ route('groups.store') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">Group / Team Name *</label>
                        <input type="text" name="name" required placeholder="e.g., Sinunuc Marine Bio Team" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs focus:border-[#6D28D9] focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">Subject / Course *</label>
                        <input type="text" name="subject" required placeholder="e.g., Thesis I — BS Marine Biology" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs focus:border-[#6D28D9] focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">College / Department</label>
                        <input type="text" name="department" placeholder="e.g., College of Science and Mathematics" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs focus:border-[#6D28D9] focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">Preferred Research Theme</label>
                        <input type="text" name="theme" placeholder="e.g., Coastal Biodiversity & Sustainable Fisheries" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs focus:border-[#6D28D9] focus:outline-none">
                    </div>
                    <div class="sm:col-span-2 flex items-center justify-between pt-1">
                        <div class="flex items-center gap-2">
                            <label class="text-xs font-semibold text-gray-700">Target Proposal Defense Date:</label>
                            <input type="date" name="proposal_date" class="rounded-md border border-gray-300 px-2 py-1 text-xs focus:border-[#6D28D9] focus:outline-none">
                        </div>
                        <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-4 py-2 text-xs font-bold text-white hover:bg-[#351280]">
                            + Create Research Group
                        </button>
                    </div>
                </form>
            </div>

            <div class="rounded-lg border border-purple-200 bg-[#F5F3FF] p-4">
                <h2 class="text-sm font-extrabold text-[#3B1E77]">Join Group via Invite Code</h2>
                <p class="mt-1 text-xs text-gray-600">Have an invite code from your Group Leader? Enter it below to join immediately.</p>
                <form method="POST" action="{{ route('groups.join.code') }}" class="mt-4 space-y-2.5">
                    @csrf
                    <input type="text" name="invite_code" required placeholder="CPT-XXXXXX" class="w-full rounded-md border border-purple-300 bg-white px-3 py-2 text-sm font-bold tracking-wider uppercase focus:border-[#6D28D9] focus:outline-none">
                    <button type="submit" class="w-full cursor-pointer rounded-md bg-[#6D28D9] py-2 text-xs font-bold text-white hover:bg-[#5B21B6]">
                        Join Research Workspace
                    </button>
                </form>
            </div>
        </div>

        {{-- Enrolled / Advised Research Groups --}}
        <div>
            <h2 class="mb-2.5 text-sm font-extrabold text-[#3B1E77]">Your Workspaces ({{ $myGroups->count() }})</h2>
            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                @forelse ($myGroups as $grp)
                    <div class="flex flex-col justify-between rounded-lg border border-gray-200 bg-white p-4 shadow-2xs">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md bg-[#EDE9FE] px-2 py-0.5 text-[11px] font-bold text-[#43189E] uppercase">
                                    {{ $grp->pivot->role }}
                                </span>
                                <span class="text-[11px] font-semibold text-gray-500">{{ $grp->phaseLabel() }}</span>
                            </div>
                            <h3 class="mt-2 text-sm font-extrabold text-gray-900">{{ $grp->displayTitle() }}</h3>
                            <p class="mt-0.5 text-xs text-gray-500">{{ $grp->name }} • {{ $grp->subject }}</p>

                            <div class="mt-3">
                                <div class="mb-1 flex justify-between text-[11px] font-semibold text-gray-600">
                                    <span>Progress</span>
                                    <span>{{ $grp->computed_progress }}%</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200">
                                    <div class="h-full rounded-full bg-[#43189E]" style="width: {{ $grp->computed_progress }}%;"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3">
                            <span class="text-[11px] text-gray-500">Code: <strong class="text-gray-800">{{ $grp->invite_code }}</strong></span>
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('groups.show', $grp) }}" class="rounded-md border border-gray-200 px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                    Lifecycle & Details
                                </a>
                                @if ($grp->chapters->isNotEmpty())
                                    <a href="{{ route('sheet.editor', $grp) }}" class="rounded-md bg-[#43189E] px-2.5 py-1 text-xs font-bold text-white hover:bg-[#351280]">
                                        Paper Sheet →
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-2 rounded-lg border border-dashed border-gray-300 bg-white p-6 text-center text-xs text-gray-500">
                        You haven't joined or created a research group yet. Use the forms above to get started!
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>


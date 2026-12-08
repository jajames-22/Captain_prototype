<x-layouts.app title="Dashboard — Captain" :activeGroup="$activeGroup">
    <div class="mx-auto max-w-6xl space-y-5">
        @if ($searchResults)
            <div class="rounded-lg border border-purple-200 bg-white p-4 shadow-xs">
                <div class="mb-2 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#3B1E77]">Search Results for "{{ $searchQuery }}"</h2>
                    <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-gray-500 hover:text-gray-800">Clear</a>
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <div class="mb-1 text-[11px] font-bold tracking-wider text-gray-400 uppercase">Research Groups</div>
                        @forelse ($searchResults['groups'] as $sg)
                            <a href="{{ $user->roleInGroup($sg) ? route('groups.show', $sg) : route('network.index') }}" class="block rounded-md p-2 text-xs hover:bg-purple-50">
                                <span class="font-bold text-[#3B1E77]">{{ $sg->displayTitle() }}</span>
                                <span class="ml-1 text-gray-500">({{ $sg->subject }})</span>
                            </a>
                        @empty
                            <p class="text-xs text-gray-500">No matching groups.</p>
                        @endforelse
                    </div>
                    <div>
                        <div class="mb-1 text-[11px] font-bold tracking-wider text-gray-400 uppercase">Published Research (Explore)</div>
                        @forelse ($searchResults['publications'] as $pub)
                            <a href="{{ route('explore.show', $pub) }}" class="block rounded-md p-2 text-xs hover:bg-purple-50">
                                <span class="font-bold text-[#3B1E77]">{{ $pub->published_title }}</span>
                                @if ($pub->is_verified)
                                    <span class="ml-1 rounded-sm bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700">Verified</span>
                                @endif
                            </a>
                        @empty
                            <p class="text-xs text-gray-500">No matching publications.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif

        {{-- Greeting matching UI Sample 2 --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-extrabold tracking-tight text-[#3B1E77]">
                HELLO {{ $user->displayFirstName() }}!
            </h1>

            <div class="flex flex-wrap items-center gap-2">
                @if ($activeGroup)
                    <span class="rounded-md border border-purple-200 bg-[#F5F3FF] px-2.5 py-1 text-xs font-semibold text-[#43189E]">
                        {{ $activeGroup->phaseLabel() }} • {{ $activeGroup->citation_style }}
                    </span>
                    <a href="{{ route('groups.show', $activeGroup) }}" class="rounded-md border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        Group Lifecycle
                    </a>
                    <a href="{{ route('sheet.editor', $activeGroup) }}" class="rounded-md bg-[#6D28D9] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#5B21B6]">
                        Open Paper Sheet →
                    </a>
                @endif
            </div>
        </div>

        @if ($activeGroup)
            {{-- Hero Progress Card inside Light-Gray Track matching UI Sample 2 --}}
            @php
                $visualWidth = max(44, min(100, $progressPercent));
            @endphp
            <div class="w-full rounded-xl bg-gray-200/85">
                <div
                    style="width: {{ $visualWidth }}%;"
                    class="min-w-72 rounded-xl bg-[#43189E] px-7 py-6 text-white shadow-md transition-all"
                >
                    <p class="text-xl font-bold tracking-tight sm:text-2xl">Your initial progress is</p>
                    <div class="my-1 text-5xl font-extrabold tracking-tight sm:text-6xl">{{ $progressPercent }}%</div>
                    <p class="mt-2 text-xs font-medium text-purple-100 sm:text-sm">
                        @if ($progressPercent >= 100)
                            Manuscript defended & archived! View your publication on Captain Explore.
                        @else
                            Keep it up!, there are some things to do!
                        @endif
                    </p>
                </div>
            </div>

            {{-- Lower 2-Column Section: Notifications & Currently Working On matching UI Sample 2 --}}
            <div class="grid grid-cols-1 gap-6 pt-1 lg:grid-cols-12">
                {{-- Notifications Column --}}
                <div class="lg:col-span-5">
                    <div class="mb-2 flex items-center justify-between px-1">
                        <h2 class="text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">Notifications</h2>
                        @if ($notifications->where('is_read', false)->isNotEmpty())
                            <form method="POST" action="{{ route('notifications.read_all') }}">
                                @csrf
                                <button type="submit" class="cursor-pointer text-[11px] font-semibold text-[#6D28D9] hover:underline">Mark all read</button>
                            </form>
                        @endif
                    </div>

                    <div class="space-y-3 rounded-xl bg-gray-200/80 p-3.5">
                        @forelse ($notifications as $note)
                            <form method="POST" action="{{ route('notifications.read', $note) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full cursor-pointer rounded-lg border {{ $note->is_read ? 'border-transparent bg-white/90' : 'border-purple-200 bg-white' }} p-3.5 text-left shadow-xs transition hover:border-[#6D28D9]"
                                >
                                    <div class="flex items-start gap-2.5">
                                        <span class="mt-0.5 text-base" aria-hidden="true">
                                            @switch($note->type)
                                                @case('task_assigned')
                                                @case('task_approval')
                                                    📁
                                                    @break
                                                @case('inclusion_request')
                                                    👥
                                                    @break
                                                @case('version_request')
                                                    🔄
                                                    @break
                                                @default
                                                    🎓
                                            @endswitch
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-sm font-bold text-gray-900">{{ $note->title }}</span>
                                                @unless ($note->is_read)
                                                    <span class="h-2 w-2 shrink-0 rounded-full bg-[#6D28D9]"></span>
                                                @endunless
                                            </div>
                                            <p class="mt-0.5 text-xs leading-relaxed text-gray-600">{{ $note->body }}</p>
                                        </div>
                                    </div>
                                </button>
                            </form>
                        @empty
                            <div class="rounded-lg bg-white p-4 text-center text-xs text-gray-500">
                                You're all caught up!
                            </div>
                        @endforelse

                        <div class="pt-2 pb-1 text-center text-xs font-medium text-gray-600">
                            Nothing more...
                        </div>
                    </div>
                </div>

                {{-- Currently Working On Column --}}
                <div class="lg:col-span-7">
                    <div class="mb-2.5 px-1">
                        <div class="text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">Currently working on</div>
                        <div class="mt-0.5 text-sm font-bold text-gray-900">{{ $activeGroup->displayTitle() }}</div>
                    </div>

                    <a
                        href="{{ $activeGroup->chapters->isNotEmpty() ? route('sheet.editor', $activeGroup) : route('groups.show', $activeGroup) }}"
                        class="group block overflow-hidden rounded-xl border border-gray-300 bg-white shadow-sm transition hover:border-[#6D28D9] hover:shadow-md"
                    >
                        {{-- Word/Sheet-Inspired Window Ribbon Header --}}
                        <div class="border-b border-gray-200 bg-[#1E4E8C] px-3.5 py-2 text-white">
                            <div class="flex items-center justify-between text-[11px]">
                                <div class="flex items-center gap-3 font-medium">
                                    <span class="font-bold">File</span>
                                    <span>Home</span>
                                    <span>Insert</span>
                                    <span class="underline decoration-2 underline-offset-4">Layout</span>
                                    <span>References ({{ $activeGroup->citation_style }})</span>
                                    <span>Review</span>
                                </div>
                                <span class="rounded-sm bg-white/15 px-2 py-0.5 text-[10px] font-semibold group-hover:bg-white/25">
                                    Click to open Paper Sheet ↗
                                </span>
                            </div>
                        </div>

                        {{-- Formatting Ribbon Subbar --}}
                        <div class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-3.5 py-1.5 text-[11px] text-gray-600">
                            <div class="flex items-center gap-3">
                                <span><strong>B</strong> <em>I</em> <u>U</u></span>
                                <span>• {{ $activeGroup->formatLabel() }}</span>
                                <span>• {{ $activeGroup->chapters->count() }} sections</span>
                            </div>
                            <span class="font-semibold text-[#43189E]">
                                {{ $activeGroup->versions->first()?->version_label ?? 'Draft' }}
                            </span>
                        </div>

                        {{-- Simulated Two-Column Academic Manuscript Preview --}}
                        <div class="bg-gray-100 p-4">
                            <div class="mx-auto rounded-md border border-gray-200 bg-white p-5 shadow-2xs">
                                <div class="mb-3 text-center">
                                    <h3 class="font-serif text-base font-bold text-gray-900">{{ $activeGroup->displayTitle() }}</h3>
                                    <p class="mt-0.5 text-[11px] text-gray-500">
                                        {{ $activeGroup->department ?? $activeGroup->subject }}
                                    </p>
                                </div>

                                @if ($activeGroup->chapters->isNotEmpty())
                                    <div class="grid grid-cols-1 gap-4 font-serif text-[11px] leading-relaxed text-gray-700 sm:grid-cols-2">
                                        @foreach ($activeGroup->chapters->take(2) as $previewChapter)
                                            <div>
                                                <div class="mb-1 font-sans text-xs font-bold text-gray-900">{{ $previewChapter->title }}</div>
                                                <p class="line-clamp-6 text-justify">
                                                    {{ \Illuminate\Support\Str::limit(trim(strip_tags((string) $previewChapter->content_html)), 360) }}
                                                </p>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="py-6 text-center text-xs text-gray-500">
                                        Group is currently in <strong>{{ $activeGroup->phaseLabel() }}</strong>. Click here to configure proposals & initialize chapters.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        @else
            {{-- Onboarding Multi-Context Choices when User has no Research Group yet (Spec Section 2.1) --}}
            <div class="rounded-lg border border-purple-200 bg-white p-6 shadow-xs">
                <h2 class="text-lg font-extrabold text-[#3B1E77]">Welcome to Captain — Choose Your Research Path</h2>
                <p class="mt-1 text-xs text-gray-600">
                    You are never locked into a single role. Create a group as Leader, join an existing team via Invite Code, or advise assigned research groups.
                </p>

                <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="rounded-lg border border-gray-200 bg-[#F5F3FF] p-4">
                        <div class="text-sm font-extrabold text-[#3B1E77]">1. Create a Research Group</div>
                        <p class="mt-1 text-xs text-gray-600">Become a Group Leader, generate AI Title Proposals, and invite members via QR or Code.</p>
                        <a href="{{ route('groups.index') }}" class="mt-3 inline-block rounded-md bg-[#43189E] px-3 py-2 text-xs font-bold text-white hover:bg-[#351280]">
                            Create Group →
                        </a>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-4">
                        <div class="text-sm font-extrabold text-[#3B1E77]">2. Join via Invite Code</div>
                        <p class="mt-1 text-xs text-gray-600">Enter your Leader's `CPT-XXXXXX` code to collaborate on the Paper Sheet.</p>
                        <form method="POST" action="{{ route('groups.join.code') }}" class="mt-3 flex gap-1.5">
                            @csrf
                            <input type="text" name="invite_code" required placeholder="CPT-XXXXXX" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs uppercase focus:border-[#6D28D9] focus:outline-none">
                            <button type="submit" class="cursor-pointer rounded-md bg-[#6D28D9] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#5B21B6]">Join</button>
                        </form>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-4">
                        <div class="text-sm font-extrabold text-[#3B1E77]">3. Enter as Research Adviser</div>
                        <p class="mt-1 text-xs text-gray-600">Switch to Adviser View to monitor assigned thesis groups, review drafts, and confirm defenses.</p>
                        <form method="POST" action="{{ route('context.switch') }}" class="mt-3">
                            @csrf
                            <input type="hidden" name="context" value="adviser">
                            <button type="submit" class="cursor-pointer rounded-md border border-[#6D28D9] px-3 py-1.5 text-xs font-bold text-[#6D28D9] hover:bg-purple-50">
                                Open Adviser View ({{ $advisedGroupsCount }})
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>


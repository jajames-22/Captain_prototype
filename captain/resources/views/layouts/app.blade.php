<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Captain — Research Workspace' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F9FAFB] font-sans text-[#111827] antialiased">
    @php
        /** @var \App\Models\User $authUser */
        $authUser = auth()->user();
        $memberships = $shellMemberships ?? collect();
        $currentGroup = $activeGroup ?? $shellActiveGroup ?? null;
        $currentRole = $shellActiveRole ?? ($currentGroup ? $authUser->roleInGroup($currentGroup) : null);
        $unreadCount = $shellUnreadCount ?? 0;
    @endphp

    {{-- Top Header Bar matching UI Sample 2 & Specification Section 5 --}}
    <header class="sticky top-0 z-30 flex h-15 items-center justify-between border-b border-gray-200 bg-white px-4 lg:px-6">
        <div class="flex items-center gap-3">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('Captain Logo.png') }}" alt="Captain" class="h-9 w-9 object-contain">
                <span class="text-xl font-extrabold tracking-tight text-[#3B1E77]">Captain</span>
            </a>

            {{-- Persistent Multi-Role & Multi-Group Context Switcher --}}
            <form method="POST" action="{{ route('context.switch') }}" class="hidden items-center gap-1.5 pl-3 md:flex">
                @csrf
                <select
                    name="context"
                    onchange="this.form.submit()"
                    aria-label="Workspace View Mode"
                    class="rounded-md border border-purple-200 bg-[#F5F3FF] px-2.5 py-1 text-xs font-bold text-[#43189E] focus:border-[#6D28D9] focus:outline-none"
                >
                    <option value="researcher" @selected($authUser->active_context !== 'adviser')>Researcher View</option>
                    <option value="adviser" @selected($authUser->active_context === 'adviser')>Adviser View</option>
                </select>

                @if ($memberships->isNotEmpty())
                    <select
                        name="group_id"
                        onchange="this.form.submit()"
                        aria-label="Active Research Group"
                        class="max-w-56 truncate rounded-md border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-700 focus:border-[#6D28D9] focus:outline-none"
                    >
                        @foreach ($memberships as $m)
                            @if ($m->group)
                                <option value="{{ $m->group_id }}" @selected($currentGroup && $currentGroup->id === $m->group_id)>
                                    [{{ strtoupper($m->role) }}] {{ \Illuminate\Support\Str::limit($m->group->displayTitle(), 34) }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                @endif
            </form>
        </div>

        {{-- Center Search Bar matching UI Sample 2 --}}
        <form method="GET" action="{{ route('dashboard') }}" class="mx-3 hidden max-w-md grow sm:block">
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs text-gray-400">🔍</span>
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Search projects, chapters, or published papers..."
                    class="w-full rounded-full border border-gray-300 bg-white py-1.5 pr-4 pl-8 text-xs text-gray-800 placeholder-gray-500 focus:border-[#6D28D9] focus:outline-none"
                >
            </div>
        </form>

        {{-- Right Actions & Account Center Pill matching UI Sample 2 --}}
        <div class="flex items-center gap-2.5">
            @if ($authUser->is_system_admin)
                <a href="{{ route('explore.index') }}" class="hidden rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 lg:inline-flex">
                    ✓ System Admin
                </a>
            @endif

            @if ($currentGroup && in_array($currentGroup->phase, ['active', 'defended', 'published'], true))
                <a href="{{ route('sheet.export_docx', $currentGroup) }}" class="hidden items-center gap-1 rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50 xl:inline-flex">
                    <span>⬇</span>
                    <span>.docx</span>
                </a>
            @endif

            <a href="{{ route('account.edit') }}" class="flex items-center gap-2 rounded-md px-2 py-1 transition hover:bg-purple-50">
                <span class="text-sm font-bold text-[#3B1E77]">{{ $authUser->displayFirstName() }}</span>
                @if ($authUser->avatar_url)
                    <img src="{{ $authUser->avatar_url }}" alt="{{ $authUser->name }}" class="h-8 w-8 rounded-full border-2 border-[#43189E] object-cover">
                @else
                    <span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-[#43189E] bg-[#EDE9FE] text-xs font-extrabold text-[#3B1E77]">
                        {{ $authUser->initials() }}
                    </span>
                @endif
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Log Out" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-xs font-semibold text-gray-600 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700">
                    Exit
                </button>
            </form>
        </div>
    </header>

    <div class="flex min-h-[calc(100vh-3.75rem)]">
        {{-- Left Navigation Sidebar matching UI Sample 2 --}}
        @unless ($hideMainSidebar ?? false)
            <aside class="w-56 shrink-0 border-r border-gray-200 bg-white py-4">
                <nav class="space-y-4 text-sm">
                    {{-- MAIN --}}
                    <div>
                        <div class="px-4 pb-1.5 text-[11px] font-extrabold tracking-wider text-[#3B1E77] uppercase">Main</div>
                        <a href="{{ route('dashboard') }}" class="flex items-center justify-between px-4 py-2 font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-[#C4B5FD]/60 text-gray-950 font-bold' : 'text-gray-800 hover:bg-purple-50/70' }}">
                            <span class="flex items-center gap-2.5"><span>🏠</span><span>Dashboard</span></span>
                            @if ($unreadCount > 0)
                                <span class="rounded-md bg-[#43189E] px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $unreadCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('explore.index') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold transition {{ request()->routeIs('explore.*') ? 'bg-[#C4B5FD]/60 text-gray-950 font-bold' : 'text-gray-800 hover:bg-purple-50/70' }}">
                            <span>🧭</span><span>Explore</span>
                        </a>
                        @if ($authUser->active_context === 'adviser' || $authUser->advisedGroups()->exists())
                            <a href="{{ route('adviser.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold transition {{ request()->routeIs('adviser.*') ? 'bg-[#C4B5FD]/60 text-gray-950 font-bold' : 'text-gray-800 hover:bg-purple-50/70' }}">
                                <span>🎓</span><span>Adviser Hub</span>
                            </a>
                        @endif
                    </div>

                    {{-- MY WORKSPACE --}}
                    <div>
                        <div class="px-4 pb-1.5 text-[11px] font-extrabold tracking-wider text-[#3B1E77] uppercase">My Workspace</div>
                        <a href="{{ route('groups.index') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold transition {{ request()->routeIs('groups.index', 'groups.show') ? 'bg-[#C4B5FD]/60 text-gray-950 font-bold' : 'text-gray-800 hover:bg-purple-50/70' }}">
                            <span>📁</span><span>My Projects</span>
                        </a>
                        <a href="{{ $currentGroup ? route('sheet.editor', $currentGroup) : route('drafts.hub') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold transition {{ request()->routeIs('sheet.*', 'versions.*') ? 'bg-[#C4B5FD]/60 text-gray-950 font-bold' : 'text-gray-800 hover:bg-purple-50/70' }}">
                            <span>🔄</span><span>Drafts & Versions</span>
                        </a>
                        <a href="{{ $currentGroup ? route('inventory.index', $currentGroup) : route('library.hub') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold transition {{ request()->routeIs('inventory.*') ? 'bg-[#C4B5FD]/60 text-gray-950 font-bold' : 'text-gray-800 hover:bg-purple-50/70' }}">
                            <span>🏷️</span><span>Library</span>
                        </a>
                    </div>

                    {{-- COLLABORATION --}}
                    <div>
                        <div class="px-4 pb-1.5 text-[11px] font-extrabold tracking-wider text-[#3B1E77] uppercase">Collaboration</div>
                        <a href="{{ route('reviews.hub') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold transition {{ request()->routeIs('reviews.*') ? 'bg-[#C4B5FD]/60 text-gray-950 font-bold' : 'text-gray-800 hover:bg-purple-50/70' }}">
                            <span>📝</span><span>Peer Reviews</span>
                        </a>
                        <a href="{{ $currentGroup ? route('chat.index', $currentGroup) : route('discussions.hub') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold transition {{ request()->routeIs('chat.*') ? 'bg-[#C4B5FD]/60 text-gray-950 font-bold' : 'text-gray-800 hover:bg-purple-50/70' }}">
                            <span>💬</span><span>Discussions</span>
                        </a>
                        <a href="{{ route('network.index') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold transition {{ request()->routeIs('network.*') ? 'bg-[#C4B5FD]/60 text-gray-950 font-bold' : 'text-gray-800 hover:bg-purple-50/70' }}">
                            <span>👥</span><span>Network</span>
                        </a>
                    </div>

                    {{-- Active Group Sub-Tools --}}
                    @if ($currentGroup)
                        <div class="mx-3 rounded-lg border border-purple-100 bg-[#F5F3FF] p-2.5">
                            <div class="mb-1.5 truncate text-[10px] font-extrabold tracking-wide text-[#43189E] uppercase">
                                Active: {{ $currentGroup->name }}
                            </div>
                            <div class="grid grid-cols-2 gap-1 text-xs">
                                <a href="{{ route('tasks.index', $currentGroup) }}" class="rounded-md px-2 py-1 font-medium {{ request()->routeIs('tasks.*') ? 'bg-[#6D28D9] text-white' : 'text-gray-700 hover:bg-purple-100' }}">Tasks</a>
                                <a href="{{ route('surveys.index', $currentGroup) }}" class="rounded-md px-2 py-1 font-medium {{ request()->routeIs('surveys.*') ? 'bg-[#6D28D9] text-white' : 'text-gray-700 hover:bg-purple-100' }}">Surveys</a>
                                <a href="{{ route('versions.index', $currentGroup) }}" class="rounded-md px-2 py-1 font-medium {{ request()->routeIs('versions.*') ? 'bg-[#6D28D9] text-white' : 'text-gray-700 hover:bg-purple-100' }}">Versions</a>
                                <a href="{{ route('groups.settings', $currentGroup) }}" class="rounded-md px-2 py-1 font-medium {{ request()->routeIs('groups.settings') ? 'bg-[#6D28D9] text-white' : 'text-gray-700 hover:bg-purple-100' }}">Group Cfg</a>
                            </div>
                        </div>
                    @endif

                    {{-- PREFERENCES --}}
                    <div>
                        <div class="px-4 pb-1.5 text-[11px] font-extrabold tracking-wider text-[#3B1E77] uppercase">Preferences</div>
                        <a href="{{ route('account.edit') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold transition {{ request()->routeIs('account.*') ? 'bg-[#C4B5FD]/60 text-gray-950 font-bold' : 'text-gray-800 hover:bg-purple-50/70' }}">
                            <span>⚙️</span><span>Settings</span>
                        </a>
                        <a href="{{ route('documentation') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold transition {{ request()->routeIs('documentation') ? 'bg-[#C4B5FD]/60 text-gray-950 font-bold' : 'text-gray-800 hover:bg-purple-50/70' }}">
                            <span>📖</span><span>Documentation</span>
                        </a>
                    </div>
                </nav>
            </aside>
        @endunless

        {{-- Main Content Canvas --}}
        <main class="min-w-0 flex-1 {{ ($fullBleed ?? false) ? '' : 'p-4 lg:p-6' }}">
            @if (session('status'))
                <div class="mb-4 flex items-center justify-between rounded-lg border border-purple-200 bg-[#F5F3FF] px-3.5 py-2.5 text-xs font-semibold text-[#3B1E77]">
                    <span>✓ {{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800">
                    <ul class="list-disc pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    @stack('scripts')
</body>
</html>


<x-layouts.app :title="$group->displayTitle().' — Paper Sheet'" :activeGroup="$group" :fullBleed="true">
    <div class="flex h-[calc(100vh-3.75rem)] flex-col bg-[#F9FAFB]">
        {{-- Compact Workspace Top Bar (Spec Section 5) --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 bg-white px-4 py-2">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="rounded-md bg-[#EDE9FE] px-2 py-0.5 text-[11px] font-extrabold text-[#43189E]">{{ $group->citation_style }}</span>
                <h1 class="truncate text-sm font-extrabold text-gray-900" title="{{ $group->displayTitle() }}">
                    {{ \Illuminate\Support\Str::limit($group->displayTitle(), 58) }}
                </h1>

                {{-- Live Presence Indicators --}}
                <div id="presence-pills" class="hidden items-center gap-1 pl-2 lg:flex">
                    @foreach ($activeCollaborators as $collab)
                        <span
                            title="{{ $collab->user->name }} ({{ $collab->role }})"
                            class="inline-flex h-6 items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2 text-[10px] font-bold text-emerald-800"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            {{ $collab->user->displayFirstName() }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <span id="autosave-indicator" class="mr-1 text-[11px] font-medium text-gray-500">
                    @if ($activeChapter?->lastEditor)
                        Last edited by {{ $activeChapter->lastEditor->displayFirstName() }}
                    @endif
                </span>

                {{-- GitHub-Style Version Controls --}}
                @if ($role === 'leader')
                    <button type="button" onclick="document.getElementById('modal-save-version').classList.toggle('hidden')" class="cursor-pointer rounded-md border border-purple-200 bg-[#F5F3FF] px-2.5 py-1 text-xs font-bold text-[#43189E] hover:bg-purple-100">
                        🔖 Save Version
                    </button>
                @elseif ($role === 'member')
                    <button type="button" onclick="document.getElementById('modal-request-version').classList.toggle('hidden')" class="cursor-pointer rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-900 hover:bg-amber-100">
                        🔖 Request Save Version
                    </button>
                @endif

                <a href="{{ route('versions.index', $group) }}" class="rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                    History ({{ $group->versions->count() }})
                    @if ($group->versionRequests->where('status', 'pending')->isNotEmpty())
                        <span class="ml-1 rounded-sm bg-amber-500 px-1 text-[10px] font-bold text-white">{{ $group->versionRequests->where('status', 'pending')->count() }}</span>
                    @endif
                </a>

                <a href="{{ route('sheet.export_docx', $group) }}" class="rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs font-bold text-gray-800 hover:bg-gray-50">
                    ⬇ Export .docx
                </a>

                <button
                    type="button"
                    onclick="window.toggleAiDrawer()"
                    class="cursor-pointer rounded-md bg-[#43189E] px-3 py-1 text-xs font-bold text-white hover:bg-[#351280]"
                >
                    ✨ Ask AI
                </button>
            </div>
        </div>

        {{-- Save Version / Request Save Popover Bars --}}
        @if ($role === 'leader')
            <div id="modal-save-version" class="hidden border-b border-purple-200 bg-[#F5F3FF] px-4 py-2.5">
                <form method="POST" action="{{ route('versions.store', $group) }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <span class="text-xs font-extrabold text-[#3B1E77]">Commit Snapshot:</span>
                    <input type="text" name="version_label" placeholder="v1.{{ $group->versions->count() }}" class="w-24 rounded-md border border-purple-300 bg-white px-2 py-1 text-xs font-semibold">
                    <input type="text" name="commit_message" required placeholder="Describe manuscript changes in this version..." class="min-w-60 flex-1 rounded-md border border-purple-300 bg-white px-2.5 py-1 text-xs">
                    <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-3 py-1 text-xs font-bold text-white">Commit Snapshot</button>
                    <button type="button" onclick="document.getElementById('modal-save-version').classList.add('hidden')" class="cursor-pointer text-xs text-gray-500">Cancel</button>
                </form>
            </div>
        @elseif ($role === 'member')
            <div id="modal-request-version" class="hidden border-b border-amber-200 bg-amber-50 px-4 py-2.5">
                <form method="POST" action="{{ route('versions.request', $group) }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <span class="text-xs font-extrabold text-amber-900">Request Checkpoint:</span>
                    <input type="text" name="note" required placeholder="Note for Group Leader (e.g., Completed RRL synthesis & Table 2)..." class="min-w-60 flex-1 rounded-md border border-amber-300 bg-white px-2.5 py-1 text-xs">
                    <button type="submit" class="cursor-pointer rounded-md bg-amber-600 px-3 py-1 text-xs font-bold text-white">Send Request to Leader</button>
                    <button type="button" onclick="document.getElementById('modal-request-version').classList.add('hidden')" class="cursor-pointer text-xs text-gray-500">Cancel</button>
                </form>
            </div>
        @endif

        {{-- 3-Pane Workspace Body --}}
        <div class="flex min-h-0 flex-1 overflow-hidden">
            {{-- LEFT PANE: Dynamic Chapter & Structure Navigator --}}
            <div class="flex w-64 shrink-0 flex-col border-r border-gray-200 bg-white">
                <div class="flex items-center justify-between border-b border-gray-100 px-3 py-2.5">
                    <span class="text-[11px] font-extrabold tracking-wider text-[#3B1E77] uppercase">Chapters & Outline</span>
                    <span class="text-[10px] font-semibold text-gray-400">{{ $group->chapters->sum('word_count') }}w</span>
                </div>

                <div class="flex-1 space-y-1 overflow-y-auto p-2.5">
                    @foreach ($group->rootChapters as $rootChapter)
                        <div class="rounded-md {{ $activeChapter && $activeChapter->id === $rootChapter->id ? 'bg-[#EDE9FE]' : 'hover:bg-gray-50' }}">
                            <div class="flex items-center justify-between px-2 py-1.5">
                                <a
                                    href="{{ route('sheet.editor', ['group' => $group->id, 'chapter' => $rootChapter->id]) }}"
                                    class="min-w-0 flex-1 truncate text-xs {{ $activeChapter && $activeChapter->id === $rootChapter->id ? 'font-extrabold text-[#3B1E77]' : 'font-semibold text-gray-800' }}"
                                >
                                    {{ $rootChapter->title }}
                                </a>
                                @if ($canEdit)
                                    <div class="ml-1 flex items-center gap-0.5 text-[10px] text-gray-400">
                                        <form method="POST" action="{{ route('sheet.chapters.reorder', [$group, $rootChapter]) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="up">
                                            <button type="submit" title="Move Up" class="cursor-pointer px-1 hover:text-gray-800">↑</button>
                                        </form>
                                        <form method="POST" action="{{ route('sheet.chapters.reorder', [$group, $rootChapter]) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="down">
                                            <button type="submit" title="Move Down" class="cursor-pointer px-1 hover:text-gray-800">↓</button>
                                        </form>
                                    </div>
                                @endif
                            </div>

                            @if ($rootChapter->children->isNotEmpty())
                                <div class="space-y-0.5 pb-1.5 pl-3">
                                    @foreach ($rootChapter->children as $sub)
                                        <div class="flex items-center justify-between rounded-sm px-2 py-1 {{ $activeChapter && $activeChapter->id === $sub->id ? 'bg-[#DDD6FE] font-bold text-[#3B1E77]' : 'text-gray-600 hover:bg-gray-100' }}">
                                            <a href="{{ route('sheet.editor', ['group' => $group->id, 'chapter' => $sub->id]) }}" class="truncate text-[11px]">
                                                ↳ {{ $sub->title }}
                                            </a>
                                            @if ($canEdit)
                                                <div class="flex items-center gap-0.5 text-[10px] text-gray-400">
                                                    <form method="POST" action="{{ route('sheet.chapters.reorder', [$group, $sub]) }}">
                                                        @csrf
                                                        <input type="hidden" name="direction" value="up">
                                                        <button type="submit" class="cursor-pointer px-0.5 hover:text-gray-800">↑</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('sheet.chapters.reorder', [$group, $sub]) }}">
                                                        @csrf
                                                        <input type="hidden" name="direction" value="down">
                                                        <button type="submit" class="cursor-pointer px-0.5 hover:text-gray-800">↓</button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if ($canEdit)
                    <div class="border-t border-gray-200 p-2.5">
                        <form method="POST" action="{{ route('sheet.chapters.store', $group) }}" class="space-y-1.5">
                            @csrf
                            <input type="text" name="title" required placeholder="+ New chapter or subsection..." class="w-full rounded-md border border-gray-300 px-2 py-1 text-xs focus:border-[#6D28D9] focus:outline-none">
                            <div class="flex gap-1">
                                <select name="parent_id" class="min-w-0 flex-1 rounded-md border border-gray-300 px-1.5 py-1 text-[11px]">
                                    <option value="">Top-Level Chapter</option>
                                    @foreach ($group->rootChapters as $rc)
                                        <option value="{{ $rc->id }}">Under: {{ \Illuminate\Support\Str::limit($rc->title, 22) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="cursor-pointer rounded-md bg-[#6D28D9] px-2.5 py-1 text-xs font-bold text-white hover:bg-[#5B21B6]">Add</button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>

            {{-- CENTER CANVAS: Note-Style Collaborative Paper Sheet --}}
            <div class="flex min-w-0 flex-1 flex-col overflow-y-auto">
                @if ($activeChapter)
                    {{-- Compact Formatting & Academic Tools Toolbar --}}
                    @if ($canEdit)
                        <div class="sticky top-0 z-10 flex flex-wrap items-center justify-between gap-1.5 border-b border-gray-200 bg-white px-3 py-1.5 shadow-2xs">
                            <div class="flex flex-wrap items-center gap-1">
                                <button type="button" onclick="window.sheetCmd('bold')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-xs font-bold hover:bg-purple-50" title="Bold">B</button>
                                <button type="button" onclick="window.sheetCmd('italic')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-xs italic hover:bg-purple-50" title="Italic">I</button>
                                <button type="button" onclick="window.sheetCmd('underline')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-xs underline hover:bg-purple-50" title="Underline">U</button>

                                <span class="mx-0.5 h-4 w-px bg-gray-200"></span>

                                <button type="button" onclick="window.sheetBlock('H2')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-xs font-bold hover:bg-purple-50">H2</button>
                                <button type="button" onclick="window.sheetBlock('H3')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-xs font-semibold hover:bg-purple-50">H3</button>
                                <button type="button" onclick="window.sheetBlock('P')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-xs hover:bg-purple-50">¶</button>

                                <span class="mx-0.5 h-4 w-px bg-gray-200"></span>

                                <button type="button" onclick="window.sheetCmd('justifyLeft')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-[11px] hover:bg-purple-50" title="Align Left">Left</button>
                                <button type="button" onclick="window.sheetCmd('justifyCenter')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-[11px] hover:bg-purple-50" title="Align Center">Center</button>
                                <button type="button" onclick="window.sheetCmd('justifyRight')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-[11px] hover:bg-purple-50" title="Align Right">Right</button>
                                <button type="button" onclick="window.sheetCmd('justifyFull')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-[11px] hover:bg-purple-50" title="Justify">Justify</button>

                                <span class="mx-0.5 h-4 w-px bg-gray-200"></span>

                                <button type="button" onclick="window.sheetCmd('insertUnorderedList')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-[11px] hover:bg-purple-50">• List</button>
                                <button type="button" onclick="window.sheetCmd('insertOrderedList')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-[11px] hover:bg-purple-50">1. List</button>

                                <span class="mx-0.5 h-4 w-px bg-gray-200"></span>

                                {{-- Academic Table Inserter --}}
                                <button type="button" onclick="window.insertAcademicTable()" class="cursor-pointer rounded-md border border-purple-200 bg-purple-50 px-2 py-1 text-[11px] font-semibold text-[#43189E] hover:bg-purple-100">
                                    + Table
                                </button>

                                {{-- Inline RRL Citation Picker --}}
                                <select onchange="if(this.value){ window.insertHtmlSnippet(this.value); this.value=''; }" class="rounded-md border border-purple-200 bg-purple-50 px-2 py-1 text-[11px] font-semibold text-[#43189E]">
                                    <option value="">+ Cite RRL ({{ $group->citation_style }})</option>
                                    @foreach ($bibliography as $citeEntry)
                                        <option value=" {{ e($citeEntry['inline']) }} ">{{ $citeEntry['inline'] }} — {{ \Illuminate\Support\Str::limit($citeEntry['title'], 30) }}</option>
                                    @endforeach
                                </select>

                                {{-- Figure Caption Embedder --}}
                                <select onchange="if(this.value){ window.insertHtmlSnippet(this.value); this.value=''; }" class="rounded-md border border-purple-200 bg-purple-50 px-2 py-1 text-[11px] font-semibold text-[#43189E]">
                                    <option value="">+ Embed Figure</option>
                                    @foreach ($figureItems as $fig)
                                        @php
                                            $figLabel = ($fig->figure_number ?: 'Figure').': '.($fig->caption ?: $fig->title);
                                            $imgHtml = $fig->file_path ? '<img src="'.e($fig->file_path).'" alt="'.e($fig->title).'">' : '';
                                            $figSnippet = '<figure>'.$imgHtml.'<figcaption>'.e($figLabel).'</figcaption></figure><p></p>';
                                        @endphp
                                        <option value="{{ $figSnippet }}">{{ $fig->figure_number ?: 'Figure' }} — {{ \Illuminate\Support\Str::limit($fig->title, 26) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="document.getElementById('attribution-drawer').classList.toggle('hidden')" class="cursor-pointer rounded-md border border-gray-200 px-2 py-1 text-[11px] font-semibold text-gray-700 hover:bg-gray-50">
                                    👁 Authorship
                                </button>
                                <button type="button" onclick="window.saveChapterNow()" class="cursor-pointer rounded-md bg-[#43189E] px-3 py-1 text-xs font-bold text-white hover:bg-[#351280]">
                                    Save Section
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center justify-between border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-900">
                            <span>Read & Review Mode ({{ strtoupper($role) }}) — Use the section comments panel below to post review suggestions.</span>
                            <button type="button" onclick="document.getElementById('attribution-drawer').classList.toggle('hidden')" class="cursor-pointer rounded-md border border-amber-300 bg-white px-2.5 py-1 text-[11px] font-bold text-amber-900">
                                👁 Inspect Authorship Attribution
                            </button>
                        </div>
                    @endif

                    <div class="mx-auto w-full max-w-4xl space-y-4 p-4 lg:p-6">
                        {{-- Authorship Attribution Inspector Panel --}}
                        <div id="attribution-drawer" class="hidden rounded-lg border border-purple-200 bg-[#F5F3FF] p-3.5">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-xs font-extrabold text-[#3B1E77]">Sentence / Paragraph Authorship Attribution ({{ $activeChapter->title }})</span>
                                <span class="text-[11px] text-gray-500">Persisted across saves & rollbacks</span>
                            </div>
                            <div class="max-h-52 space-y-1.5 overflow-y-auto">
                                @forelse ($activeChapter->content_json ?? [] as $blk)
                                    <div class="rounded-md border border-purple-100 bg-white px-3 py-2 text-xs">
                                        <div class="flex items-center justify-between text-[11px]">
                                            <span class="font-bold text-[#43189E]">
                                                Authored by: {{ $blk['author_name'] ?? 'Researcher' }}
                                                @if (!empty($blk['last_editor_name']) && ($blk['last_editor_name'] !== ($blk['author_name'] ?? '')))
                                                    • Edited by {{ $blk['last_editor_name'] }}
                                                @endif
                                            </span>
                                            <span class="text-gray-400">{{ $blk['word_count'] ?? 0 }}w</span>
                                        </div>
                                        <p class="mt-0.5 line-clamp-2 text-gray-600">{{ $blk['text'] ?? '' }}</p>
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-500">No attributed blocks recorded yet.</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- Note-Style Sheet Card --}}
                        <form id="chapter-save-form" method="POST" action="{{ route('sheet.chapters.update', [$group, $activeChapter]) }}" class="rounded-lg border border-gray-200 bg-white p-6 shadow-xs">
                            @csrf
                            @method('PUT')

                            <div class="mb-4 flex items-center justify-between gap-2 border-b border-gray-100 pb-3">
                                <input
                                    type="text"
                                    id="chapter-title-input"
                                    name="title"
                                    value="{{ $activeChapter->title }}"
                                    @readonly(!$canEdit)
                                    class="w-full text-lg font-extrabold text-gray-900 focus:outline-none"
                                >
                                <span id="word-count-badge" class="shrink-0 rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600">
                                    {{ $activeChapter->word_count }} words
                                </span>
                            </div>

                            <input type="hidden" name="content_html" id="chapter-html-hidden" value="{{ $activeChapter->content_html }}">

                            <div
                                id="sheet-editable"
                                contenteditable="{{ $canEdit ? 'true' : 'false' }}"
                                class="captain-sheet-content font-serif text-[15px]"
                            >{!! $activeChapter->content_html !!}</div>
                        </form>

                        @if ($canEdit && $group->chapters->count() > 1)
                            <div class="flex justify-end">
                                <form method="POST" action="{{ route('sheet.chapters.destroy', [$group, $activeChapter]) }}" onsubmit="return confirm('Delete this section from the manuscript?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cursor-pointer text-xs font-semibold text-rose-600 hover:underline">Delete "{{ $activeChapter->title }}"</button>
                                </form>
                            </div>
                        @endif

                        {{-- Auto-Compiled References Preview --}}
                        @if (count($bibliography) > 0)
                            <div class="rounded-lg border border-gray-200 bg-white p-4">
                                <div class="mb-2 flex items-center justify-between">
                                    <h3 class="text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">
                                        Auto-Compiled References ({{ $group->citation_style }})
                                    </h3>
                                    <a href="{{ route('inventory.index', $group) }}" class="text-xs font-semibold text-[#6D28D9] hover:underline">Manage RRL Vault →</a>
                                </div>
                                <div class="space-y-1.5 font-serif text-xs text-gray-700">
                                    @foreach ($bibliography as $ref)
                                        <p class="pl-5 -indent-5">{{ $ref['reference'] }}</p>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Adviser & Peer Section Comments --}}
                        <div class="rounded-lg border border-gray-200 bg-white p-4">
                            <h3 class="mb-2.5 text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">
                                Section Review Notes & Adviser Suggestions ({{ $activeChapter->comments->count() }})
                            </h3>

                            <form method="POST" action="{{ route('sheet.comments.store', [$group, $activeChapter]) }}" class="mb-3 flex flex-wrap gap-2">
                                @csrf
                                <input type="text" name="body" required placeholder="Add a comment, citation note, or adviser suggestion on this section..." class="min-w-60 flex-1 rounded-md border border-gray-300 px-3 py-1.5 text-xs focus:border-[#6D28D9] focus:outline-none">
                                <button type="submit" class="cursor-pointer rounded-md bg-[#6D28D9] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#5B21B6]">Post Note</button>
                            </form>

                            <div class="space-y-2">
                                @forelse ($activeChapter->comments as $comment)
                                    <div class="flex items-start justify-between gap-2 rounded-md border {{ $comment->is_resolved ? 'border-gray-100 bg-gray-50 opacity-65' : 'border-purple-100 bg-[#F5F3FF]/60' }} p-2.5 text-xs">
                                        <div>
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-bold text-gray-900">{{ $comment->author->name }}</span>
                                                <span class="rounded-sm bg-purple-100 px-1.5 py-0.5 text-[10px] font-bold text-[#43189E] uppercase">{{ str_replace('_', ' ', $comment->type) }}</span>
                                                <span class="text-[10px] text-gray-400">{{ $comment->created_at?->diffForHumans() }}</span>
                                            </div>
                                            <p class="mt-1 text-gray-700">{{ $comment->body }}</p>
                                        </div>
                                        <form method="POST" action="{{ route('sheet.comments.resolve', [$group, $comment]) }}">
                                            @csrf
                                            <button type="submit" class="cursor-pointer rounded-sm border border-gray-200 bg-white px-2 py-0.5 text-[10px] font-semibold text-gray-600">
                                                {{ $comment->is_resolved ? 'Reopen' : '✓ Resolve' }}
                                            </button>
                                        </form>
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-400">No comments on this section yet.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- RIGHT COLLAPSIBLE SIDEBAR: "Ask AI" Assistant Banner (Spec Section 4.5) --}}
            <aside id="ai-assistant-drawer" class="hidden w-80 shrink-0 flex-col border-l border-purple-200 bg-white xl:flex">
                <div class="flex items-center justify-between border-b border-purple-100 bg-[#F5F3FF] px-3.5 py-2.5">
                    <div>
                        <div class="text-xs font-extrabold text-[#3B1E77]">✨ Ask AI Research Assistant</div>
                        <div class="text-[10px] text-[#5B21B6]">Scoped strictly to this group's Sheet & RRLs</div>
                    </div>
                    <button type="button" onclick="window.toggleAiDrawer()" class="cursor-pointer text-xs font-bold text-gray-500 hover:text-gray-800">✕</button>
                </div>

                <div class="flex-1 space-y-3 overflow-y-auto p-3">
                    <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                        <button type="button" onclick="window.runSheetAi('polish')" class="cursor-pointer rounded-md border border-purple-200 bg-[#F5F3FF] px-2.5 py-1.5 text-left font-bold text-[#3B1E77] hover:bg-purple-100">
                            ✨ Polish Tone
                        </button>
                        <button type="button" onclick="window.runSheetAi('paraphrase')" class="cursor-pointer rounded-md border border-purple-200 bg-[#F5F3FF] px-2.5 py-1.5 text-left font-bold text-[#3B1E77] hover:bg-purple-100">
                            🔁 Paraphrase
                        </button>
                        <button type="button" onclick="window.runSheetAi('summarize')" class="cursor-pointer rounded-md border border-purple-200 bg-[#F5F3FF] px-2.5 py-1.5 text-left font-bold text-[#3B1E77] hover:bg-purple-100">
                            📝 Summarize
                        </button>
                        <button type="button" onclick="window.runSheetAi('expand')" class="cursor-pointer rounded-md border border-purple-200 bg-[#F5F3FF] px-2.5 py-1.5 text-left font-bold text-[#3B1E77] hover:bg-purple-100">
                            📐 Expand Outline
                        </button>
                    </div>

                    <button
                        type="button"
                        onclick="window.runSheetAi('consistency')"
                        class="w-full cursor-pointer rounded-md border border-[#6D28D9] bg-white px-3 py-2 text-xs font-bold text-[#43189E] hover:bg-purple-50"
                    >
                        🔎 Run Cross-File & RRL Consistency Check
                    </button>

                    <div>
                        <label class="mb-1 block text-[11px] font-bold text-gray-700">Selected Passage or Question</label>
                        <textarea
                            id="ai-input-box"
                            rows="4"
                            placeholder="Paste a sentence to refine, or ask a question grounded in your manuscript and RRL vault..."
                            class="w-full rounded-md border border-gray-300 p-2 text-xs focus:border-[#6D28D9] focus:outline-none"
                        ></textarea>
                        <button
                            type="button"
                            onclick="window.runSheetAi('qa')"
                            class="mt-1.5 w-full cursor-pointer rounded-md bg-[#43189E] py-1.5 text-xs font-bold text-white hover:bg-[#351280]"
                        >
                            Ask Contextual AI
                        </button>
                    </div>

                    <div id="ai-output-card" class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-xs text-gray-700">
                        <div id="ai-output-title" class="font-bold text-[#3B1E77]">Ready to Assist</div>
                        <div id="ai-output-body" class="mt-1 whitespace-pre-line leading-relaxed text-gray-600">
                            Highlight any sentence in your Paper Sheet and click a tool above, or run a Cross-File Consistency Check against your uploaded RRLs.
                        </div>
                        <div id="ai-findings-list" class="mt-2 space-y-1.5"></div>
                        <button
                            type="button"
                            id="ai-insert-btn"
                            onclick="window.insertAiSuggestion()"
                            class="mt-2.5 hidden w-full cursor-pointer rounded-md bg-emerald-600 py-1.5 text-xs font-bold text-white hover:bg-emerald-700"
                        >
                            + Append Suggestion to Sheet
                        </button>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const editable = document.getElementById('sheet-editable');
            const hiddenInput = document.getElementById('chapter-html-hidden');
            const titleInput = document.getElementById('chapter-title-input');
            const form = document.getElementById('chapter-save-form');
            const statusEl = document.getElementById('autosave-indicator');
            const wordBadge = document.getElementById('word-count-badge');
            const aiDrawer = document.getElementById('ai-assistant-drawer');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            let latestSuggestedHtml = '';
            let autosaveTimer = null;

            window.toggleAiDrawer = function () {
                if (!aiDrawer) return;
                aiDrawer.classList.toggle('hidden');
                aiDrawer.classList.toggle('flex');
            };

            window.sheetCmd = function (cmd, val = null) {
                if (!editable) return;
                editable.focus();
                document.execCommand(cmd, false, val);
                syncHiddenHtml();
            };

            window.sheetBlock = function (tag) {
                if (!editable) return;
                editable.focus();
                document.execCommand('formatBlock', false, tag);
                syncHiddenHtml();
            };

            window.insertHtmlSnippet = function (html) {
                if (!editable) return;
                editable.focus();
                document.execCommand('insertHTML', false, html);
                syncHiddenHtml();
            };

            window.insertAcademicTable = function () {
                const title = prompt('Table Caption / Title:', 'Table 1.1: Summary of Collected Data');
                if (!title) return;
                const tableHtml = '<table><caption>' + title.replace(/</g, '&lt;') + '</caption>'
                    + '<thead><tr><th>Variable / Category</th><th>Frequency (n)</th><th>Percentage (%)</th></tr></thead>'
                    + '<tbody><tr><td>Sample Group A</td><td>25</td><td>50.0%</td></tr>'
                    + '<tr><td>Sample Group B</td><td>25</td><td>50.0%</td></tr></tbody></table><p></p>';
                window.insertHtmlSnippet(tableHtml);
            };

            function syncHiddenHtml() {
                if (!editable || !hiddenInput) return;
                hiddenInput.value = editable.innerHTML;
                const text = editable.innerText.trim();
                const words = text ? text.split(/\s+/).length : 0;
                if (wordBadge) wordBadge.textContent = words + ' words';
            }

            if (editable) {
                editable.addEventListener('input', function () {
                    syncHiddenHtml();
                    if (statusEl) statusEl.textContent = 'Unsaved edits...';
                    clearTimeout(autosaveTimer);
                    autosaveTimer = setTimeout(() => window.saveChapterNow(true), 2500);
                });

                editable.addEventListener('mouseup', function () {
                    const sel = window.getSelection()?.toString().trim();
                    const aiInput = document.getElementById('ai-input-box');
                    if (sel && sel.length > 8 && aiInput && !aiInput.value) {
                        aiInput.value = sel;
                    }
                });
            }

            if (form) {
                form.addEventListener('submit', function () {
                    syncHiddenHtml();
                });
            }

            window.saveChapterNow = function (silent = false) {
                if (!form || !editable) return;
                syncHiddenHtml();
                if (statusEl) statusEl.textContent = 'Saving...';

                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        _method: 'PUT',
                        title: titleInput ? titleInput.value : '',
                        content_html: hiddenInput.value,
                    }),
                })
                .then(r => r.json())
                .then(data => {
                    if (data.saved && statusEl) {
                        statusEl.textContent = '✓ Saved (' + data.word_count + 'w)';
                    }
                })
                .catch(() => {
                    if (!silent) form.submit();
                });
            };

            window.runSheetAi = function (mode) {
                const inputBox = document.getElementById('ai-input-box');
                const titleEl = document.getElementById('ai-output-title');
                const bodyEl = document.getElementById('ai-output-body');
                const findingsEl = document.getElementById('ai-findings-list');
                const insertBtn = document.getElementById('ai-insert-btn');

                if (aiDrawer && aiDrawer.classList.contains('hidden')) {
                    window.toggleAiDrawer();
                }

                titleEl.textContent = 'Analyzing manuscript context...';
                bodyEl.textContent = 'Scanning group chapters and RRL inventory...';
                findingsEl.innerHTML = '';
                insertBtn.classList.add('hidden');

                fetch('{{ route('sheet.ask_ai', $group) }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        mode: mode,
                        input_text: inputBox ? inputBox.value : '',
                        chapter_id: {{ $activeChapter?->id ?? 'null' }},
                    }),
                })
                .then(r => r.json())
                .then(data => {
                    titleEl.textContent = data.title || 'AI Result';
                    bodyEl.textContent = data.response || '';
                    latestSuggestedHtml = data.suggested_html || '';

                    if (Array.isArray(data.findings)) {
                        data.findings.forEach(f => {
                            const div = document.createElement('div');
                            const color = f.severity === 'rose'
                                ? 'border-rose-200 bg-rose-50 text-rose-800'
                                : (f.severity === 'emerald' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-900');
                            div.className = 'rounded-md border p-2 text-[11px] ' + color;
                            div.innerHTML = '<strong>' + f.section + ':</strong> ' + f.detail;
                            findingsEl.appendChild(div);
                        });
                    }

                    if (latestSuggestedHtml && {{ $canEdit ? 'true' : 'false' }}) {
                        insertBtn.classList.remove('hidden');
                    }
                });
            };

            window.insertAiSuggestion = function () {
                if (!latestSuggestedHtml || !editable) return;
                editable.innerHTML += latestSuggestedHtml;
                syncHiddenHtml();
                window.saveChapterNow(true);
            };

            // Live Presence Heartbeat every 15s
            setInterval(function () {
                fetch('{{ route('sheet.presence', $group) }}?chapter_id={{ $activeChapter?->id }}', {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    const container = document.getElementById('presence-pills');
                    if (!container || !Array.isArray(data.collaborators)) return;
                    container.innerHTML = data.collaborators.map(c =>
                        '<span class="inline-flex h-6 items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2 text-[10px] font-bold text-emerald-800">'
                        + '<span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>' + c.name + '</span>'
                    ).join('');
                })
                .catch(() => {});
            }, 15000);
        })();
    </script>
    @endpush
</x-layouts.app>


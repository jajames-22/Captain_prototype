<x-layouts.app :title="$group->displayTitle().' — Lifecycle'" :activeGroup="$group">
    <div class="mx-auto max-w-6xl space-y-5">
        {{-- Header Banner --}}
        <div class="flex flex-wrap items-start justify-between gap-4 rounded-lg border border-purple-200 bg-white p-4 shadow-2xs">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-md bg-[#43189E] px-2.5 py-0.5 text-[11px] font-bold text-white">{{ $group->phaseLabel() }}</span>
                    <span class="rounded-md bg-purple-50 px-2 py-0.5 text-[11px] font-bold text-[#43189E] uppercase">Role: {{ $role }}</span>
                    <span class="text-xs text-gray-500">{{ $group->subject }} @if($group->department) • {{ $group->department }} @endif</span>
                </div>
                <h1 class="mt-1.5 text-xl font-extrabold text-gray-900">{{ $group->displayTitle() }}</h1>
                @if ($group->objectives)
                    <p class="mt-1 max-w-3xl text-xs text-gray-600"><strong>Objectives / Gist:</strong> {{ $group->objectives }}</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($group->chapters->isNotEmpty())
                    <a href="{{ route('sheet.editor', $group) }}" class="rounded-md bg-[#43189E] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#351280]">
                        Open Research Paper Sheet →
                    </a>
                    <a href="{{ route('sheet.export_docx', $group) }}" class="rounded-md border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        ⬇ Compile .docx
                    </a>
                @endif
                <a href="{{ route('groups.settings', $group) }}" class="rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-100">
                    Group Settings
                </a>
            </div>
        </div>

        {{-- PHASE 3 GATE: Research Initial Setup --}}
        @if ($group->phase === 'setup')
            <div class="rounded-lg border-2 border-[#6D28D9] bg-[#F5F3FF] p-5">
                <h2 class="text-base font-extrabold text-[#3B1E77]">Phase 3: Research Initial Setup</h2>
                <p class="mt-1 text-xs text-gray-700">
                    Your title proposal has been approved! Select your manuscript structural template and citation standard to scaffold your collaborative Research Paper Sheet.
                </p>

                @if ($role === 'leader')
                    <form method="POST" action="{{ route('groups.complete_setup', $group) }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-800">Research Paper Format *</label>
                            <select name="paper_format" class="w-full rounded-md border border-purple-300 bg-white px-3 py-2 text-xs font-semibold focus:border-[#6D28D9] focus:outline-none">
                                <option value="thesis_5_chapter">Multi-Chapter Thesis (Chapters 1–5)</option>
                                <option value="imrad">IMRaD (Intro, Methods, Results, Discussion)</option>
                                <option value="thematic">Thematic Structure</option>
                                <option value="custom">Custom Structure</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-800">Citation & Reference Style *</label>
                            <select name="citation_style" class="w-full rounded-md border border-purple-300 bg-white px-3 py-2 text-xs font-semibold focus:border-[#6D28D9] focus:outline-none">
                                <option value="APA">APA (7th Edition)</option>
                                <option value="MLA">MLA (9th Edition)</option>
                                <option value="Chicago">Chicago Author-Date</option>
                                <option value="IEEE">IEEE Numeric [1]</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full cursor-pointer rounded-md bg-[#43189E] py-2 text-xs font-bold text-white hover:bg-[#351280]">
                                Confirm & Initialize Paper Sheet →
                            </button>
                        </div>
                    </form>
                @else
                    <p class="mt-3 text-xs font-semibold text-[#43189E]">Waiting for the Group Leader to confirm Paper Format and Citation Style.</p>
                @endif
            </div>
        @endif

        {{-- PHASE 1 & PHASE 2: Title Proposal Assistant & Post-Proposal Outcome Gate --}}
        @if ($group->phase === 'proposal' || $group->titleProposals->isNotEmpty())
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div class="space-y-4 lg:col-span-2">
                    <div class="rounded-lg border border-gray-200 bg-white p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-extrabold text-[#3B1E77]">Phase 1: Title Proposals ({{ $group->titleProposals->count() }})</h2>
                                <p class="text-xs text-gray-500">Theme: {{ $group->theme ?: 'General Academic Inquiry' }}</p>
                            </div>

                            @if (in_array($role, ['leader', 'member'], true))
                                <form method="POST" action="{{ route('proposals.generate_ai', $group) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    <input type="text" name="focus_prompt" placeholder="Optional AI topic focus..." class="rounded-md border border-purple-200 px-2.5 py-1 text-xs focus:border-[#6D28D9] focus:outline-none">
                                    <button type="submit" class="cursor-pointer rounded-md bg-[#6D28D9] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#5B21B6]">
                                        ✨ Generate AI Proposals
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="mt-3 space-y-3">
                            @forelse ($group->titleProposals as $proposal)
                                <div class="rounded-lg border {{ in_array($proposal->status, ['approved', 'approved_with_revisions'], true) ? 'border-emerald-300 bg-emerald-50/40' : 'border-gray-200 bg-gray-50/60' }} p-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5">
                                            @if ($proposal->is_ai_generated)
                                                <span class="rounded-sm bg-[#EDE9FE] px-1.5 py-0.5 text-[10px] font-bold text-[#43189E]">✨ AI Generated</span>
                                            @endif
                                            <span class="rounded-sm px-1.5 py-0.5 text-[10px] font-bold uppercase
                                                {{ in_array($proposal->status, ['approved', 'approved_with_revisions'], true) ? 'bg-emerald-100 text-emerald-800' : ($proposal->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                                {{ str_replace('_', ' ', $proposal->status) }}
                                            </span>
                                        </div>
                                        @if (in_array($role, ['leader', 'member'], true) && $group->phase === 'proposal')
                                            <form method="POST" action="{{ route('proposals.destroy', [$group, $proposal]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="cursor-pointer text-[11px] font-semibold text-rose-600 hover:underline">Remove</button>
                                            </form>
                                        @endif
                                    </div>

                                    <h3 class="mt-1.5 text-sm font-bold text-gray-900">{{ $proposal->title }}</h3>
                                    <p class="mt-1 text-xs leading-relaxed text-gray-700"><strong>Abstract:</strong> {{ $proposal->abstract }}</p>
                                    @if ($proposal->gist)
                                        <p class="mt-1 text-xs text-[#43189E]"><strong>Gist & Core Value:</strong> {{ $proposal->gist }}</p>
                                    @endif
                                    @if (! empty($proposal->presentation_outline))
                                        <div class="mt-2 rounded-md border border-gray-200 bg-white p-2.5">
                                            <div class="text-[10px] font-bold tracking-wider text-gray-500 uppercase">Presentation Outline</div>
                                            <ul class="mt-1 list-disc pl-4 text-xs text-gray-700">
                                                @foreach ($proposal->presentation_outline as $item)
                                                    <li>{{ $item }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    @if (in_array($role, ['leader', 'member'], true))
                                        <details class="mt-2">
                                            <summary class="cursor-pointer text-xs font-semibold text-[#6D28D9] hover:underline">Customize Title, Abstract, Outline & Gist</summary>
                                            <form method="POST" action="{{ route('proposals.update', [$group, $proposal]) }}" class="mt-2 space-y-2 rounded-md border border-gray-200 bg-white p-3">
                                                @csrf
                                                @method('PUT')
                                                <input type="text" name="title" value="{{ $proposal->title }}" required class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs font-semibold">
                                                <textarea name="abstract" rows="3" required class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">{{ $proposal->abstract }}</textarea>
                                                <textarea name="outline_text" rows="3" placeholder="One outline bullet per line" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">{{ implode("\n", $proposal->presentation_outline ?? []) }}</textarea>
                                                <input type="text" name="gist" value="{{ $proposal->gist }}" placeholder="Core problem & value gist" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                                                <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-3 py-1 text-xs font-bold text-white">Save Changes</button>
                                            </form>
                                        </details>
                                    @endif
                                </div>
                            @empty
                                <p class="py-4 text-center text-xs text-gray-500">No title candidates yet. Click <strong>Generate AI Proposals</strong> or draft one manually below.</p>
                            @endforelse
                        </div>

                        {{-- Manual Title Proposal Form --}}
                        @if (in_array($role, ['leader', 'member'], true) && $group->phase === 'proposal')
                            <details class="mt-4 border-t border-gray-100 pt-3">
                                <summary class="cursor-pointer text-xs font-bold text-[#3B1E77]">+ Add Manual Title Proposal Candidate</summary>
                                <form method="POST" action="{{ route('proposals.store', $group) }}" class="mt-2.5 space-y-2">
                                    @csrf
                                    <input type="text" name="title" required placeholder="Proposed Research Title" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                                    <textarea name="abstract" rows="3" required placeholder="Draft Abstract..." class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs"></textarea>
                                    <textarea name="outline_text" rows="3" placeholder="Presentation Outline (one point per line)" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs"></textarea>
                                    <input type="text" name="gist" placeholder="Core Problem & Value Gist" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                                    <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-3.5 py-1.5 text-xs font-bold text-white">Save Candidate</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>

                {{-- Right Column: Proposal Schedule, Phase 2 Verdict Gate & Invite QR --}}
                <div class="space-y-4">
                    {{-- Proposal Schedule & Phase 2 Gate --}}
                    <div class="rounded-lg border border-purple-200 bg-[#F5F3FF] p-4">
                        <h3 class="text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">Defense Schedule & Phase 2 Gate</h3>
                        <p class="mt-1 text-xs text-gray-700">
                            Scheduled Proposal Date:
                            <strong>{{ $group->proposal_date ? $group->proposal_date->format('M d, Y') : 'Not set' }}</strong>
                        </p>

                        @if ($role === 'leader')
                            <form method="POST" action="{{ route('proposals.schedule', $group) }}" class="mt-2 flex gap-1.5">
                                @csrf
                                <input type="date" name="proposal_date" value="{{ $group->proposal_date?->format('Y-m-d') }}" required class="w-full rounded-md border border-purple-300 bg-white px-2 py-1 text-xs">
                                <button type="submit" class="cursor-pointer rounded-md bg-[#6D28D9] px-2.5 py-1 text-xs font-bold text-white">Set</button>
                            </form>
                        @endif

                        @if (($role === 'leader' || $role === 'adviser') && $group->phase === 'proposal' && $group->titleProposals->isNotEmpty())
                            <form method="POST" action="{{ route('proposals.verdict', $group) }}" class="mt-4 space-y-2 border-t border-purple-200 pt-3">
                                @csrf
                                <div class="text-xs font-bold text-[#3B1E77]">Record Panel Verdict (Phase 2 Outcome Gate)</div>
                                <select name="verdict" class="w-full rounded-md border border-purple-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                    <option value="approved">1. Approved → Advance to Phase 3</option>
                                    <option value="approved_with_revisions">2. Approved with Revisions → Advance to Phase 3</option>
                                    <option value="none_approved">3. None Approved → Return to Phase 1</option>
                                    <option value="cancel_group">4. Cancel / Archive Research Group</option>
                                </select>
                                <select name="proposal_id" class="w-full rounded-md border border-purple-300 bg-white px-2.5 py-1.5 text-xs">
                                    @foreach ($group->titleProposals as $cand)
                                        <option value="{{ $cand->id }}">{{ \Illuminate\Support\Str::limit($cand->title, 52) }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="revised_title" placeholder="Revised Title (if Approved with Revisions)" class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1.5 text-xs">
                                <textarea name="objectives" rows="2" placeholder="Refined Research Objectives / Panel Notes..." class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1.5 text-xs"></textarea>
                                <button type="submit" class="w-full cursor-pointer rounded-md bg-[#43189E] py-2 text-xs font-bold text-white hover:bg-[#351280]">
                                    Confirm Proposal Verdict
                                </button>
                            </form>
                        @endif
                    </div>

                    {{-- Invite Code & QR Card --}}
                    <div class="rounded-lg border border-gray-200 bg-white p-4 text-center">
                        <div class="text-xs font-extrabold tracking-wider text-[#3B1E77] uppercase">Group Invite Code & QR</div>
                        <div class="my-2.5 flex justify-center">{!! $qrSvg !!}</div>
                        <div class="inline-flex items-center gap-2 rounded-md bg-purple-50 px-3 py-1 text-sm font-extrabold tracking-widest text-[#43189E]">
                            <span>{{ $group->invite_code }}</span>
                            <button type="button" onclick="window.CaptainUI.copyText('{{ $group->invite_code }}', this)" class="cursor-pointer rounded-sm bg-white px-1.5 py-0.5 text-[10px] font-bold text-gray-700 shadow-2xs">Copy</button>
                        </div>
                        <p class="mt-1.5 text-[11px] text-gray-500">Share this code or scan QR to invite co-researchers.</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- Workspace Quick Overview & Authorship Contributions --}}
        @if ($group->chapters->isNotEmpty())
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div class="rounded-lg border border-gray-200 bg-white p-4 lg:col-span-2">
                    <div class="mb-2.5 flex items-center justify-between">
                        <h2 class="text-sm font-extrabold text-[#3B1E77]">Manuscript Structure ({{ $group->formatLabel() }})</h2>
                        <a href="{{ route('sheet.editor', $group) }}" class="text-xs font-bold text-[#6D28D9] hover:underline">Open Full Sheet →</a>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @foreach ($group->rootChapters as $ch)
                            <div class="py-2">
                                <div class="flex items-center justify-between text-xs">
                                    <a href="{{ route('sheet.editor', ['group' => $group->id, 'chapter' => $ch->id]) }}" class="font-bold text-gray-900 hover:text-[#6D28D9]">{{ $ch->title }}</a>
                                    <span class="text-[11px] text-gray-500">{{ $ch->word_count }} words</span>
                                </div>
                                @foreach ($ch->children as $sub)
                                    <div class="mt-1 flex items-center justify-between pl-4 text-xs text-gray-600">
                                        <a href="{{ route('sheet.editor', ['group' => $group->id, 'chapter' => $sub->id]) }}" class="hover:text-[#6D28D9]">↳ {{ $sub->title }}</a>
                                        <span class="text-[11px] text-gray-400">{{ $sub->word_count }} words</span>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <h2 class="mb-2.5 text-sm font-extrabold text-[#3B1E77]">Authorship Contribution Tracking</h2>
                    <div class="space-y-2.5">
                        @forelse ($contributions as $contrib)
                            <div>
                                <div class="flex justify-between text-xs">
                                    <span class="font-semibold text-gray-800">{{ $contrib['name'] }}</span>
                                    <span class="font-bold text-[#43189E]">{{ $contrib['percentage'] }}% ({{ $contrib['words'] }}w)</span>
                                </div>
                                <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-gray-100">
                                    <div class="h-full rounded-full bg-[#6D28D9]" style="width: {{ $contrib['percentage'] }}%;"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500">Contributions appear automatically as members draft in the Paper Sheet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>


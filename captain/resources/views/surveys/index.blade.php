<x-layouts.app :title="$group->displayTitle().' — Surveys & Testing'" :activeGroup="$group">
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#3B1E77]">Survey & Testing Module</h1>
                <p class="text-xs text-gray-600">Build respondent questionnaires, tally quantitative & qualitative data, log test runs, and export tables directly into your Paper Sheet.</p>
            </div>
            <a href="{{ route('sheet.editor', $group) }}" class="rounded-md bg-[#43189E] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#351280]">Paper Sheet →</a>
        </div>

        @if ($canEdit)
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                {{-- Survey Form Builder --}}
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <h2 class="mb-2.5 text-sm font-extrabold text-[#3B1E77]">Create Shareable Survey Questionnaire</h2>
                    <form method="POST" action="{{ route('surveys.store', $group) }}" class="space-y-2.5">
                        @csrf
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <input type="text" name="title" required placeholder="Questionnaire Title *" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs sm:col-span-2">
                            <select name="type" class="rounded-md border border-gray-300 px-2 py-1.5 text-xs">
                                <option value="mixed">Mixed Methods</option>
                                <option value="quantitative">Quantitative</option>
                                <option value="qualitative">Qualitative</option>
                            </select>
                        </div>
                        <input type="text" name="description" placeholder="Respondent instructions / ethical consent note..." class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">

                        <div id="survey-questions-wrap" class="space-y-2">
                            <div class="grid grid-cols-1 gap-1.5 rounded-md border border-purple-100 bg-[#F5F3FF] p-2.5 sm:grid-cols-12">
                                <input type="text" name="questions[0][prompt]" required placeholder="Q1: Rate the clarity / abundance observed..." class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs sm:col-span-6">
                                <select name="questions[0][kind]" class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs sm:col-span-3">
                                    <option value="likert">Likert (1–5)</option>
                                    <option value="multiple_choice">Multiple Choice</option>
                                    <option value="text">Open Text</option>
                                </select>
                                <input type="text" name="questions[0][options]" placeholder="Choices (comma-sep)" class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs sm:col-span-3">
                            </div>
                            <div class="grid grid-cols-1 gap-1.5 rounded-md border border-purple-100 bg-[#F5F3FF] p-2.5 sm:grid-cols-12">
                                <input type="text" name="questions[1][prompt]" required placeholder="Q2: Share qualitative observations or recommendations..." class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs sm:col-span-6">
                                <select name="questions[1][kind]" class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs sm:col-span-3">
                                    <option value="text" selected>Open Text</option>
                                    <option value="likert">Likert (1–5)</option>
                                    <option value="multiple_choice">Multiple Choice</option>
                                </select>
                                <input type="text" name="questions[1][options]" placeholder="Choices (optional)" class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs sm:col-span-3">
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <button type="button" onclick="window.addSurveyQuestionRow()" class="cursor-pointer text-xs font-bold text-[#6D28D9] hover:underline">+ Add Question</button>
                            <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-3.5 py-1.5 text-xs font-bold text-white hover:bg-[#351280]">Create Questionnaire</button>
                        </div>
                    </form>
                </div>

                {{-- Testing / Experimental Log Form --}}
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <h2 class="mb-2.5 text-sm font-extrabold text-[#3B1E77]">Record System / Field Testing Result</h2>
                    <form method="POST" action="{{ route('surveys.testing_logs.store', $group) }}" class="space-y-2.5">
                        @csrf
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <input type="text" name="test_code" required placeholder="TC-01 / Plot-A" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                            <input type="text" name="feature_module" required placeholder="Module / Sampling Site *" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs sm:col-span-2">
                        </div>
                        <input type="text" name="test_description" required placeholder="Procedure / Test Scenario Description *" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <input type="text" name="expected_result" required placeholder="Expected Benchmark / Hypothesis *" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                            <input type="text" name="actual_result" placeholder="Observed / Actual Outcome" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <input type="number" step="0.01" name="metric_score" placeholder="Metric Score (e.g., 94.5)" class="w-40 rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                            <select name="status" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs font-semibold">
                                <option value="passed">Passed / Confirmed</option>
                                <option value="needs_retest">Needs Retest</option>
                                <option value="failed">Failed / Rejected</option>
                            </select>
                            <button type="submit" class="cursor-pointer rounded-md bg-[#6D28D9] px-3.5 py-1.5 text-xs font-bold text-white hover:bg-[#5B21B6]">Log Test Run</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Active Surveys, Quantitative Tally & Qualitative Thematic Tagging --}}
        <div class="space-y-4">
            @foreach ($group->surveys as $survey)
                @php
                    $stats = $surveyAnalytics[$survey->id] ?? ['total' => 0, 'questions' => []];
                    $publicUrl = route('surveys.public.show', $survey->slug);
                @endphp
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-gray-900">{{ $survey->title }}</h3>
                                <span class="rounded-md bg-purple-50 px-2 py-0.5 text-[10px] font-bold text-[#43189E] uppercase">{{ $survey->type }} • N = {{ $stats['total'] }}</span>
                            </div>
                            <div class="mt-1 flex items-center gap-2 text-xs text-gray-500">
                                <span>Shareable Respondent Link: <a href="{{ $publicUrl }}" target="_blank" class="font-semibold text-[#6D28D9] hover:underline">{{ $publicUrl }}</a></span>
                                <button type="button" onclick="window.CaptainUI.copyText('{{ $publicUrl }}', this)" class="cursor-pointer rounded-sm border border-gray-200 px-1.5 py-0.5 text-[10px] font-bold text-gray-700">Copy Link</button>
                            </div>
                        </div>

                        @if ($canEdit && $group->chapters->isNotEmpty())
                            <form method="POST" action="{{ route('surveys.export_sheet', [$group, $survey]) }}" class="flex items-center gap-1.5">
                                @csrf
                                <select name="chapter_id" class="rounded-md border border-purple-200 bg-[#F5F3FF] px-2 py-1 text-xs font-semibold text-[#3B1E77]">
                                    @foreach ($group->chapters as $ch)
                                        <option value="{{ $ch->id }}">Export to: {{ \Illuminate\Support\Str::limit($ch->title, 26) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-2.5 py-1 text-xs font-bold text-white hover:bg-[#351280]">
                                    Insert Table in Sheet
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach ($stats['questions'] as $qItem)
                            <div class="rounded-md border border-gray-100 bg-gray-50 p-3 text-xs">
                                <div class="font-bold text-gray-800">{{ $qItem['prompt'] }}</div>
                                <div class="mt-1 font-semibold text-[#43189E]">{{ $qItem['summary_label'] }}</div>
                                @if (!empty($qItem['excerpts']))
                                    <ul class="mt-1.5 list-disc space-y-0.5 pl-4 text-[11px] text-gray-600">
                                        @foreach ($qItem['excerpts'] as $ex)
                                            <li>"{{ $ex }}"</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if ($survey->responses->isNotEmpty())
                        <details class="mt-3">
                            <summary class="cursor-pointer text-xs font-bold text-[#6D28D9]">Qualitative Thematic Coding & Individual Responses ({{ $survey->responses->count() }})</summary>
                            <div class="mt-2 space-y-2">
                                @foreach ($survey->responses->take(8) as $resp)
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-gray-200 p-2.5 text-xs">
                                        <div>
                                            <span class="font-bold text-gray-900">{{ $resp->respondent_name }}</span>
                                            @if ($resp->respondent_role)
                                                <span class="text-gray-500">({{ $resp->respondent_role }})</span>
                                            @endif
                                            <div class="mt-1 flex flex-wrap gap-1">
                                                @foreach ($resp->thematic_tags ?? [] as $tag)
                                                    <span class="rounded-sm bg-[#EDE9FE] px-1.5 py-0.5 text-[10px] font-bold text-[#43189E]">#{{ $tag }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                        @if ($canEdit)
                                            <form method="POST" action="{{ route('surveys.tag_response', [$group, $resp]) }}" class="flex gap-1">
                                                @csrf
                                                <input type="text" name="tags_text" value="{{ implode(', ', $resp->thematic_tags ?? []) }}" placeholder="Theme tags (comma-sep)" class="rounded-md border border-gray-300 px-2 py-1 text-xs">
                                                <button type="submit" class="cursor-pointer rounded-md bg-gray-800 px-2.5 py-1 text-xs font-bold text-white">Tag</button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Testing Results Log Table --}}
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <h2 class="mb-3 text-sm font-extrabold text-[#3B1E77]">Structured Testing & Field Observation Log ({{ $group->testingLogs->count() }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b border-gray-200 bg-[#F5F3FF] text-[#3B1E77]">
                            <th class="px-3 py-2 font-bold">Code</th>
                            <th class="px-3 py-2 font-bold">Module / Site</th>
                            <th class="px-3 py-2 font-bold">Scenario</th>
                            <th class="px-3 py-2 font-bold">Expected</th>
                            <th class="px-3 py-2 font-bold">Actual</th>
                            <th class="px-3 py-2 font-bold">Metric</th>
                            <th class="px-3 py-2 font-bold">Outcome</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($group->testingLogs as $log)
                            <tr>
                                <td class="px-3 py-2 font-mono font-bold">{{ $log->test_code }}</td>
                                <td class="px-3 py-2 font-semibold">{{ $log->feature_module }}</td>
                                <td class="px-3 py-2 text-gray-600">{{ $log->test_description }}</td>
                                <td class="px-3 py-2 text-gray-600">{{ $log->expected_result }}</td>
                                <td class="px-3 py-2 text-gray-700">{{ $log->actual_result }}</td>
                                <td class="px-3 py-2 font-semibold">{{ $log->metric_score ?? '—' }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded-sm px-2 py-0.5 text-[10px] font-bold uppercase {{ $log->status === 'passed' ? 'bg-emerald-100 text-emerald-800' : ($log->status === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                        {{ str_replace('_', ' ', $log->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 py-4 text-center text-gray-400">No testing runs logged yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        let qIdx = 2;
        window.addSurveyQuestionRow = function () {
            const wrap = document.getElementById('survey-questions-wrap');
            const row = document.createElement('div');
            row.className = 'grid grid-cols-1 gap-1.5 rounded-md border border-purple-100 bg-[#F5F3FF] p-2.5 sm:grid-cols-12';
            row.innerHTML = `<input type="text" name="questions[${qIdx}][prompt]" required placeholder="Question prompt..." class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs sm:col-span-6">
                <select name="questions[${qIdx}][kind]" class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs sm:col-span-3">
                    <option value="likert">Likert (1–5)</option>
                    <option value="multiple_choice">Multiple Choice</option>
                    <option value="text">Open Text</option>
                </select>
                <input type="text" name="questions[${qIdx}][options]" placeholder="Choices (comma-sep)" class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs sm:col-span-3">`;
            wrap.appendChild(row);
            qIdx++;
        };
    </script>
    @endpush
</x-layouts.app>


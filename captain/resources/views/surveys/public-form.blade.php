<x-layouts.guest :title="$survey->title.' — Captain Research Survey'">
    <div class="w-full max-w-2xl rounded-lg border border-purple-100 bg-white p-6 shadow-lg shadow-purple-950/5">
        <div class="border-b border-gray-100 pb-3">
            <span class="rounded-md bg-[#EDE9FE] px-2 py-0.5 text-[10px] font-bold text-[#43189E] uppercase">
                Academic Research Questionnaire • {{ $survey->group->displayTitle() }}
            </span>
            <h1 class="mt-2 text-xl font-extrabold text-[#3B1E77]">{{ $survey->title }}</h1>
            @if ($survey->description)
                <p class="mt-1 text-xs text-gray-600">{{ $survey->description }}</p>
            @endif
        </div>

        @if (session('status'))
            <div class="my-4 rounded-md border border-emerald-200 bg-emerald-50 p-3 text-xs font-bold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('surveys.public.submit', $survey->slug) }}" class="mt-4 space-y-4">
            @csrf
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">Your Name (Optional)</label>
                    <input type="text" name="respondent_name" placeholder="Anonymous Respondent" class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">Role / Sector (Optional)</label>
                    <input type="text" name="respondent_role" placeholder="e.g., Fisherfolk / Student / Faculty" class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-xs">
                </div>
            </div>

            @foreach ($survey->schema_json ?? [] as $idx => $q)
                <div class="rounded-md border border-gray-200 bg-gray-50 p-3.5">
                    <label class="block text-xs font-bold text-gray-900">{{ $idx + 1 }}. {{ $q['prompt'] }}</label>

                    @if ($q['kind'] === 'likert')
                        <div class="mt-2 flex items-center justify-between gap-2 text-xs">
                            @for ($score = 1; $score <= 5; $score++)
                                <label class="flex flex-1 cursor-pointer items-center justify-center gap-1 rounded-md border border-gray-300 bg-white py-2 font-semibold hover:border-[#6D28D9]">
                                    <input type="radio" name="answers[{{ $q['id'] }}]" value="{{ $score }}" required>
                                    <span>{{ $score }}</span>
                                </label>
                            @endfor
                        </div>
                    @elseif ($q['kind'] === 'multiple_choice')
                        <div class="mt-2 space-y-1.5 text-xs">
                            @foreach ($q['options'] ?? [] as $opt)
                                <label class="flex items-center gap-2">
                                    <input type="radio" name="answers[{{ $q['id'] }}]" value="{{ $opt }}" required>
                                    <span>{{ $opt }}</span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <textarea name="answers[{{ $q['id'] }}]" rows="3" required placeholder="Type your response..." class="mt-2 w-full rounded-md border border-gray-300 bg-white p-2 text-xs"></textarea>
                    @endif
                </div>
            @endforeach

            <button type="submit" class="w-full cursor-pointer rounded-lg bg-[#43189E] py-2.5 text-xs font-bold tracking-wider text-white uppercase hover:bg-[#351280]">
                Submit Research Response
            </button>
        </form>
    </div>
</x-layouts.guest>


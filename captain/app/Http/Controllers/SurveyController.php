<?php

namespace App\Http\Controllers;

use App\Models\PaperChapter;
use App\Models\ResearchGroup;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\TestingLog;
use App\Services\PaperStructureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SurveyController extends Controller
{
    public function index(Request $request, ResearchGroup $group): View
    {
        $user = $request->user();
        $role = $user->roleInGroup($group);
        abort_unless($role !== null || $user->is_system_admin, 403);

        $group->load(['surveys.responses', 'testingLogs.creator', 'chapters']);

        $surveyAnalytics = [];
        foreach ($group->surveys as $survey) {
            $surveyAnalytics[$survey->id] = $this->computeSurveyAnalytics($survey);
        }

        return view('surveys.index', [
            'group' => $group,
            'role' => $role ?? 'admin',
            'canEdit' => in_array($role, ['leader', 'member'], true),
            'surveyAnalytics' => $surveyAnalytics,
        ]);
    }

    public function storeSurvey(Request $request, ResearchGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isMemberOf($group), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'type' => ['required', 'string', 'in:quantitative,qualitative,mixed'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.prompt' => ['required', 'string', 'max:350'],
            'questions.*.kind' => ['required', 'string', 'in:likert,multiple_choice,text'],
            'questions.*.options' => ['nullable', 'string', 'max:500'],
        ]);

        $schema = [];
        foreach (array_values($validated['questions']) as $idx => $q) {
            $options = [];
            if ($q['kind'] === 'multiple_choice' && ! empty($q['options'])) {
                $options = array_values(array_filter(array_map('trim', explode(',', $q['options']))));
            } elseif ($q['kind'] === 'likert') {
                $options = ['1', '2', '3', '4', '5'];
            }

            $schema[] = [
                'id' => 'q'.($idx + 1),
                'prompt' => $q['prompt'],
                'kind' => $q['kind'],
                'options' => $options,
            ];
        }

        Survey::create([
            'group_id' => $group->id,
            'created_by' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'is_active' => true,
            'schema_json' => $schema,
        ]);

        return back()->with('status', 'Questionnaire created and ready to share with respondents.');
    }

    public function showPublicForm(string $slug): View
    {
        $survey = Survey::with('group')->where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('surveys.public-form', [
            'survey' => $survey,
        ]);
    }

    public function submitPublicResponse(Request $request, string $slug): RedirectResponse
    {
        $survey = Survey::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'respondent_name' => ['nullable', 'string', 'max:150'],
            'respondent_role' => ['nullable', 'string', 'max:150'],
            'answers' => ['required', 'array'],
        ]);

        SurveyResponse::create([
            'survey_id' => $survey->id,
            'respondent_name' => $validated['respondent_name'] ?: 'Anonymous Respondent',
            'respondent_role' => $validated['respondent_role'] ?? null,
            'answers_json' => $validated['answers'],
            'thematic_tags' => [],
        ]);

        return back()->with('status', 'Thank you! Your research response has been recorded.');
    }

    public function tagResponse(
        Request $request,
        ResearchGroup $group,
        SurveyResponse $response
    ): RedirectResponse {
        abort_unless($request->user()->isMemberOf($group), 403);
        abort_unless($response->survey->group_id === $group->id, 404);

        $validated = $request->validate([
            'tags_text' => ['required', 'string', 'max:300'],
        ]);

        $tags = array_values(array_filter(array_map('trim', explode(',', $validated['tags_text']))));
        $response->update(['thematic_tags' => $tags]);

        return back()->with('status', 'Qualitative thematic tags saved.');
    }

    public function storeTestingLog(Request $request, ResearchGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isMemberOf($group), 403);

        $validated = $request->validate([
            'test_code' => ['required', 'string', 'max:32'],
            'feature_module' => ['required', 'string', 'max:180'],
            'test_description' => ['required', 'string', 'max:1000'],
            'expected_result' => ['required', 'string', 'max:500'],
            'actual_result' => ['nullable', 'string', 'max:500'],
            'metric_score' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'status' => ['required', 'string', 'in:passed,failed,needs_retest'],
        ]);

        TestingLog::create([
            ...$validated,
            'group_id' => $group->id,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Testing / Experimental log entry recorded.');
    }

    public function exportSummaryToSheet(
        Request $request,
        ResearchGroup $group,
        Survey $survey,
        PaperStructureService $structure
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user->isMemberOf($group), 403);
        abort_unless($survey->group_id === $group->id, 404);

        $validated = $request->validate([
            'chapter_id' => ['required', 'integer', 'exists:paper_chapters,id'],
        ]);

        $chapter = PaperChapter::where('group_id', $group->id)->findOrFail($validated['chapter_id']);
        $analytics = $this->computeSurveyAnalytics($survey);

        $rowsHtml = '';
        foreach ($analytics['questions'] as $qStat) {
            $summaryCell = $qStat['kind'] === 'likert'
                ? 'Mean = '.number_format((float) $qStat['mean'], 2).' (N = '.$analytics['total'].')'
                : $qStat['summary_label'];

            $rowsHtml .= '<tr><td>'.e($qStat['prompt']).'</td><td>'.e(ucfirst($qStat['kind'])).'</td><td>'.e($summaryCell).'</td></tr>';
        }

        $tableHtml = '<table><caption>Table: Summary of Respondent Findings — '.e($survey->title).' (N = '.$analytics['total'].')</caption>'
            .'<thead><tr><th>Indicator / Question</th><th>Measure</th><th>Statistical / Thematic Result</th></tr></thead>'
            .'<tbody>'.$rowsHtml.'</tbody></table>';

        $updatedHtml = trim($chapter->content_html."\n".$tableHtml);
        $blocks = $structure->syncAttributedBlocks($updatedHtml, $chapter->content_json, $user);

        $chapter->update([
            'content_html' => $updatedHtml,
            'content_json' => $blocks,
            'word_count' => str_word_count(strip_tags($updatedHtml)),
            'last_edited_by' => $user->id,
        ]);

        return redirect()
            ->route('sheet.editor', ['group' => $group->id, 'chapter' => $chapter->id])
            ->with('status', 'Survey summary table inserted directly into Paper Sheet!');
    }

    /**
     * @return array{total: int, questions: array<int, array<string, mixed>>}
     */
    private function computeSurveyAnalytics(Survey $survey): array
    {
        $responses = $survey->responses;
        $total = $responses->count();
        $questions = [];

        foreach ($survey->schema_json ?? [] as $q) {
            $qId = $q['id'];
            $kind = $q['kind'] ?? 'text';
            $values = $responses->map(fn ($r) => $r->answers_json[$qId] ?? null)->filter(fn ($v) => $v !== null && $v !== '');

            if ($kind === 'likert') {
                $nums = $values->map(fn ($v) => (float) $v);
                $mean = $nums->isNotEmpty() ? round($nums->avg(), 2) : 0.0;
                $counts = [];
                for ($score = 1; $score <= 5; $score++) {
                    $counts[(string) $score] = $nums->filter(fn ($n) => (int) $n === $score)->count();
                }

                $questions[] = [
                    'id' => $qId,
                    'prompt' => $q['prompt'],
                    'kind' => 'likert',
                    'mean' => $mean,
                    'counts' => $counts,
                    'summary_label' => "Mean {$mean} / 5.00",
                ];
            } elseif ($kind === 'multiple_choice') {
                $counts = [];
                foreach ($q['options'] ?? [] as $opt) {
                    $c = $values->filter(fn ($v) => (string) $v === (string) $opt)->count();
                    $pct = $total > 0 ? round(($c / $total) * 100) : 0;
                    $counts[$opt] = ['count' => $c, 'percent' => $pct];
                }
                $summaryParts = [];
                foreach ($counts as $opt => $stat) {
                    $summaryParts[] = "{$opt}: {$stat['count']} ({$stat['percent']}%)";
                }

                $questions[] = [
                    'id' => $qId,
                    'prompt' => $q['prompt'],
                    'kind' => 'multiple_choice',
                    'counts' => $counts,
                    'summary_label' => implode('; ', $summaryParts) ?: 'No responses yet',
                ];
            } else {
                $questions[] = [
                    'id' => $qId,
                    'prompt' => $q['prompt'],
                    'kind' => 'text',
                    'excerpts' => $values->take(5)->values()->all(),
                    'summary_label' => $values->count().' open-ended qualitative response(s)',
                ];
            }
        }

        return [
            'total' => $total,
            'questions' => $questions,
        ];
    }
}

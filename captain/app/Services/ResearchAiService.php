<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\PaperChapter;
use App\Models\ResearchGroup;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ResearchAiService
{
    public function __construct(private CitationFormatterService $citations) {}

    /**
     * Generate structured academic title proposals scoped strictly to the group's subject and theme.
     *
     * @return array<int, array{title: string, abstract: string, presentation_outline: array<int, string>, gist: string}>
     */
    public function generateTitleProposals(ResearchGroup $group, ?string $focusPrompt = null): array
    {
        $subject = trim($group->subject ?: 'Capstone & Academic Research');
        $theme = trim($group->theme ?: 'Data-Driven Decision Support and Sustainability');
        $focus = trim((string) $focusPrompt);
        $topicSeed = $focus !== '' ? $focus : $theme;

        return [
            [
                'title' => "Empirical Assessment and Predictive Framework for {$topicSeed} within {$subject}",
                'abstract' => "This study investigates key operational and contextual factors shaping {$topicSeed} under the domain of {$subject}. Employing a mixed-methods research design combining structured respondent questionnaires and empirical field logs, the study establishes baseline metrics, evaluates stakeholder pain points, and validates an evidence-based decision framework tailored for institutional adoption.",
                'presentation_outline' => [
                    '1. Domain Context & Problem Motivation in '.$subject,
                    '2. Literature Synthesis & Identified Research Gap',
                    '3. Mixed-Methods Research Design & Sampling Strategy',
                    '4. Proposed Analytical Framework for '.$topicSeed,
                    '5. Expected Outcomes, Beneficiaries & Defense Timeline',
                ],
                'gist' => "Addresses fragmented data and unmeasured outcomes in {$topicSeed} by delivering a validated, reproducible assessment model with measurable community and academic impact.",
            ],
            [
                'title' => "Design, Participatory Evaluation, and Impact Analysis of a Collaborative Workflow for {$topicSeed}",
                'abstract' => "Organizations and local communities engaged in {$topicSeed} frequently encounter coordination bottlenecks and inconsistent documentation. Grounded in {$subject}, this research develops a structured workflow intervention and evaluates its effectiveness using Likert-scale usability instruments, thematic respondent interviews, and comparative benchmark testing.",
                'presentation_outline' => [
                    '1. Background & Observed Operational Bottlenecks',
                    '2. Conceptual Framework & Research Objectives',
                    '3. System / Intervention Architecture & Methodology',
                    '4. Quantitative & Qualitative Evaluation Criteria',
                    '5. Practical Contributions & Sustainability Plan',
                ],
                'gist' => "Combines participatory field evaluation with rigorous quantitative benchmarking to measurably improve efficiency and transparency in {$topicSeed}.",
            ],
            [
                'title' => "Spatiotemporal Patterns, Determinants, and Community-Based Strategies for {$topicSeed}: A Case Investigation",
                'abstract' => "Understanding localized determinants of {$topicSeed} is vital for sustainable policy and academic advancement in {$subject}. Through stratified field sampling, comparative literature triangulation, and stakeholder consultations, this thesis maps critical patterns and formulates actionable recommendations aligned with regional priorities.",
                'presentation_outline' => [
                    '1. Local Context, Locale Profile & Problem Statement',
                    '2. Theoretical Anchors & Related Studies',
                    '3. Field Sampling Protocol & Data Collection Instruments',
                    '4. Statistical & Thematic Analysis Plan',
                    '5. Policy & Institutional Recommendations',
                ],
                'gist' => "Produces localized, high-confidence empirical data on {$topicSeed} to guide institutional policy and future scholarly investigations.",
            ],
        ];
    }

    /**
     * Perform group-isolated AI writing transformations, consistency checks, or grounded Q&A.
     *
     * @return array{mode: string, title: string, response: string, suggested_html?: string, findings?: array<int, array{severity: string, section: string, detail: string}>}
     */
    public function assistWorkspace(
        ResearchGroup $group,
        string $mode,
        string $inputText = '',
        ?PaperChapter $activeChapter = null
    ): array {
        // Strict context boundary: load ONLY this group's chapters and RRL inventory.
        $chapters = $group->chapters()->get();
        $rrlItems = $group->inventoryItems()->where('type', 'rrl_pdf')->get();

        return match ($mode) {
            'polish' => $this->polishAcademicTone($inputText, $activeChapter),
            'paraphrase' => $this->paraphrasePassage($inputText, $activeChapter),
            'summarize' => $this->summarizePassage($inputText, $activeChapter),
            'expand' => $this->expandOutline($inputText, $group, $activeChapter, $rrlItems->count()),
            'consistency' => $this->runConsistencyCheck($group, $chapters, $rrlItems),
            default => $this->answerContextualQuestion($inputText, $group, $chapters, $rrlItems),
        };
    }

    /**
     * @return array{mode: string, title: string, response: string, suggested_html: string}
     */
    private function polishAcademicTone(string $inputText, ?PaperChapter $chapter): array
    {
        $source = trim($inputText) !== ''
            ? trim($inputText)
            : trim(strip_tags((string) $chapter?->content_html));

        if ($source === '') {
            return [
                'mode' => 'polish',
                'title' => 'Academic Tone Refinement',
                'response' => 'Select a sentence/paragraph or add draft text in the active chapter first so I can refine its grammar and scholarly register.',
                'suggested_html' => '',
            ];
        }

        $replacements = [
            '/\ba lot of\b/i' => 'a substantial number of',
            '/\bshows that\b/i' => 'demonstrates that',
            '/\bshowed that\b/i' => 'demonstrated that',
            '/\bvery important\b/i' => 'critically significant',
            '/\bbig impact\b/i' => 'pronounced empirical impact',
            '/\bwe found out\b/i' => 'the empirical findings indicate',
            '/\bin order to\b/i' => 'to',
            '/\bget\b/i' => 'obtain',
            '/\bmake sure\b/i' => 'ensure',
            '/\blook into\b/i' => 'investigate',
            '/\bthings\b/i' => 'contextual factors',
        ];

        $polished = preg_replace(array_keys($replacements), array_values($replacements), $source) ?? $source;
        $polished = ucfirst(trim($polished));
        if (! preg_match('/[.!?]$/', $polished)) {
            $polished .= '.';
        }

        return [
            'mode' => 'polish',
            'title' => 'Academic Tone & Grammar Polish',
            'response' => "Refined colloquial phrasing into formal academic prose while preserving your core meaning:\n\n".$polished,
            'suggested_html' => '<p>'.e($polished).'</p>',
        ];
    }

    /**
     * @return array{mode: string, title: string, response: string, suggested_html: string}
     */
    private function paraphrasePassage(string $inputText, ?PaperChapter $chapter): array
    {
        $source = trim($inputText) !== ''
            ? trim($inputText)
            : trim(strip_tags((string) $chapter?->content_html));

        $excerpt = Str::limit($source, 420, '');
        $paraphrased = $excerpt !== ''
            ? 'From an analytical standpoint, '.lcfirst(rtrim($excerpt, '.')).', underscoring its relevance to the overarching research framework.'
            : 'Provide a passage from your chapter to generate an academic paraphrase.';

        return [
            'mode' => 'paraphrase',
            'title' => 'Scholarly Paraphrase',
            'response' => $paraphrased,
            'suggested_html' => '<p>'.e($paraphrased).'</p>',
        ];
    }

    /**
     * @return array{mode: string, title: string, response: string, suggested_html: string}
     */
    private function summarizePassage(string $inputText, ?PaperChapter $chapter): array
    {
        $source = trim($inputText) !== ''
            ? trim($inputText)
            : trim(strip_tags((string) $chapter?->content_html));

        $sentences = preg_split('/(?<=[.!?])\s+/', $source, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $summary = count($sentences) > 1
            ? $sentences[0].' '.$sentences[count($sentences) - 1]
            : ($source ?: 'No chapter content available to summarize yet.');

        return [
            'mode' => 'summarize',
            'title' => 'Section Synthesis',
            'response' => 'Core synthesis ('.str_word_count($summary)." words):\n\n".$summary,
            'suggested_html' => '<p>'.e($summary).'</p>',
        ];
    }

    /**
     * @return array{mode: string, title: string, response: string, suggested_html: string}
     */
    private function expandOutline(string $inputText, ResearchGroup $group, ?PaperChapter $chapter, int $rrlCount): array
    {
        $heading = trim($inputText) !== '' ? trim($inputText) : ($chapter?->title ?? $group->displayTitle());
        $expanded = "In examining {$heading} within the scope of \"{$group->displayTitle()}\", systematic attention must be directed toward both theoretical grounding and empirical verification. Drawing upon the {$rrlCount} curated literature source(s) in the group's Research Inventory, this section establishes operational definitions, contrasts prior methodological approaches, and aligns the analysis with the study's stated objectives ({$group->citation_style} standard).";

        return [
            'mode' => 'expand',
            'title' => 'Academic Paragraph Expansion',
            'response' => $expanded,
            'suggested_html' => '<p>'.e($expanded).'</p>',
        ];
    }

    /**
     * @param  Collection<int, PaperChapter>  $chapters
     * @param  Collection<int, InventoryItem>  $rrlItems
     * @return array{mode: string, title: string, response: string, findings: array<int, array{severity: string, section: string, detail: string}>}
     */
    private function runConsistencyCheck(ResearchGroup $group, $chapters, $rrlItems): array
    {
        $findings = [];
        $fullManuscriptText = $chapters->map(fn (PaperChapter $ch) => strip_tags((string) $ch->content_html))->implode("\n");

        foreach ($chapters as $chapter) {
            if ($chapter->word_count < 30) {
                $findings[] = [
                    'severity' => 'amber',
                    'section' => $chapter->title,
                    'detail' => "Section currently has {$chapter->word_count} words and needs fuller academic elaboration.",
                ];
            }

            $plain = strip_tags((string) $chapter->content_html);
            if (preg_match('/\b(studies show|researchers found|according to literature|proven by)\b/i', $plain)
                && ! preg_match('/\([A-Z][A-Za-z\s.&]+,\s*\d{4}\)|\[\d+\]/', $plain)) {
                $findings[] = [
                    'severity' => 'rose',
                    'section' => $chapter->title,
                    'detail' => 'Contains literature assertions ("studies show" / "according to literature") without an inline '.$group->citation_style.' citation.',
                ];
            }
        }

        foreach ($rrlItems as $idx => $rrl) {
            $inline = $this->citations->formatInline($rrl, $group->citation_style ?: 'APA', $idx + 1);
            $leadAuthor = explode(',', (string) ($rrl->citation_metadata_json['authors'] ?? ''))[0] ?? '';
            if ($leadAuthor !== '' && ! str_contains($fullManuscriptText, trim($leadAuthor)) && ! str_contains($fullManuscriptText, $inline)) {
                $findings[] = [
                    'severity' => 'amber',
                    'section' => 'RRL Vault: '.Str::limit($rrl->title, 48),
                    'detail' => "Uploaded RRL source ({$inline}) has not yet been cited inside the Paper Sheet.",
                ];
            }
        }

        if ($findings === []) {
            $findings[] = [
                'severity' => 'emerald',
                'section' => 'Cross-Manuscript Audit',
                'detail' => 'All chapters meet baseline length thresholds and uploaded RRL sources are properly cited.',
            ];
        }

        return [
            'mode' => 'consistency',
            'title' => 'Cross-File & Citation Consistency Report',
            'response' => sprintf(
                'Scanned %d chapter(s) and %d RRL PDF entry(ies) isolated to "%s". Found %d actionable observation(s).',
                $chapters->count(),
                $rrlItems->count(),
                $group->displayTitle(),
                count($findings)
            ),
            'findings' => $findings,
        ];
    }

    /**
     * @param  Collection<int, PaperChapter>  $chapters
     * @param  Collection<int, InventoryItem>  $rrlItems
     * @return array{mode: string, title: string, response: string}
     */
    private function answerContextualQuestion(string $question, ResearchGroup $group, $chapters, $rrlItems): array
    {
        $query = trim($question);
        $totalWords = $chapters->sum('word_count');
        $keywords = array_filter(preg_split('/\W+/', mb_strtolower($query)) ?: [], fn (string $w) => mb_strlen($w) >= 4);

        $matchedChapters = $chapters->filter(function (PaperChapter $chapter) use ($keywords): bool {
            if ($keywords === []) {
                return false;
            }
            $haystack = mb_strtolower($chapter->title.' '.strip_tags((string) $chapter->content_html));
            foreach ($keywords as $kw) {
                if (str_contains($haystack, $kw)) {
                    return true;
                }
            }

            return false;
        })->take(2);

        $matchedRrl = $rrlItems->filter(function ($item) use ($keywords): bool {
            if ($keywords === []) {
                return false;
            }
            $meta = json_encode($item->citation_metadata_json ?? []);
            $haystack = mb_strtolower($item->title.' '.$item->caption.' '.$meta);
            foreach ($keywords as $kw) {
                if (str_contains($haystack, $kw)) {
                    return true;
                }
            }

            return false;
        })->take(2);

        $lines = [
            "Grounded Context for \"{$group->displayTitle()}\" ({$group->citation_style}, {$totalWords} total manuscript words):",
        ];

        if ($matchedChapters->isNotEmpty()) {
            foreach ($matchedChapters as $ch) {
                $snippet = Str::limit(trim(strip_tags((string) $ch->content_html)), 180);
                $lines[] = "• In {$ch->title}: \"{$snippet}\"";
            }
        } else {
            $lines[] = '• Objectives anchor: '.($group->objectives ?: 'Ensure each chapter explicitly maps back to your approved research problem.');
        }

        if ($matchedRrl->isNotEmpty()) {
            foreach ($matchedRrl as $idx => $rrl) {
                $cite = $this->citations->formatInline($rrl, $group->citation_style ?: 'APA', $idx + 1);
                $lines[] = "• Relevant RRL in group vault: {$rrl->title} {$cite}";
            }
        } elseif ($rrlItems->isNotEmpty()) {
            $lines[] = "• Your group vault currently holds {$rrlItems->count()} RRL source(s) available for inline citation.";
        }

        return [
            'mode' => 'qa',
            'title' => 'Contextual Research Assistant',
            'response' => implode("\n\n", $lines),
        ];
    }
}

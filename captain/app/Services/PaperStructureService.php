<?php

namespace App\Services;

use App\Models\ChatChannel;
use App\Models\PaperChapter;
use App\Models\ResearchGroup;
use App\Models\User;

class PaperStructureService
{
    public function initializeDefaultChannels(ResearchGroup $group): void
    {
        $defaults = [
            ['name' => 'general', 'slug' => 'general', 'description' => 'General team coordination and updates'],
            ['name' => 'drafting', 'slug' => 'drafting', 'description' => 'Chapter writing, citations, and Paper Sheet sync'],
            ['name' => 'revisions', 'slug' => 'revisions', 'description' => 'Panel feedback, peer reviews, and edit requests'],
            ['name' => 'adviser', 'slug' => 'adviser', 'description' => 'Direct consultation channel with Research Adviser'],
        ];

        foreach ($defaults as $channel) {
            ChatChannel::firstOrCreate(
                ['group_id' => $group->id, 'slug' => $channel['slug']],
                ['name' => $channel['name'], 'description' => $channel['description']]
            );
        }
    }

    public function scaffoldFormat(ResearchGroup $group, string $format, User $author): void
    {
        if ($group->chapters()->exists()) {
            return;
        }

        $templates = $this->getTemplateTree($format, $group);

        foreach ($templates as $index => $chapterData) {
            $blocks = $this->buildInitialBlocks($chapterData['placeholder'], $author);
            $parent = PaperChapter::create([
                'group_id' => $group->id,
                'parent_id' => null,
                'title' => $chapterData['title'],
                'order_index' => $index,
                'content_html' => '<p>'.e($chapterData['placeholder']).'</p>',
                'content_json' => $blocks,
                'word_count' => str_word_count($chapterData['placeholder']),
                'last_edited_by' => $author->id,
            ]);

            foreach ($chapterData['children'] ?? [] as $subIndex => $subData) {
                $subBlocks = $this->buildInitialBlocks($subData['placeholder'], $author);
                PaperChapter::create([
                    'group_id' => $group->id,
                    'parent_id' => $parent->id,
                    'title' => $subData['title'],
                    'order_index' => $subIndex,
                    'content_html' => '<p>'.e($subData['placeholder']).'</p>',
                    'content_json' => $subBlocks,
                    'word_count' => str_word_count($subData['placeholder']),
                    'last_edited_by' => $author->id,
                ]);
            }
        }
    }

    /**
     * Synchronize HTML content into attributed paragraph/table/figure blocks, preserving original authors
     * when blocks remain unchanged and recording the current editor on modified or newly added blocks.
     *
     * @param  array<int, array<string, mixed>>|null  $existingBlocks
     * @return array<int, array<string, mixed>>
     */
    public function syncAttributedBlocks(string $html, ?array $existingBlocks, User $editor): array
    {
        $existingBySignature = [];
        foreach ($existingBlocks ?? [] as $block) {
            $sig = md5(trim((string) ($block['text'] ?? '')));
            if ($sig !== '' && ! isset($existingBySignature[$sig])) {
                $existingBySignature[$sig] = $block;
            }
        }

        $blocks = [];
        $normalized = preg_replace('/<(p|h1|h2|h3|blockquote|li|table|figure)[^>]*>(.*?)<\/\1>/is', "\n[[BLOCK:$1]]$2[[/BLOCK]]\n", $html) ?? $html;

        if (preg_match_all('/\[\[BLOCK:([a-z0-9]+)\]\](.*?)\[\[\/BLOCK\]\]/is', $normalized, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $idx => $match) {
                $tag = mb_strtolower($match[1]);
                $innerHtml = trim($match[2]);
                $plainText = trim(html_entity_decode(strip_tags($innerHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                if ($plainText === '' && $tag !== 'figure' && $tag !== 'table') {
                    continue;
                }

                $sig = md5($plainText);
                $prior = $existingBySignature[$sig] ?? null;

                $blocks[] = [
                    'id' => $prior['id'] ?? ('blk_'.($idx + 1).'_'.substr(md5($plainText.$idx), 0, 6)),
                    'type' => $tag,
                    'html' => "<{$tag}>{$innerHtml}</{$tag}>",
                    'text' => $plainText,
                    'word_count' => max(1, str_word_count($plainText)),
                    'author_id' => $prior['author_id'] ?? $editor->id,
                    'author_name' => $prior['author_name'] ?? $editor->name,
                    'last_editor_id' => $prior ? ($prior['last_editor_id'] ?? $prior['author_id']) : $editor->id,
                    'last_editor_name' => $prior ? ($prior['last_editor_name'] ?? $prior['author_name']) : $editor->name,
                    'updated_at' => $prior ? ($prior['updated_at'] ?? now()->toIso8601String()) : now()->toIso8601String(),
                ];
            }
        }

        if ($blocks === [] && trim(strip_tags($html)) !== '') {
            $plainText = trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $blocks[] = [
                'id' => 'blk_1',
                'type' => 'p',
                'html' => '<p>'.e($plainText).'</p>',
                'text' => $plainText,
                'word_count' => max(1, str_word_count($plainText)),
                'author_id' => $editor->id,
                'author_name' => $editor->name,
                'last_editor_id' => $editor->id,
                'last_editor_name' => $editor->name,
                'updated_at' => now()->toIso8601String(),
            ];
        }

        return $blocks;
    }

    /**
     * Compute authorship contribution breakdown across all chapters in the group.
     *
     * @return array<int, array{user_id: int, name: string, blocks: int, words: int, percentage: int}>
     */
    public function calculateContributionBreakdown(ResearchGroup $group): array
    {
        $chapters = $group->relationLoaded('chapters') ? $group->chapters : $group->chapters()->get();
        $stats = [];
        $totalWords = 0;

        foreach ($chapters as $chapter) {
            foreach ($chapter->content_json ?? [] as $block) {
                $authorId = (int) ($block['author_id'] ?? $chapter->last_edited_by ?? $group->created_by);
                $authorName = (string) ($block['author_name'] ?? 'Researcher');
                $words = (int) ($block['word_count'] ?? max(1, str_word_count((string) ($block['text'] ?? ''))));

                if (! isset($stats[$authorId])) {
                    $stats[$authorId] = [
                        'user_id' => $authorId,
                        'name' => $authorName,
                        'blocks' => 0,
                        'words' => 0,
                        'percentage' => 0,
                    ];
                }

                $stats[$authorId]['blocks']++;
                $stats[$authorId]['words'] += $words;
                $totalWords += $words;
            }
        }

        if ($totalWords > 0) {
            foreach ($stats as &$entry) {
                $entry['percentage'] = (int) round(($entry['words'] / $totalWords) * 100);
            }
            unset($entry);
        }

        usort($stats, fn (array $a, array $b) => $b['words'] <=> $a['words']);

        return array_values($stats);
    }

    public function calculateProgressPercentage(ResearchGroup $group): int
    {
        if ($group->phase === 'published' || $group->phase === 'defended') {
            return 100;
        }

        if ($group->phase === 'proposal') {
            $proposalCount = $group->titleProposals()->count();

            return min(25, 10 + ($proposalCount * 5));
        }

        if ($group->phase === 'setup') {
            return 35;
        }

        $chapters = $group->relationLoaded('chapters') ? $group->chapters : $group->chapters()->get();
        $tasks = $group->relationLoaded('tasks') ? $group->tasks : $group->tasks()->get();
        $rrlCount = $group->inventoryItems()->where('type', 'rrl_pdf')->count();
        $versionCount = $group->versions()->count();

        $totalChapters = max(1, $chapters->count());
        $SubstantialChapters = $chapters->filter(fn (PaperChapter $ch) => $ch->word_count >= 25)->count();
        $chapterScore = ($SubstantialChapters / $totalChapters) * 45;

        $approvedTasks = $tasks->where('approval_status', 'approved');
        $taskScore = $approvedTasks->count() > 0
            ? ($approvedTasks->where('status', 'done')->count() / $approvedTasks->count()) * 20
            : 10;

        $assetScore = min(10, $rrlCount * 3.5) + min(5, $versionCount * 2.5);
        $baseScore = 20;

        return max(15, min(98, (int) round($baseScore + $chapterScore + $taskScore + $assetScore)));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildInitialBlocks(string $text, User $author): array
    {
        return [[
            'id' => 'blk_init_'.substr(md5($text), 0, 6),
            'type' => 'p',
            'html' => '<p>'.e($text).'</p>',
            'text' => $text,
            'word_count' => max(1, str_word_count($text)),
            'author_id' => $author->id,
            'author_name' => $author->name,
            'last_editor_id' => $author->id,
            'last_editor_name' => $author->name,
            'updated_at' => now()->toIso8601String(),
        ]];
    }

    /**
     * @return array<int, array{title: string, placeholder: string, children?: array<int, array{title: string, placeholder: string}>}>
     */
    private function getTemplateTree(string $format, ResearchGroup $group): array
    {
        $title = $group->displayTitle();

        return match ($format) {
            'imrad' => [
                [
                    'title' => 'Abstract',
                    'placeholder' => "Concise summary of the research background, methods, key findings, and implications for \"{$title}\".",
                ],
                [
                    'title' => '1. Introduction',
                    'placeholder' => 'Establish the research context, problem statement, literature gap, and primary objectives.',
                    'children' => [
                        ['title' => '1.1 Background & Rationale', 'placeholder' => 'Contextualize the domain problem and significance.'],
                        ['title' => '1.2 Research Objectives', 'placeholder' => $group->objectives ?: 'Enumerate specific, measurable research objectives.'],
                    ],
                ],
                [
                    'title' => '2. Methodology',
                    'placeholder' => 'Detail the research design, sampling frame, data collection instruments, and analytical procedures.',
                ],
                [
                    'title' => '3. Results',
                    'placeholder' => 'Present empirical findings accompanied by captioned tables and figures from the Inventory.',
                ],
                [
                    'title' => '4. Discussion & Conclusion',
                    'placeholder' => 'Interpret findings relative to cited RRL studies, note limitations, and state actionable recommendations.',
                ],
            ],
            'thematic' => [
                ['title' => 'Abstract', 'placeholder' => "Executive synthesis of \"{$title}\"."],
                ['title' => 'Theme I: Conceptual & Theoretical Foundations', 'placeholder' => 'Core theoretical frameworks and foundational literature.'],
                ['title' => 'Theme II: Field Context & Empirical Investigation', 'placeholder' => 'Contextual observations, survey outcomes, and thematic coding.'],
                ['title' => 'Theme III: Synthesis, Framework & Recommendations', 'placeholder' => 'Integrative insights and scholarly recommendations.'],
            ],
            'custom' => [
                ['title' => 'Abstract', 'placeholder' => "Summary of \"{$title}\"."],
                ['title' => 'Section 1: Overview & Objectives', 'placeholder' => $group->objectives ?: 'Begin drafting your primary section content here.'],
                ['title' => 'Section 2: Core Study & Findings', 'placeholder' => 'Document analysis, tables, and empirical results.'],
            ],
            default => [
                [
                    'title' => 'Abstract',
                    'placeholder' => "Structured academic abstract summarizing \"{$title}\".",
                ],
                [
                    'title' => 'Chapter 1: The Problem and Its Background',
                    'placeholder' => 'Introduce the overarching research context and problem domain.',
                    'children' => [
                        ['title' => '1.1 Background of the Study', 'placeholder' => 'Discuss current conditions, local and global context, and motivation.'],
                        ['title' => '1.2 Statement of the Problem', 'placeholder' => $group->objectives ?: 'State the general problem and specific research questions.'],
                        ['title' => '1.3 Scope and Delimitation', 'placeholder' => 'Clarify boundaries, target locale, timeframe, and respondents.'],
                    ],
                ],
                [
                    'title' => 'Chapter 2: Review of Related Literature and Studies',
                    'placeholder' => 'Synthesize scholarly sources from your Group RRL Inventory using inline citations.',
                ],
                [
                    'title' => 'Chapter 3: Research Methodology',
                    'placeholder' => 'Describe the research design, locale, sampling method, instruments, and statistical treatment.',
                ],
                [
                    'title' => 'Chapter 4: Presentation, Analysis, and Interpretation of Data',
                    'placeholder' => 'Present survey tallies, experimental logs, tables, and captioned figures.',
                ],
                [
                    'title' => 'Chapter 5: Summary, Conclusions, and Recommendations',
                    'placeholder' => 'Summarize key findings, formulate conclusions aligned with objectives, and propose recommendations.',
                ],
            ],
        };
    }
}

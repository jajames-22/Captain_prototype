<?php

namespace App\Services;

use App\Models\InventoryItem;
use Illuminate\Support\Collection;

class CitationFormatterService
{
    public function formatInline(InventoryItem $item, string $style = 'APA', int $index = 1): string
    {
        $meta = $item->citation_metadata_json ?? [];
        $authors = trim((string) ($meta['authors'] ?? 'Unknown Author'));
        $year = trim((string) ($meta['year'] ?? 'n.d.'));
        $pages = trim((string) ($meta['pages'] ?? ''));
        $leadAuthor = $this->extractLeadSurname($authors);
        $hasMultipleAuthors = str_contains($authors, ',') && (substr_count($authors, ',') > 1 || str_contains($authors, '&') || str_contains(mb_strtolower($authors), ' and '));
        $authorLabel = $hasMultipleAuthors ? "{$leadAuthor} et al." : $leadAuthor;

        return match (mb_strtoupper($style)) {
            'IEEE' => "[{$index}]",
            'MLA' => $pages !== '' ? "({$authorLabel} {$pages})" : "({$authorLabel})",
            'CHICAGO' => $pages !== '' ? "({$authorLabel} {$year}, {$pages})" : "({$authorLabel} {$year})",
            default => "({$authorLabel}, {$year})",
        };
    }

    public function formatReference(InventoryItem $item, string $style = 'APA', int $index = 1): string
    {
        $meta = $item->citation_metadata_json ?? [];
        $authors = trim((string) ($meta['authors'] ?? 'Unknown Author'));
        $year = trim((string) ($meta['year'] ?? 'n.d.'));
        $title = trim((string) ($item->title ?: ($meta['title'] ?? 'Untitled Source')));
        $journal = trim((string) ($meta['journal'] ?? 'Academic Repository'));
        $volume = trim((string) ($meta['volume'] ?? ''));
        $issue = trim((string) ($meta['issue'] ?? ''));
        $pages = trim((string) ($meta['pages'] ?? ''));
        $doi = trim((string) ($meta['doi'] ?? ''));
        $url = trim((string) ($meta['url'] ?? ''));

        $doiOrUrl = $doi !== '' ? 'https://doi.org/'.ltrim($doi, 'https://doi.org/') : $url;

        return match (mb_strtoupper($style)) {
            'MLA' => trim(sprintf(
                '%s. "%s." %s%s%s, %s%s.%s',
                rtrim($authors, '.'),
                rtrim($title, '.'),
                $journal,
                $volume !== '' ? ", vol. {$volume}" : '',
                $issue !== '' ? ", no. {$issue}" : '',
                $year,
                $pages !== '' ? ", pp. {$pages}" : '',
                $doiOrUrl !== '' ? " {$doiOrUrl}" : ''
            )),
            'CHICAGO' => trim(sprintf(
                '%s. %s. "%s." %s%s%s%s.%s',
                rtrim($authors, '.'),
                $year,
                rtrim($title, '.'),
                $journal,
                $volume !== '' ? " {$volume}" : '',
                $issue !== '' ? ", no. {$issue}" : '',
                $pages !== '' ? ": {$pages}" : '',
                $doiOrUrl !== '' ? " {$doiOrUrl}." : ''
            )),
            'IEEE' => trim(sprintf(
                '[%d] %s, "%s," %s%s%s%s, %s.%s',
                $index,
                rtrim($authors, '.'),
                rtrim($title, '.'),
                $journal,
                $volume !== '' ? ", vol. {$volume}" : '',
                $issue !== '' ? ", no. {$issue}" : '',
                $pages !== '' ? ", pp. {$pages}" : '',
                $year,
                $doiOrUrl !== '' ? " {$doiOrUrl}" : ''
            )),
            default => trim(sprintf(
                '%s (%s). %s. %s%s%s%s.%s',
                rtrim($authors, '.'),
                $year,
                rtrim($title, '.'),
                $journal,
                $volume !== '' ? ", {$volume}" : '',
                $issue !== '' ? "({$issue})" : '',
                $pages !== '' ? ", {$pages}" : '',
                $doiOrUrl !== '' ? " {$doiOrUrl}" : ''
            )),
        };
    }

    /**
     * @param  Collection<int, InventoryItem>  $rrlItems
     * @return array<int, array{id: int, inline: string, reference: string, title: string}>
     */
    public function compileBibliography(Collection $rrlItems, string $style = 'APA'): array
    {
        $sorted = mb_strtoupper($style) === 'IEEE'
            ? $rrlItems->values()
            : $rrlItems->sortBy(fn (InventoryItem $item) => mb_strtolower((string) ($item->citation_metadata_json['authors'] ?? $item->title)))->values();

        $compiled = [];
        foreach ($sorted as $idx => $item) {
            $number = $idx + 1;
            $compiled[] = [
                'id' => $item->id,
                'title' => $item->title,
                'inline' => $this->formatInline($item, $style, $number),
                'reference' => $this->formatReference($item, $style, $number),
            ];
        }

        return $compiled;
    }

    private function extractLeadSurname(string $authors): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $authors) ?? $authors);
        if (str_contains($clean, ',')) {
            return trim(explode(',', $clean)[0]);
        }

        $firstAuthor = preg_split('/\s+(?:&|and)\s+/i', $clean)[0] ?? $clean;
        $parts = explode(' ', trim($firstAuthor));

        return end($parts) ?: 'Author';
    }
}

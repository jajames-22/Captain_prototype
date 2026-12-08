<?php

namespace App\Services;

use App\Models\PaperChapter;
use App\Models\ResearchGroup;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class DocxCompilerService
{
    /** @var array<int, array{rId: string, target: string, absPath: string, contentType: string, ext: string}> */
    private array $embeddedImages = [];

    private int $imageCounter = 1;

    public function __construct(private CitationFormatterService $citations) {}

    public function compileToTempFile(ResearchGroup $group): string
    {
        $this->embeddedImages = [];
        $this->imageCounter = 1;

        $group->load(['rootChapters.children', 'researchers', 'advisers', 'inventoryItems']);

        $tempDir = storage_path('app/private/exports');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $filePath = $tempDir.'/captain_manuscript_'.$group->id.'_'.time().'.docx';
        $zip = new ZipArchive;

        if ($zip->open($filePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to initialize .docx archive.');
        }

        $documentXml = $this->buildDocumentXml($group);

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('word/_rels/document.xml.rels', $this->buildDocumentRelsXml());
        $zip->addFromString('word/styles.xml', $this->buildStylesXml());
        $zip->addFromString('word/document.xml', $documentXml);

        foreach ($this->embeddedImages as $image) {
            if (is_file($image['absPath'])) {
                $zip->addFile($image['absPath'], 'word/'.$image['target']);
            }
        }

        $zip->close();

        return $filePath;
    }

    private function buildDocumentXml(ResearchGroup $group): string
    {
        $body = '';

        // Title Block
        $body .= $this->makeParagraph($group->displayTitle(), 'Title', 'center');
        $authors = $group->researchers->pluck('name')->implode(', ');
        if ($authors !== '') {
            $body .= $this->makeParagraph($authors, 'Subtitle', 'center');
        }
        if ($group->department || $group->subject) {
            $deptLine = trim(implode(' • ', array_filter([$group->department, $group->subject])));
            $body .= $this->makeParagraph($deptLine, 'Normal', 'center');
        }
        $adviser = $group->advisers->first();
        if ($adviser) {
            $body .= $this->makeParagraph('Research Adviser: '.$adviser->name, 'Normal', 'center');
        }
        $body .= $this->makePageBreak();

        // Chapters & Subsections
        foreach ($group->rootChapters as $chapter) {
            $body .= $this->renderChapterXml($chapter, 1);
            foreach ($chapter->children as $subChapter) {
                $body .= $this->renderChapterXml($subChapter, 2);
            }
        }

        // Auto-compiled References section
        $rrlItems = $group->inventoryItems->where('type', 'rrl_pdf')->values();
        if ($rrlItems->isNotEmpty()) {
            $body .= $this->makePageBreak();
            $body .= $this->makeParagraph('References ('.($group->citation_style ?: 'APA').')', 'Heading1', 'left');
            $compiled = $this->citations->compileBibliography($rrlItems, $group->citation_style ?: 'APA');
            foreach ($compiled as $entry) {
                $body .= $this->makeParagraph($entry['reference'], 'ReferenceItem', 'both');
            }
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
            .'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
            .'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            .'xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<w:body>'
            .$body
            .'<w:sectPr>'
            .'<w:pgSz w:w="12240" w:h="15840"/>'
            .'<w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1800" w:header="720" w:footer="720" w:gutter="0"/>'
            .'</w:sectPr>'
            .'</w:body>'
            .'</w:document>';
    }

    private function renderChapterXml(PaperChapter $chapter, int $level): string
    {
        $style = $level === 1 ? 'Heading1' : 'Heading2';
        $xml = $this->makeParagraph($chapter->title, $style, 'left');

        $html = trim((string) $chapter->content_html);
        if ($html === '') {
            return $xml;
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        @$dom->loadHTML('<?xml encoding="utf-8" ?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $wrapper = $dom->getElementsByTagName('div')->item(0);

        if (! $wrapper) {
            return $xml.$this->makeParagraph(strip_tags($html), 'Normal', 'both');
        }

        foreach ($wrapper->childNodes as $node) {
            $xml .= $this->convertDomNodeToOoxml($node);
        }

        return $xml;
    }

    private function convertDomNodeToOoxml(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            $text = trim($node->textContent);

            return $text !== '' ? $this->makeParagraph($text, 'Normal', 'both') : '';
        }

        if (! ($node instanceof DOMElement)) {
            return '';
        }

        $tag = mb_strtolower($node->tagName);
        $align = $this->extractAlignment($node);

        return match ($tag) {
            'h1', 'h2' => $this->makeParagraph(trim($node->textContent), 'Heading2', $align ?: 'left'),
            'h3', 'h4' => $this->makeParagraph(trim($node->textContent), 'Heading3', $align ?: 'left'),
            'ul', 'ol' => $this->convertListToOoxml($node, $tag === 'ol'),
            'table' => $this->convertTableToOoxml($node),
            'figure' => $this->convertFigureToOoxml($node),
            'div' => $this->convertContainerChildren($node),
            default => $this->convertRichParagraphToOoxml($node, 'Normal', $align ?: 'both'),
        };
    }

    private function convertContainerChildren(DOMElement $element): string
    {
        $xml = '';
        foreach ($element->childNodes as $child) {
            $xml .= $this->convertDomNodeToOoxml($child);
        }

        return $xml;
    }

    private function convertListToOoxml(DOMElement $listNode, bool $ordered): string
    {
        $xml = '';
        $idx = 1;
        foreach ($listNode->childNodes as $li) {
            if ($li instanceof DOMElement && mb_strtolower($li->tagName) === 'li') {
                $prefix = $ordered ? "{$idx}. " : '• ';
                $xml .= $this->makeParagraph($prefix.trim($li->textContent), 'ListParagraph', 'left');
                $idx++;
            }
        }

        return $xml;
    }

    private function convertTableToOoxml(DOMElement $tableNode): string
    {
        $xml = '';
        $captions = $tableNode->getElementsByTagName('caption');
        if ($captions->length > 0) {
            $captionText = trim($captions->item(0)->textContent);
            if ($captionText !== '') {
                $xml .= $this->makeParagraph($captionText, 'Caption', 'left');
            }
        }

        $rowsXml = '';
        $rows = $tableNode->getElementsByTagName('tr');
        foreach ($rows as $rowIndex => $tr) {
            $cellsXml = '';
            foreach ($tr->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array(mb_strtolower($cell->tagName), ['th', 'td'], true)) {
                    $isHeader = mb_strtolower($cell->tagName) === 'th' || $rowIndex === 0;
                    $cellText = $this->xmlEscape(trim($cell->textContent));
                    $shading = $isHeader ? '<w:shd w:val="clear" w:color="auto" w:fill="EDE9FE"/>' : '';
                    $bold = $isHeader ? '<w:b/>' : '';
                    $cellsXml .= '<w:tc>'
                        .'<w:tcPr><w:tcW w:w="2800" w:type="dxa"/>'.$shading.'</w:tcPr>'
                        .'<w:p><w:r><w:rPr>'.$bold.'<w:sz w:val="22"/></w:rPr><w:t xml:space="preserve">'.$cellText.'</w:t></w:r></w:p>'
                        .'</w:tc>';
                }
            }

            if ($cellsXml !== '') {
                $rowsXml .= '<w:tr>'.$cellsXml.'</w:tr>';
            }
        }

        if ($rowsXml === '') {
            return $xml;
        }

        return $xml.'<w:tbl>'
            .'<w:tblPr>'
            .'<w:tblW w:w="5000" w:type="pct"/>'
            .'<w:tblBorders>'
            .'<w:top w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:left w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:bottom w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:right w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>'
            .'</w:tblBorders>'
            .'</w:tblPr>'
            .$rowsXml
            .'</w:tbl>'
            .$this->makeParagraph('', 'Normal', 'left');
    }

    private function convertFigureToOoxml(DOMElement $figureNode): string
    {
        $xml = '';
        $imgs = $figureNode->getElementsByTagName('img');
        if ($imgs->length > 0) {
            $src = $imgs->item(0)->getAttribute('src');
            $absPath = $this->resolveLocalImagePath($src);
            if ($absPath && is_file($absPath)) {
                $rId = $this->registerEmbeddedImage($absPath);
                $xml .= $this->makeDrawingParagraph($rId);
            }
        }

        $captions = $figureNode->getElementsByTagName('figcaption');
        if ($captions->length > 0) {
            $captionText = trim($captions->item(0)->textContent);
            if ($captionText !== '') {
                $xml .= $this->makeParagraph($captionText, 'Caption', 'center');
            }
        }

        return $xml;
    }

    private function convertRichParagraphToOoxml(DOMElement $element, string $style, string $align): string
    {
        $runs = $this->collectInlineRuns($element, ['b' => false, 'i' => false, 'u' => false]);
        if ($runs === '') {
            return '';
        }

        return '<w:p>'
            .'<w:pPr><w:pStyle w:val="'.$style.'"/><w:jc w:val="'.$align.'"/></w:pPr>'
            .$runs
            .'</w:p>';
    }

    /**
     * @param  array{b: bool, i: bool, u: bool}  $flags
     */
    private function collectInlineRuns(DOMNode $node, array $flags): string
    {
        $xml = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $text = $child->textContent;
                if ($text !== '') {
                    $rPr = '<w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:sz w:val="24"/>';
                    if ($flags['b']) {
                        $rPr .= '<w:b/>';
                    }
                    if ($flags['i']) {
                        $rPr .= '<w:i/>';
                    }
                    if ($flags['u']) {
                        $rPr .= '<w:u w:val="single"/>';
                    }
                    $xml .= '<w:r><w:rPr>'.$rPr.'</w:rPr><w:t xml:space="preserve">'.$this->xmlEscape($text).'</w:t></w:r>';
                }
            } elseif ($child instanceof DOMElement) {
                $tag = mb_strtolower($child->tagName);
                $nextFlags = $flags;
                if (in_array($tag, ['b', 'strong'], true)) {
                    $nextFlags['b'] = true;
                }
                if (in_array($tag, ['i', 'em'], true)) {
                    $nextFlags['i'] = true;
                }
                if ($tag === 'u') {
                    $nextFlags['u'] = true;
                }
                if ($tag === 'br') {
                    $xml .= '<w:r><w:br/></w:r>';
                } else {
                    $xml .= $this->collectInlineRuns($child, $nextFlags);
                }
            }
        }

        return $xml;
    }

    private function extractAlignment(DOMElement $element): ?string
    {
        $styleAttr = mb_strtolower($element->getAttribute('style'));
        $alignAttr = mb_strtolower($element->getAttribute('align'));

        foreach (['center' => 'center', 'right' => 'right', 'justify' => 'both', 'left' => 'left'] as $css => $ooxml) {
            if ($alignAttr === $css || str_contains($styleAttr, "text-align: {$css}") || str_contains($styleAttr, "text-align:{$css}")) {
                return $ooxml;
            }
        }

        return null;
    }

    private function resolveLocalImagePath(string $src): ?string
    {
        if ($src === '') {
            return null;
        }

        $pathPart = parse_url($src, PHP_URL_PATH) ?: $src;
        $trimmed = ltrim(rawurldecode($pathPart), '/');

        if (str_starts_with($trimmed, 'storage/')) {
            $relative = substr($trimmed, strlen('storage/'));
            $candidate = Storage::disk('public')->path($relative);
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        $publicCandidate = public_path($trimmed);

        return is_file($publicCandidate) ? $publicCandidate : null;
    }

    private function registerEmbeddedImage(string $absPath): string
    {
        $ext = mb_strtolower(pathinfo($absPath, PATHINFO_EXTENSION) ?: 'png');
        if ($ext === 'jpg') {
            $ext = 'jpeg';
        }
        $contentType = match ($ext) {
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        $idx = $this->imageCounter++;
        $rId = 'rIdImg'.$idx;
        $target = "media/image{$idx}.{$ext}";

        $this->embeddedImages[] = [
            'rId' => $rId,
            'target' => $target,
            'absPath' => $absPath,
            'contentType' => $contentType,
            'ext' => $ext,
        ];

        return $rId;
    }

    private function makeDrawingParagraph(string $rId): string
    {
        $cx = 4114800; // ~4.5 inches
        $cy = 2743200; // ~3.0 inches

        return '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:drawing>'
            .'<wp:inline distT="0" distB="0" distL="0" distR="0">'
            .'<wp:extent cx="'.$cx.'" cy="'.$cy.'"/>'
            .'<wp:docPr id="1" name="Picture"/>'
            .'<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:pic>'
            .'<pic:nvPicPr><pic:cNvPr id="0" name="Image"/><pic:cNvPicPr/></pic:nvPicPr>'
            .'<pic:blipFill><a:blip r:embed="'.$rId.'"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            .'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            .'</pic:pic>'
            .'</a:graphicData></a:graphic>'
            .'</wp:inline>'
            .'</w:drawing></w:r></w:p>';
    }

    private function makeParagraph(string $text, string $style = 'Normal', string $align = 'both'): string
    {
        return '<w:p>'
            .'<w:pPr><w:pStyle w:val="'.$style.'"/><w:jc w:val="'.$align.'"/></w:pPr>'
            .'<w:r><w:t xml:space="preserve">'.$this->xmlEscape($text).'</w:t></w:r>'
            .'</w:p>';
    }

    private function makePageBreak(): string
    {
        return '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
    }

    private function buildContentTypesXml(): string
    {
        $defaults = '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="png" ContentType="image/png"/>'
            .'<Default Extension="jpeg" ContentType="image/jpeg"/>'
            .'<Default Extension="gif" ContentType="image/gif"/>'
            .'<Default Extension="webp" ContentType="image/webp"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .$defaults
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            .'</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>';
    }

    private function buildDocumentRelsXml(): string
    {
        $rels = '<Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        foreach ($this->embeddedImages as $img) {
            $rels .= '<Relationship Id="'.$img['rId'].'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="'.$img['target'].'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:style w:type="paragraph" w:default="1" w:styleId="Normal">'
            .'<w:name w:val="Normal"/><w:pPr><w:spacing w:after="160" w:line="360" w:lineRule="auto"/></w:pPr>'
            .'<w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:sz w:val="24"/></w:rPr>'
            .'</w:style>'
            .'<w:style w:type="paragraph" w:styleId="Title">'
            .'<w:name w:val="Title"/><w:pPr><w:spacing w:before="480" w:after="240"/></w:pPr>'
            .'<w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:b/><w:sz w:val="36"/></w:rPr>'
            .'</w:style>'
            .'<w:style w:type="paragraph" w:styleId="Subtitle">'
            .'<w:name w:val="Subtitle"/><w:pPr><w:spacing w:after="120"/></w:pPr>'
            .'<w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:i/><w:sz w:val="26"/></w:rPr>'
            .'</w:style>'
            .'<w:style w:type="paragraph" w:styleId="Heading1">'
            .'<w:name w:val="heading 1"/><w:pPr><w:spacing w:before="320" w:after="160"/></w:pPr>'
            .'<w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:b/><w:sz w:val="28"/></w:rPr>'
            .'</w:style>'
            .'<w:style w:type="paragraph" w:styleId="Heading2">'
            .'<w:name w:val="heading 2"/><w:pPr><w:spacing w:before="240" w:after="120"/></w:pPr>'
            .'<w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:b/><w:sz w:val="26"/></w:rPr>'
            .'</w:style>'
            .'<w:style w:type="paragraph" w:styleId="Heading3">'
            .'<w:name w:val="heading 3"/><w:pPr><w:spacing w:before="180" w:after="80"/></w:pPr>'
            .'<w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:b/><w:i/><w:sz w:val="24"/></w:rPr>'
            .'</w:style>'
            .'<w:style w:type="paragraph" w:styleId="Caption">'
            .'<w:name w:val="caption"/><w:pPr><w:spacing w:before="80" w:after="180"/></w:pPr>'
            .'<w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:i/><w:sz w:val="20"/></w:rPr>'
            .'</w:style>'
            .'<w:style w:type="paragraph" w:styleId="ListParagraph">'
            .'<w:name w:val="List Paragraph"/><w:pPr><w:ind w:left="720"/><w:spacing w:after="80" w:line="360"/></w:pPr>'
            .'<w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:sz w:val="24"/></w:rPr>'
            .'</w:style>'
            .'<w:style w:type="paragraph" w:styleId="ReferenceItem">'
            .'<w:name w:val="Reference Item"/><w:pPr><w:ind w:left="720" w:hanging="720"/><w:spacing w:after="160" w:line="360"/></w:pPr>'
            .'<w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:sz w:val="24"/></w:rPr>'
            .'</w:style>'
            .'</w:styles>';
    }

    private function xmlEscape(string $value): string
    {
        $clean = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value) ?? $value;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

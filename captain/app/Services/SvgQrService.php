<?php

namespace App\Services;

class SvgQrService
{
    /**
     * Render a crisp deterministic inline SVG finder-pattern QR matrix badge for group invite links/codes
     * with zero external network dependencies.
     */
    public function renderInviteSvg(string $payload, int $size = 168): string
    {
        $grid = 21;
        $hash = hash('sha256', $payload).hash('sha256', 'captain:'.$payload);
        $bits = '';
        for ($i = 0; $i < strlen($hash); $i++) {
            $bits .= str_pad(base_convert($hash[$i], 16, 2), 4, '0', STR_PAD_LEFT);
        }

        $cell = round($size / ($grid + 2), 2);
        $rects = '';
        $bitIdx = 0;

        for ($r = 0; $r < $grid; $r++) {
            for ($c = 0; $c < $grid; $c++) {
                $inTopLeft = $r < 7 && $c < 7;
                $inTopRight = $r < 7 && $c >= $grid - 7;
                $inBottomLeft = $r >= $grid - 7 && $c < 7;

                if ($inTopLeft || $inTopRight || $inBottomLeft) {
                    $localR = $inBottomLeft ? $r - ($grid - 7) : $r;
                    $localC = $inTopRight ? $c - ($grid - 7) : $c;
                    $filled = $localR === 0 || $localR === 6 || $localC === 0 || $localC === 6
                        || ($localR >= 2 && $localR <= 4 && $localC >= 2 && $localC <= 4);
                } elseif ($r === 6 || $c === 6) {
                    $filled = (($r + $c) % 2) === 0;
                } else {
                    $filled = ($bits[$bitIdx % strlen($bits)] ?? '0') === '1';
                    $bitIdx++;
                }

                if ($filled) {
                    $x = round(($c + 1) * $cell, 2);
                    $y = round(($r + 1) * $cell, 2);
                    $rects .= '<rect x="'.$x.'" y="'.$y.'" width="'.$cell.'" height="'.$cell.'" rx="1.2" fill="#3B1E77"/>';
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$size.' '.$size.'" width="'.$size.'" height="'.$size.'" role="img" aria-label="Invite QR Code">'
            .'<rect width="'.$size.'" height="'.$size.'" rx="8" fill="#FFFFFF" stroke="#DDD6FE" stroke-width="2"/>'
            .$rects
            .'</svg>';
    }
}

<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class StudentIdentityCodeService
{
    public function payload(User $student): string
    {
        $parts = [
            'tenant' => tenant('subdomain') ?: tenant('id') ?: $student->tenant_id,
            'student' => $student->id,
            'admission' => $student->admission_number ?: $student->username,
            'class' => $student->class_id,
            'section' => $student->section_id,
        ];

        return collect($parts)
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value, $key) => $key.':'.$value)
            ->implode('|');
    }

    public function qrSvg(User $student, int $size = 180): string
    {
        $payload = $this->payload($student);
        $modules = 29;
        $quiet = 3;
        $cell = max(3, intdiv($size, $modules + ($quiet * 2)));
        $canvas = ($modules + ($quiet * 2)) * $cell;
        $hash = hash('sha256', $payload);
        $cells = [];

        $finder = function (int $x, int $y) use (&$cells): void {
            for ($row = 0; $row < 7; $row++) {
                for ($col = 0; $col < 7; $col++) {
                    $outer = $row === 0 || $row === 6 || $col === 0 || $col === 6;
                    $inner = $row >= 2 && $row <= 4 && $col >= 2 && $col <= 4;
                    if ($outer || $inner) {
                        $cells[($y + $row).':'.($x + $col)] = true;
                    }
                }
            }
        };

        $finder(0, 0);
        $finder($modules - 7, 0);
        $finder(0, $modules - 7);

        for ($i = 8; $i < $modules - 8; $i++) {
            if ($i % 2 === 0) {
                $cells['6:'.$i] = true;
                $cells[$i.':6'] = true;
            }
        }

        $bitIndex = 0;
        for ($row = 0; $row < $modules; $row++) {
            for ($col = 0; $col < $modules; $col++) {
                $key = $row.':'.$col;
                if (isset($cells[$key]) || $this->insideFinder($row, $col, $modules)) {
                    continue;
                }

                $hex = hexdec($hash[$bitIndex % strlen($hash)]);
                $mixed = ($hex + ($row * 3) + ($col * 5) + $bitIndex) % 7;
                if ($mixed === 0 || $mixed === 2 || $mixed === 5) {
                    $cells[$key] = true;
                }
                $bitIndex++;
            }
        }

        $rects = '';
        foreach (array_keys($cells) as $key) {
            [$row, $col] = array_map('intval', explode(':', $key));
            $x = ($quiet + $col) * $cell;
            $y = ($quiet + $row) * $cell;
            $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$cell}\" height=\"{$cell}\"/>";
        }

        $label = e($student->admission_number ?: $student->username ?: 'student-'.$student->id);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$canvas}" height="{$canvas}" viewBox="0 0 {$canvas} {$canvas}" role="img" aria-label="Student QR {$label}">
    <rect width="100%" height="100%" fill="#fff"/>
    <g fill="#111827">{$rects}</g>
</svg>
SVG;
    }

    public function barcodeSvg(User $student, int $width = 520, int $height = 72): string
    {
        $code = Str::upper((string) ($student->admission_number ?: $student->username ?: 'STU-'.$student->id));
        $hash = hash('sha256', $this->payload($student));
        $usableHeight = $height - 18;
        $x = 10;
        $bars = '';

        foreach (str_split($code.'-'.$hash) as $index => $char) {
            $value = ord($char) + $index;
            $barWidth = 1 + ($value % 4);
            $gap = 1 + (($value >> 2) % 3);
            $barHeight = $usableHeight - (($value % 5) * 3);
            $y = 4 + ($usableHeight - $barHeight);

            if ($x + $barWidth > $width - 10) {
                break;
            }

            $bars .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$barWidth}\" height=\"{$barHeight}\"/>";
            $x += $barWidth + $gap;
        }

        $label = e($code);
        $textY = $height - 3;
        $centerX = $width / 2;

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$width}" height="{$height}" viewBox="0 0 {$width} {$height}" role="img" aria-label="Student barcode {$label}">
    <rect width="100%" height="100%" fill="#fff"/>
    <g fill="#000">{$bars}</g>
    <text x="{$centerX}" y="{$textY}" text-anchor="middle" font-family="monospace" font-size="10" fill="#6b7280">{$label}</text>
</svg>
SVG;
    }

    private function insideFinder(int $row, int $col, int $modules): bool
    {
        return ($row < 8 && $col < 8)
            || ($row < 8 && $col >= $modules - 8)
            || ($row >= $modules - 8 && $col < 8);
    }
}

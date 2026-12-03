<?php

namespace App\Services;

use InvalidArgumentException;

class QrCodeService
{
    /**
     * Spec tabel QR Code ECC Level M untuk Versi 1-6:
     * [version => [size, totalDataCodewords, ecPerBlock, blocks, alignmentCoord]].
     *
     * @var array<int, array{size: int, data_cw: int, ec_per_block: int, blocks: int, align: int|null}>
     */
    private const VERSION_SPECS = [
        1 => ['size' => 21, 'data_cw' => 16, 'ec_per_block' => 10, 'blocks' => 1, 'align' => null],
        2 => ['size' => 25, 'data_cw' => 28, 'ec_per_block' => 16, 'blocks' => 1, 'align' => 18],
        3 => ['size' => 29, 'data_cw' => 44, 'ec_per_block' => 26, 'blocks' => 1, 'align' => 22],
        4 => ['size' => 33, 'data_cw' => 64, 'ec_per_block' => 18, 'blocks' => 2, 'align' => 26],
        5 => ['size' => 37, 'data_cw' => 86, 'ec_per_block' => 24, 'blocks' => 2, 'align' => 30],
        6 => ['size' => 41, 'data_cw' => 108, 'ec_per_block' => 16, 'blocks' => 4, 'align' => 34],
    ];

    /**
     * Menghasilkan Data URI PNG (foto/gambar QR Code asli yang dapat dipindai).
     */
    public function toPngDataUri(string $text, int $scale = 10, int $quietZone = 4): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return 'data:image/svg+xml;base64,'.base64_encode($this->toSvg($text, $quietZone));
        }

        $matrix = $this->encode($text);
        $moduleCount = count($matrix);
        $totalModules = $moduleCount + ($quietZone * 2);
        $imgSize = $totalModules * $scale;

        $image = imagecreatetruecolor($imgSize, $imgSize);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);

        imagefilledrectangle($image, 0, 0, $imgSize - 1, $imgSize - 1, $white);

        for ($r = 0; $r < $moduleCount; $r++) {
            for ($c = 0; $c < $moduleCount; $c++) {
                if ($matrix[$r][$c]) {
                    $x1 = ($c + $quietZone) * $scale;
                    $y1 = ($r + $quietZone) * $scale;
                    imagefilledrectangle($image, $x1, $y1, $x1 + $scale - 1, $y1 + $scale - 1, $black);
                }
            }
        }

        ob_start();
        imagepng($image);
        $pngBytes = (string) ob_get_clean();

        return 'data:image/png;base64,'.base64_encode($pngBytes);
    }

    /**
     * Menghasilkan SVG QR Code asli yang dapat dipindai.
     */
    public function toSvg(string $text, int $quietZone = 4): string
    {
        $matrix = $this->encode($text);
        $size = count($matrix);
        $total = $size + ($quietZone * 2);

        $rects = '';
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $quietZone;
                    $y = $r + $quietZone;
                    $rects .= '<rect x="'.$x.'" y="'.$y.'" width="1" height="1"/>';
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$total.' '.$total.'" shape-rendering="crispEdges"><rect width="'.$total.'" height="'.$total.'" fill="#ffffff"/><g fill="#000000">'.$rects.'</g></svg>';
    }

    /**
     * Meng-encode string ke matriks QR Code standar ISO/IEC 18004 (Byte Mode, ECC Level M).
     *
     * @return array<int, array<int, bool>>
     */
    public function encode(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $byteLen = count($bytes);
        if ($byteLen === 0) {
            throw new InvalidArgumentException('QR payload cannot be empty.');
        }

        $version = $this->selectVersion($byteLen);
        $spec = self::VERSION_SPECS[$version];
        $size = $spec['size'];

        $dataCodewords = $this->buildDataCodewords($bytes, $spec['data_cw']);
        $allCodewords = $this->interleaveBlocks($dataCodewords, $spec['blocks'], $spec['ec_per_block']);
        $bits = $this->codewordsToBits($allCodewords, $version > 1 ? 7 : 0);

        $baseMatrix = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        $this->placeFunctionPatterns($baseMatrix, $reserved, $size, $spec['align']);
        $this->placeDataBits($baseMatrix, $reserved, $size, $bits);

        $bestMatrix = $baseMatrix;
        $bestScore = PHP_INT_MAX;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $this->applyMask($baseMatrix, $reserved, $size, $mask);
            $this->placeFormatInfo($candidate, $size, $mask);
            $score = $this->scorePenalty($candidate, $size);

            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMatrix = $candidate;
            }
        }

        return $bestMatrix;
    }

    private function selectVersion(int $byteLen): int
    {
        foreach (self::VERSION_SPECS as $version => $spec) {
            $maxBytes = intdiv(($spec['data_cw'] * 8) - 12, 8);
            if ($byteLen <= $maxBytes) {
                return $version;
            }
        }

        throw new InvalidArgumentException('QR payload exceeds supported length (max 106 bytes).');
    }

    /**
     * @param  array<int, int>  $bytes
     * @return array<int, int>
     */
    private function buildDataCodewords(array $bytes, int $capacity): array
    {
        $bits = '0100'; // Byte mode indicator
        $bits .= str_pad(decbin(count($bytes)), 8, '0', STR_PAD_LEFT);

        foreach ($bytes as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }

        $maxBits = $capacity * 8;
        $terminatorLen = min(4, $maxBits - strlen($bits));
        $bits .= str_repeat('0', $terminatorLen);

        $rem = strlen($bits) % 8;
        if ($rem !== 0) {
            $bits .= str_repeat('0', 8 - $rem);
        }

        $codewords = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $codewords[] = (int) bindec(substr($bits, $i, 8));
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($codewords) < $capacity) {
            $codewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        return $codewords;
    }

    /**
     * @param  array<int, int>  $dataCodewords
     * @return array<int, int>
     */
    private function interleaveBlocks(array $dataCodewords, int $blocks, int $ecPerBlock): array
    {
        $blockSize = intdiv(count($dataCodewords), $blocks);
        $dataBlocks = [];
        $ecBlocks = [];
        $genPoly = $this->rsGeneratorPoly($ecPerBlock);

        for ($b = 0; $b < $blocks; $b++) {
            $chunk = array_slice($dataCodewords, $b * $blockSize, $blockSize);
            $dataBlocks[] = $chunk;
            $ecBlocks[] = $this->rsComputeRemainder($chunk, $genPoly);
        }

        $result = [];
        for ($i = 0; $i < $blockSize; $i++) {
            for ($b = 0; $b < $blocks; $b++) {
                $result[] = $dataBlocks[$b][$i];
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            for ($b = 0; $b < $blocks; $b++) {
                $result[] = $ecBlocks[$b][$i];
            }
        }

        return $result;
    }

    /**
     * @param  array<int, int>  $codewords
     * @return array<int, bool>
     */
    private function codewordsToBits(array $codewords, int $remainderBits): array
    {
        $bits = [];
        foreach ($codewords as $cw) {
            for ($bit = 7; $bit >= 0; $bit--) {
                $bits[] = (($cw >> $bit) & 1) === 1;
            }
        }
        for ($i = 0; $i < $remainderBits; $i++) {
            $bits[] = false;
        }

        return $bits;
    }

    /**
     * @return array<int, int>
     */
    private function rsGeneratorPoly(int $degree): array
    {
        $poly = [1];
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);
            $root = $this->gfPow($i);
            for ($j = 0; $j < count($poly); $j++) {
                $next[$j] ^= $poly[$j];
                $next[$j + 1] ^= $this->gfMultiply($poly[$j], $root);
            }
            $poly = $next;
        }

        return $poly;
    }

    /**
     * @param  array<int, int>  $data
     * @param  array<int, int>  $genPoly
     * @return array<int, int>
     */
    private function rsComputeRemainder(array $data, array $genPoly): array
    {
        $ecLen = count($genPoly) - 1;
        $buffer = array_merge($data, array_fill(0, $ecLen, 0));

        for ($i = 0; $i < count($data); $i++) {
            $factor = $buffer[$i];
            if ($factor === 0) {
                continue;
            }
            for ($j = 0; $j < count($genPoly); $j++) {
                $buffer[$i + $j] ^= $this->gfMultiply($genPoly[$j], $factor);
            }
        }

        return array_slice($buffer, count($data));
    }

    private function gfPow(int $exp): int
    {
        $val = 1;
        for ($i = 0; $i < $exp; $i++) {
            $val <<= 1;
            if ($val & 0x100) {
                $val ^= 0x11D;
            }
        }

        return $val;
    }

    private function gfMultiply(int $a, int $b): int
    {
        $result = 0;
        for ($i = 0; $i < 8; $i++) {
            if ($b & 1) {
                $result ^= $a;
            }
            $carry = $a & 0x80;
            $a = ($a << 1) & 0xFF;
            if ($carry) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }

        return $result;
    }

    /**
     * @param  array<int, array<int, bool>>  $matrix
     * @param  array<int, array<int, bool>>  $reserved
     */
    private function placeFunctionPatterns(array &$matrix, array &$reserved, int $size, ?int $alignCoord): void
    {
        $placeFinder = static function (int $startRow, int $startCol) use (&$matrix, &$reserved, $size): void {
            for ($r = -1; $r <= 7; $r++) {
                for ($c = -1; $c <= 7; $c++) {
                    $row = $startRow + $r;
                    $col = $startCol + $c;
                    if ($row < 0 || $row >= $size || $col < 0 || $col >= $size) {
                        continue;
                    }
                    $reserved[$row][$col] = true;
                    $isBorder = $r === 0 || $r === 6 || $c === 0 || $c === 6;
                    $isCore = $r >= 2 && $r <= 4 && $c >= 2 && $c <= 4;
                    $isSep = $r === -1 || $r === 7 || $c === -1 || $c === 7;
                    $matrix[$row][$col] = ! $isSep && ($isBorder || $isCore);
                }
            }
        };

        $placeFinder(0, 0);
        $placeFinder(0, $size - 7);
        $placeFinder($size - 7, 0);

        if ($alignCoord !== null) {
            for ($r = -2; $r <= 2; $r++) {
                for ($c = -2; $c <= 2; $c++) {
                    $row = $alignCoord + $r;
                    $col = $alignCoord + $c;
                    $reserved[$row][$col] = true;
                    $matrix[$row][$col] = abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0);
                }
            }
        }

        for ($i = 8; $i <= $size - 9; $i++) {
            $reserved[6][$i] = true;
            $matrix[6][$i] = ($i % 2 === 0);
            $reserved[$i][6] = true;
            $matrix[$i][6] = ($i % 2 === 0);
        }

        // Format info reservation + dark module
        for ($i = 0; $i <= 8; $i++) {
            if ($i !== 6) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        $matrix[$size - 8][8] = true;
    }

    /**
     * @param  array<int, array<int, bool>>  $matrix
     * @param  array<int, array<int, bool>>  $reserved
     * @param  array<int, bool>  $bits
     */
    private function placeDataBits(array &$matrix, array $reserved, int $size, array $bits): void
    {
        $bitIndex = 0;
        $totalBits = count($bits);
        $upward = true;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }

            for ($step = 0; $step < $size; $step++) {
                $row = $upward ? ($size - 1 - $step) : $step;
                for ($offset = 0; $offset < 2; $offset++) {
                    $col = $right - $offset;
                    if (! $reserved[$row][$col]) {
                        $matrix[$row][$col] = $bitIndex < $totalBits ? $bits[$bitIndex] : false;
                        $bitIndex++;
                    }
                }
            }

            $upward = ! $upward;
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $matrix
     * @param  array<int, array<int, bool>>  $reserved
     * @return array<int, array<int, bool>>
     */
    private function applyMask(array $matrix, array $reserved, int $size, int $mask): array
    {
        $masked = $matrix;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if (! $reserved[$r][$c] && $this->maskCondition($mask, $r, $c)) {
                    $masked[$r][$c] = ! $masked[$r][$c];
                }
            }
        }

        return $masked;
    }

    private function maskCondition(int $mask, int $r, int $c): bool
    {
        return match ($mask) {
            0 => ($r + $c) % 2 === 0,
            1 => $r % 2 === 0,
            2 => $c % 3 === 0,
            3 => ($r + $c) % 3 === 0,
            4 => (intdiv($r, 2) + intdiv($c, 3)) % 2 === 0,
            5 => (($r * $c) % 2) + (($r * $c) % 3) === 0,
            6 => ((($r * $c) % 2) + (($r * $c) % 3)) % 2 === 0,
            7 => ((($r + $c) % 2) + (($r * $c) % 3)) % 2 === 0,
            default => false,
        };
    }

    /**
     * @param  array<int, array<int, bool>>  $matrix
     */
    private function placeFormatInfo(array &$matrix, int $size, int $mask): void
    {
        // ECC M = 00, data 5-bit = mask (0..7)
        $data = $mask & 0x07;
        $rem = $data << 10;
        $gen = 0x537;

        for ($i = 14; $i >= 10; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= $gen << ($i - 10);
            }
        }

        $formatBits = (($data << 10) | $rem) ^ 0x5412;

        // Copy 1 (kiri-atas)
        for ($i = 0; $i <= 5; $i++) {
            $matrix[8][$i] = (($formatBits >> (14 - $i)) & 1) === 1;
        }
        $matrix[8][7] = (($formatBits >> 8) & 1) === 1;
        $matrix[8][8] = (($formatBits >> 7) & 1) === 1;
        $matrix[7][8] = (($formatBits >> 6) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $matrix[5 - $i][8] = (($formatBits >> (5 - $i)) & 1) === 1;
        }

        // Copy 2 (bawah-kiri & atas-kanan)
        for ($i = 0; $i <= 6; $i++) {
            $matrix[$size - 1 - $i][8] = (($formatBits >> (14 - $i)) & 1) === 1;
        }
        for ($i = 0; $i <= 7; $i++) {
            $matrix[8][$size - 8 + $i] = (($formatBits >> (7 - $i)) & 1) === 1;
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $matrix
     */
    private function scorePenalty(array $matrix, int $size): int
    {
        $penalty = 0;

        // Rule 1: 5+ modul berurutan berwarna sama
        for ($r = 0; $r < $size; $r++) {
            $runColor = $matrix[$r][0];
            $runLen = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($matrix[$r][$c] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $penalty += 3 + ($runLen - 5);
                    }
                    $runColor = $matrix[$r][$c];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $penalty += 3 + ($runLen - 5);
            }
        }

        for ($c = 0; $c < $size; $c++) {
            $runColor = $matrix[0][$c];
            $runLen = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($matrix[$r][$c] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $penalty += 3 + ($runLen - 5);
                    }
                    $runColor = $matrix[$r][$c];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $penalty += 3 + ($runLen - 5);
            }
        }

        // Rule 2: Blok 2x2 berwarna sama
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $color = $matrix[$r][$c];
                if ($matrix[$r][$c + 1] === $color && $matrix[$r + 1][$c] === $color && $matrix[$r + 1][$c + 1] === $color) {
                    $penalty += 3;
                }
            }
        }

        // Rule 4: Rasio modul gelap
        $dark = 0;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c]) {
                    $dark++;
                }
            }
        }
        $percent = ($dark * 100) / ($size * $size);
        $penalty += (int) (floor(abs($percent - 50) / 5) * 10);

        return $penalty;
    }
}

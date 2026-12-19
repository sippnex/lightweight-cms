<?php

declare(strict_types=1);

/**
 * Minimal QR code encoder (ISO/IEC 18004): byte mode, error correction level M, versions 1 to 15
 * (up to 412 bytes). Used for the otpauth:// link of two-factor authentication, so that the secret
 * never leaves the server. svg() returns the code as an inline SVG.
 * The structure follows Project Nayuki's reference implementation (MIT).
 */
final class QrCode
{
    /** Per version, level M: [EC codewords per block, blocks in group 1, data codewords per block in group 1, blocks in group 2]. */
    private const BLOCKS = [
        1 => [10, 1, 16, 0], 2 => [16, 1, 28, 0], 3 => [26, 1, 44, 0], 4 => [18, 2, 32, 0],
        5 => [24, 2, 43, 0], 6 => [16, 4, 27, 0], 7 => [18, 4, 31, 0], 8 => [22, 2, 38, 2],
        9 => [22, 3, 36, 2], 10 => [26, 4, 43, 1], 11 => [30, 1, 50, 4], 12 => [22, 6, 36, 2],
        13 => [22, 8, 37, 1], 14 => [24, 4, 40, 5], 15 => [24, 5, 41, 5],
    ];

    private const ALIGNMENT = [
        1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34], 7 => [6, 22, 38],
        8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50], 11 => [6, 30, 54], 12 => [6, 32, 58],
        13 => [6, 34, 62], 14 => [6, 26, 46, 66], 15 => [6, 26, 48, 70],
    ];

    private int $size;
    /** @var list<list<bool>> [y][x], true = dark */
    private array $modules = [];
    /** @var list<list<bool>> [y][x], true = part of a pattern, not of the data */
    private array $isFunction = [];

    private function __construct(private readonly int $version)
    {
        $this->size = $version * 4 + 17;
        $row = array_fill(0, $this->size, false);
        $this->modules = array_fill(0, $this->size, $row);
        $this->isFunction = array_fill(0, $this->size, $row);
    }

    public static function encode(string $data): self
    {
        $length = strlen($data);
        foreach (self::BLOCKS as $version => $_) {
            $countBits = $version < 10 ? 8 : 16;
            if (4 + $countBits + $length * 8 <= self::dataCodewords($version) * 8) {
                $qr = new self($version);
                $qr->build($data, $countBits);
                return $qr;
            }
        }
        throw new InvalidArgumentException('Text too long for a QR code.');
    }

    /** The code as SVG, with the quiet zone of 4 modules. $label is the accessible name. */
    public function svg(string $label, int $pixelsPerModule = 5): string
    {
        $full = $this->size + 8;
        $path = '';
        foreach ($this->modules as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $path .= 'M' . ($x + 4) . ',' . ($y + 4) . 'h1v1h-1z';
                }
            }
        }
        $pixels = $full * $pixelsPerModule;
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $full . ' ' . $full . '" width="' . $pixels
            . '" height="' . $pixels . '" role="img" aria-label="' . e($label) . '" shape-rendering="crispEdges">'
            . '<rect width="100%" height="100%" fill="#fff"/><path d="' . $path . '" fill="#000"/></svg>';
    }

    private static function dataCodewords(int $version): int
    {
        [, $g1, $d1, $g2] = self::BLOCKS[$version];
        return $g1 * $d1 + $g2 * ($d1 + 1);
    }

    private function build(string $data, int $countBits): void
    {
        $this->drawFunctionPatterns();
        $this->drawCodewords($this->addEccAndInterleave($this->dataBytes($data, $countBits)));
        // Choose the mask with the lowest penalty.
        $best = 0;
        $bestPenalty = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->applyMask($mask);
            $this->drawFormatBits($mask);
            $penalty = $this->penalty();
            if ($penalty < $bestPenalty) {
                $best = $mask;
                $bestPenalty = $penalty;
            }
            $this->applyMask($mask); // XOR again: undo
        }
        $this->applyMask($best);
        $this->drawFormatBits($best);
    }

    /** @return list<int> the data codewords: mode, length, bytes, terminator and padding */
    private function dataBytes(string $data, int $countBits): array
    {
        $bits = [];
        $append = static function (int $value, int $count) use (&$bits): void {
            for ($i = $count - 1; $i >= 0; $i--) {
                $bits[] = ($value >> $i) & 1;
            }
        };
        $append(0b0100, 4);
        $append(strlen($data), $countBits);
        foreach (str_split($data) as $char) {
            $append(ord($char), 8);
        }
        $capacity = self::dataCodewords($this->version) * 8;
        $append(0, min(4, $capacity - count($bits)));
        $append(0, (8 - count($bits) % 8) % 8);
        $bytes = [];
        foreach (array_chunk($bits, 8) as $byte) {
            $bytes[] = (int) bindec(implode('', $byte));
        }
        for ($pad = 0xEC; count($bytes) < $capacity / 8; $pad ^= 0xEC ^ 0x11) {
            $bytes[] = $pad;
        }
        return $bytes;
    }

    /** @param list<int> $data @return list<int> */
    private function addEccAndInterleave(array $data): array
    {
        [$ecLength, $g1, $d1, $g2] = self::BLOCKS[$this->version];
        $divisor = self::rsDivisor($ecLength);
        $blocks = [];
        $offset = 0;
        for ($i = 0; $i < $g1 + $g2; $i++) {
            $length = $i < $g1 ? $d1 : $d1 + 1;
            $block = array_slice($data, $offset, $length);
            $offset += $length;
            $blocks[] = [$block, self::rsRemainder($block, $divisor)];
        }
        $result = [];
        for ($i = 0; $i <= $d1; $i++) {
            foreach ($blocks as [$block]) {
                if ($i < count($block)) {
                    $result[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $ecLength; $i++) {
            foreach ($blocks as [, $ec]) {
                $result[] = $ec[$i];
            }
        }
        return $result;
    }

    private function drawFunctionPatterns(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            $this->setFunction(6, $i, $i % 2 === 0);
            $this->setFunction($i, 6, $i % 2 === 0);
        }
        $this->drawFinder(3, 3);
        $this->drawFinder($this->size - 4, 3);
        $this->drawFinder(3, $this->size - 4);
        $positions = self::ALIGNMENT[$this->version];
        $last = count($positions) - 1;
        foreach ($positions as $i => $x) {
            foreach ($positions as $j => $y) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->setFunction($x + $dx, $y + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->drawFormatBits(0); // reserves the area; drawn again with the chosen mask
        $this->drawVersion();
    }

    private function drawFinder(int $x, int $y): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $xx = $x + $dx;
                $yy = $y + $dy;
                if ($xx >= 0 && $xx < $this->size && $yy >= 0 && $yy < $this->size) {
                    $distance = max(abs($dx), abs($dy));
                    $this->setFunction($xx, $yy, $distance !== 2 && $distance !== 4);
                }
            }
        }
    }

    private function drawFormatBits(int $mask): void
    {
        $data = (0b00 << 3) | $mask; // level M = 00
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = static fn (int $i): bool => (($bits >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $this->setFunction(8, $i, $bit($i));
        }
        $this->setFunction(8, 7, $bit(6));
        $this->setFunction(8, 8, $bit(7));
        $this->setFunction(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->setFunction(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->setFunction($this->size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->setFunction(8, $this->size - 15 + $i, $bit($i));
        }
        $this->setFunction(8, $this->size - 8, true); // always dark
    }

    private function drawVersion(): void
    {
        if ($this->version < 7) {
            return;
        }
        $rem = $this->version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $bits = ($this->version << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
            $dark = (($bits >> $i) & 1) === 1;
            $a = $this->size - 11 + $i % 3;
            $b = intdiv($i, 3);
            $this->setFunction($a, $b, $dark);
            $this->setFunction($b, $a, $dark);
        }
    }

    /** @param list<int> $data */
    private function drawCodewords(array $data): void
    {
        $i = 0;
        $total = count($data) * 8;
        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $this->size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $this->size - 1 - $vert : $vert;
                    if (!$this->isFunction[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (($data[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                        $i++;
                    }
                }
            }
        }
    }

    private function applyMask(int $mask): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                if ($this->isFunction[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    default => ((($x + $y) % 2) + ($x * $y) % 3) % 2 === 0,
                };
                if ($invert) {
                    $this->modules[$y][$x] = !$this->modules[$y][$x];
                }
            }
        }
    }

    /** Penalty score of the current modules (the four rules of the standard). Lower is easier to read. */
    private function penalty(): int
    {
        $penalty = 0;
        $lines = [];
        for ($i = 0; $i < $this->size; $i++) {
            $lines[] = $this->modules[$i];
            $lines[] = array_column($this->modules, $i);
        }
        $finderLike = ['10111010000', '00001011101'];
        foreach ($lines as $line) {
            // Rule 1: runs of five or more modules of the same color.
            $run = 1;
            for ($i = 1; $i <= $this->size; $i++) {
                if ($i < $this->size && $line[$i] === $line[$i - 1]) {
                    $run++;
                    continue;
                }
                if ($run >= 5) {
                    $penalty += $run - 2;
                }
                $run = 1;
            }
            // Rule 3: patterns that look like a finder pattern.
            $text = implode('', array_map(static fn (bool $dark): string => $dark ? '1' : '0', $line));
            foreach ($finderLike as $pattern) {
                $penalty += 40 * substr_count($text, $pattern);
            }
        }
        // Rule 2: 2x2 blocks of one color.
        $dark = 0;
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                $color = $this->modules[$y][$x];
                $dark += $color ? 1 : 0;
                if ($x < $this->size - 1 && $y < $this->size - 1 && $color === $this->modules[$y][$x + 1]
                    && $color === $this->modules[$y + 1][$x] && $color === $this->modules[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }
        // Rule 4: balance of dark and light modules.
        $total = $this->size * $this->size;
        $penalty += 10 * intdiv(abs($dark * 20 - $total * 10), $total);
        return $penalty;
    }

    private function setFunction(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->isFunction[$y][$x] = true;
    }

    /** @return list<int> */
    private static function rsDivisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::gfMultiply($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::gfMultiply($root, 0x02);
        }
        return $result;
    }

    /** @param list<int> $data @param list<int> $divisor @return list<int> */
    private static function rsRemainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $coefficient) {
                $result[$i] ^= self::gfMultiply($coefficient, $factor);
            }
        }
        return $result;
    }

    private static function gfMultiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z & 0xFF;
    }
}

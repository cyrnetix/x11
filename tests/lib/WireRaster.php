<?php
declare(strict_types=1);

/**
 * Shared by the tests that pin a theme to a screenshot: a stream that keeps
 * what a renderer writes, and a pixel grid that replays those requests.
 *
 * A scan of a real screenshot and a scan of this grid use the same notation,
 * `DCADC2*2 B24D7A*2`, which means two pixels of each colour. So an expected
 * string in a test is a line of the original desktop, copied.
 */

use React\Stream\WritableStreamInterface;

/** Keeps whatever the renderer writes. */
final class Sink implements WritableStreamInterface
{
    public string $written = '';

    /** Appends what was written. */
    public function write($data): bool { $this->written .= $data; return true; }

    public function isWritable(): bool { return true; }
    public function end($data = null): void {}
    public function close(): void {}
    public function on($event, callable $listener): void {}
    public function once($event, callable $listener): void {}
    public function removeListener($event, callable $listener): void {}
    public function removeAllListeners($event = null): void {}
    public function listeners($event = null): array { return []; }
    public function emit($event, array $arguments = []): void {}
}

/** A pixel grid filled by replaying X11 drawing requests. */
final class Raster
{
    /** @var array<int, array<int, int>> [y][x] => 0xRRGGBB */
    private array $px = [];

    /** Replays the requests in $wire. */
    public function replay(string $wire): void
    {
        $fg  = 0;
        $at  = 0;
        $len = strlen($wire);

        while ($at + 4 <= $len) {
            $opcode = ord($wire[$at]);
            $size   = unpack('v', $wire, $at + 2)[1] * 4;
            if ($size < 4) break;
            $body = substr($wire, $at, $size);

            switch ($opcode) {
                case 56:   // ChangeGC
                    if (unpack('V', $body, 8)[1] & 0x04) {
                        $fg = unpack('V', $body, 12)[1] & 0xFFFFFF;
                    }
                    break;
                case 70:   // PolyFillRectangle
                    for ($o = 12; $o + 8 <= $size; $o += 8) {
                        $q = unpack('sx/sy/vw/vh', $body, $o);
                        $this->fill($q['x'], $q['y'], $q['w'], $q['h'], $fg);
                    }
                    break;
                case 67:   // PolyRectangle: an outline, w+1 by h+1 pixels
                    for ($o = 12; $o + 8 <= $size; $o += 8) {
                        $q = unpack('sx/sy/vw/vh', $body, $o);
                        $this->fill($q['x'], $q['y'], $q['w'] + 1, 1, $fg);
                        $this->fill($q['x'], $q['y'] + $q['h'], $q['w'] + 1, 1, $fg);
                        $this->fill($q['x'], $q['y'], 1, $q['h'] + 1, $fg);
                        $this->fill($q['x'] + $q['w'], $q['y'], 1, $q['h'] + 1, $fg);
                    }
                    break;
                case 66:   // PolySegment
                    for ($o = 12; $o + 8 <= $size; $o += 8) {
                        $s = unpack('sx1/sy1/sx2/sy2', $body, $o);
                        $this->line($s['x1'], $s['y1'], $s['x2'], $s['y2'], $fg);
                    }
                    break;
                case 65:   // PolyLine
                    $prev = null;
                    for ($o = 12; $o + 4 <= $size; $o += 4) {
                        $pt = unpack('sx/sy', $body, $o);
                        if ($prev !== null) $this->line($prev[0], $prev[1], $pt['x'], $pt['y'], $fg);
                        $prev = [$pt['x'], $pt['y']];
                    }
                    break;
                case 64:   // PolyPoint
                    for ($o = 12; $o + 4 <= $size; $o += 4) {
                        $pt = unpack('sx/sy', $body, $o);
                        $this->fill($pt['x'], $pt['y'], 1, 1, $fg);
                    }
                    break;
            }
            $at += $size;
        }
    }

    /**
     * Runs of colour along a horizontal or vertical line, as the screenshots
     * were scanned: "DCADC2*2 B24D7A*2 ...". An untouched pixel is "------".
     */
    public function runs(int $x1, int $y1, int $x2, int $y2): string
    {
        $out  = [];
        $prev = null;
        $n    = 0;
        $pts  = [];
        if ($y1 === $y2) { for ($x = $x1; $x <= $x2; $x++) $pts[] = [$x, $y1]; }
        else             { for ($y = $y1; $y <= $y2; $y++) $pts[] = [$x1, $y]; }

        foreach ($pts as [$x, $y]) {
            $k = isset($this->px[$y][$x]) ? sprintf('%06X', $this->px[$y][$x]) : '------';
            if ($k !== $prev) {
                if ($prev !== null) $out[] = "$prev*$n";
                $prev = $k;
                $n    = 0;
            }
            $n++;
        }
        if ($prev !== null) $out[] = "$prev*$n";

        return implode(' ', $out);
    }

    private function fill(int $x, int $y, int $w, int $h, int $c): void
    {
        for ($j = 0; $j < $h; $j++) {
            for ($i = 0; $i < $w; $i++) $this->px[$y + $j][$x + $i] = $c;
        }
    }

    private function line(int $x1, int $y1, int $x2, int $y2, int $c): void
    {
        $dx = abs($x2 - $x1); $sx = $x1 < $x2 ? 1 : -1;
        $dy = -abs($y2 - $y1); $sy = $y1 < $y2 ? 1 : -1;
        $err = $dx + $dy;
        while (true) {
            $this->px[$y1][$x1] = $c;
            if ($x1 === $x2 && $y1 === $y2) break;
            $e2 = 2 * $err;
            if ($e2 >= $dy) { $err += $dy; $x1 += $sx; }
            if ($e2 <= $dx) { $err += $dx; $y1 += $sy; }
        }
    }
}

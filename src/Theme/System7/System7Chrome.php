<?php
declare(strict_types=1);

namespace Cyrnetix\X11\Theme\System7;

use Cyrnetix\X11\Drawing\Rect;
use Cyrnetix\X11\Drawing\Renderer;
use Cyrnetix\X11\Drawing\TextClip;
use Cyrnetix\X11\Theme\BaseChrome;
use Cyrnetix\X11\Theme\CaptionButton;
use Cyrnetix\X11\Theme\ControlState;
use Cyrnetix\X11\Theme\Direction;
use Cyrnetix\X11\Theme\Edge;
use Cyrnetix\X11\Theme\Surface;
use Cyrnetix\X11\Theme\TextStyle;

/**
 * System 7 chrome, transcribed from screenshots of System 7.0.
 *
 * The grammar is a one-pixel black line. A button is a white rounded
 * rectangle, a field is a white rectangle, a radio button is a circle, and
 * none of them is shaded. Only the window furniture and the scrollbar carry
 * colour, and each of those is copied here pixel for pixel:
 *
 *  - the title bar: #EEEEEE with six #777777 stripes, lavender along its top
 *    and left, a darker lavender along its bottom and right, and a black line
 *    under it;
 *  - the close and zoom boxes: 11 pixels square, framed in #333366, with one
 *    pixel of bar left clear on each side of them;
 *  - a dialog's frame: black, lavender, grey, darker lavender, black;
 *  - the scrollbar: arrows drawn as #333366 outlines in a cell with a white
 *    and a #777777 edge, a trough of #DDDDDD with a #777777 dot on every
 *    fourth pixel, and a scroll box edged in lavender and dark blue.
 *
 * See {@see System7Theme} for what was not in any screenshot.
 */
final class System7Chrome extends BaseChrome
{
    /** The tones the pixel blocks below are written in, one letter each. */
    private const TONE = [
        '#' => [0x00, 0x00, 0x00], 'W' => [0xFF, 0xFF, 0xFF], 'E' => [0xEE, 0xEE, 0xEE],
        'D' => [0xDD, 0xDD, 0xDD], 'B' => [0xBB, 0xBB, 0xBB], 'A' => [0xAA, 0xAA, 0xAA],
        '8' => [0x80, 0x80, 0x80], '7' => [0x77, 0x77, 0x77], '5' => [0x55, 0x55, 0x55],
        // Dark blue, lavender, the darker lavender, the box grey, the grip's
        // blue-grey, and the darker tone of a dialog's frame.
        's' => [0x33, 0x33, 0x66], 'l' => [0xCC, 0xCC, 0xFF], 'a' => [0xA3, 0xA3, 0xD7],
        'g' => [0xA4, 0xA4, 0xA4], 'r' => [0x66, 0x66, 0x99], 'v' => [0x7A, 0x7A, 0x99],
    ];

    /** A close box, from the Finder window. */
    private const CAPTION_BOX = [
        'sssssssssss',
        'sllllllllll',
        'slgggggggsl',
        'slgggggggsl',
        'slgggggggsl',
        'slgggggggsl',
        'slgggggggsl',
        'slgggggggsl',
        'slgggggggsl',
        'slssssssssl',
        'sllllllllll',
    ];

    /** The zoom box: the same, with a smaller square marked in its corner. */
    private const ZOOM_BOX = [
        'sssssssssss',
        'sllllllllll',
        'slggggsggsl',
        'slggggsggsl',
        'slggggsggsl',
        'slggggsggsl',
        'slsssssggsl',
        'slgggggggsl',
        'slgggggggsl',
        'slssssssssl',
        'sllllllllll',
    ];

    /** The up arrow of a scrollbar: an outline, filled with the darker lavender. */
    private const ARROW = [
        '     s',
        '    sas',
        '   saaas',
        '  saaaaas',
        ' saaaaaaas',
        'ssssaaassss',
        '   saaas',
        '   saaas',
        '   saaas',
        '   sssss',
    ];

    /** A radio button: a 12-pixel circle. */
    private const RADIO = [
        '    ####',
        '  ##WWWW##',
        ' #WWWWWWWW#',
        ' #WWWWWWWW#',
        '#WWWWWWWWWW#',
        '#WWWWWWWWWW#',
        '#WWWWWWWWWW#',
        '#WWWWWWWWWW#',
        ' #WWWWWWWW#',
        ' #WWWWWWWW#',
        '  ##WWWW##',
        '    ####',
    ];

    /** The dot of a set radio button, three rows down. */
    private const RADIO_DOT = [
        '    ####',
        '   ######',
        '   ######',
        '   ######',
        '   ######',
        '    ####',
    ];

    /** One corner of the ring around the default button, seven pixels square. */
    private const DEFAULT_CORNER = [
        '     ##',
        '   ####',
        '  #####',
        ' #####W',
        ' ###WWW',
        '####W',
        '###WW',
    ];

    /** The size box: two overlapping squares, from the corner of the Finder window. */
    private const SIZE_BOX = [
        'ssssss',
        'slllllssss',
        'slBBBsllll',
        'slBBBsgggs',
        'slBBBsgggs',
        'slssssgggs',
        ' slggggggs',
        ' slggggggs',
        ' slggggggs',
        ' slsssssss',
    ];

    // -------------------------------------------------------------------------
    // Edges
    // -------------------------------------------------------------------------

    /** Every edge is one line: black for a frame, grey for a divider. */
    public function edge(Renderer $r, Rect $rect, Edge $edge): void
    {
        if ($rect->isEmpty() || $edge === Edge::None) return;

        $grey = $edge === Edge::Etched || $edge === Edge::RaisedThin || $edge === Edge::SunkenThin;
        $this->outline($r, $rect, $grey ? $this->palette->faceShadow : $this->palette->frame);
    }

    // -------------------------------------------------------------------------
    // Buttons
    // -------------------------------------------------------------------------

    /**
     * A white rounded rectangle with a black outline and nothing else. The
     * default button has a three-pixel ring one pixel outside it, as the Open
     * button of the Open dialog does. A button too short to hold that ring and
     * a label gets a two-pixel outline in its place.
     */
    public function button(Renderer $r, Rect $rect, ControlState $state): void
    {
        if ($state === ControlState::Default) {
            if ($rect->width >= 40 && $rect->height >= 28) {
                $this->defaultRing($r, $rect);
                $this->buttonBody($r, $rect->inset(4), $state);
                return;
            }

            $this->buttonBody($r, $rect, $state);
            $this->roundedOutline($r, $rect->inset(1));
            return;
        }

        $this->buttonBody($r, $rect, $state);
    }

    /** The outline and the fill of a button. Held, it turns grey. */
    private function buttonBody(Renderer $r, Rect $rect, ControlState $state): void
    {
        if ($rect->isEmpty()) return;

        if ($rect->width < 8 || $rect->height < 8) {
            $this->fill($r, $rect, Surface::Face);
            $this->outline($r, $rect, $this->palette->frame);
            return;
        }

        $r->setForeground(...($state->isPressed() ? self::TONE['g'] : $this->palette->face));
        $r->fillRect($rect->x + 3, $rect->y + 1, $rect->width - 6, 1);
        $r->fillRect($rect->x + 2, $rect->y + 2, $rect->width - 4, 1);
        $r->fillRect($rect->x + 1, $rect->y + 3, $rect->width - 2, $rect->height - 6);
        $r->fillRect($rect->x + 2, $rect->bottom() - 2, $rect->width - 4, 1);
        $r->fillRect($rect->x + 3, $rect->bottom() - 1, $rect->width - 6, 1);

        $r->setForeground(...$this->palette->frame);
        $this->roundedOutline($r, $rect);
    }

    /**
     * A one-pixel outline whose corners turn over three pixels: two pixels on
     * the second row, one on the third. Drawn in the current colour.
     */
    private function roundedOutline(Renderer $r, Rect $rect): void
    {
        if ($rect->width < 8 || $rect->height < 8) {
            $r->drawRect($rect->x, $rect->y, max(0, $rect->width - 1), max(0, $rect->height - 1));
            return;
        }

        [$x, $y, $right, $bottom] = [$rect->x, $rect->y, $rect->right(), $rect->bottom()];

        $r->drawLines([
            [$x + 3, $y, $right - 3, $y],
            [$x + 3, $bottom, $right - 3, $bottom],
            [$x, $y + 3, $x, $bottom - 3],
            [$right, $y + 3, $right, $bottom - 3],
        ]);
        $r->drawPixels([
            [$x + 1, $y + 1], [$x + 2, $y + 1], [$x + 1, $y + 2],
            [$right - 1, $y + 1], [$right - 2, $y + 1], [$right - 1, $y + 2],
            [$x + 1, $bottom - 1], [$x + 2, $bottom - 1], [$x + 1, $bottom - 2],
            [$right - 1, $bottom - 1], [$right - 2, $bottom - 1], [$right - 1, $bottom - 2],
        ]);
    }

    /** Three pixels of black with rounded corners, and one of white inside it. */
    private function defaultRing(Renderer $r, Rect $rect): void
    {
        [$x, $y, $right, $bottom] = [$rect->x, $rect->y, $rect->right(), $rect->bottom()];

        $r->setForeground(...$this->palette->face);
        $r->fillRect($x + 3, $y + 3, $rect->width - 6, $rect->height - 6);

        $r->setForeground(...$this->palette->frame);
        $r->fillRect($x + 7, $y, $rect->width - 14, 3);
        $r->fillRect($x + 7, $bottom - 2, $rect->width - 14, 3);
        $r->fillRect($x, $y + 7, 3, $rect->height - 14);
        $r->fillRect($right - 2, $y + 7, 3, $rect->height - 14);

        $corner   = self::DEFAULT_CORNER;
        $mirrored = array_map(static fn(string $row): string => strrev(str_pad($row, 7)), $corner);

        $this->stamp($r, $x, $y, $corner);
        $this->stamp($r, $right - 6, $y, $mirrored);
        $this->stamp($r, $x, $bottom - 6, array_reverse($corner));
        $this->stamp($r, $right - 6, $bottom - 6, array_reverse($mirrored));
    }

    /** A toolbar button is flat until it is held or checked, then it is a button. */
    public function toolbarButton(Renderer $r, Rect $rect, ControlState $state, bool $checked): void
    {
        if ($checked || $state === ControlState::Pressed) {
            $this->buttonBody($r, $rect, ControlState::Pressed);
        } elseif ($state === ControlState::Hovered) {
            $this->buttonBody($r, $rect, ControlState::Normal);
        }
    }

    /** A column header is plain, with a black rule under it. */
    public function headerCell(Renderer $r, Rect $rect, ControlState $state): void
    {
        $r->setForeground(...($state->isPressed() ? self::TONE['D'] : $this->palette->face));
        $r->fillRect($rect->x, $rect->y, $rect->width, $rect->height);

        $r->setForeground(...$this->palette->frame);
        $r->drawLines([[$rect->x, $rect->bottom(), $rect->right(), $rect->bottom()]]);
    }

    // -------------------------------------------------------------------------
    // Fields
    // -------------------------------------------------------------------------

    /**
     * A pop-up menu: a white rectangle with a black outline, a one-pixel
     * shadow below and to the right that starts three pixels in, and a black
     * triangle, eleven pixels wide, pointing down. From the Open dialog.
     */
    public function dropField(Renderer $r, Rect $rect, bool $open, bool $editable): Rect
    {
        if ($rect->width < 24 || $rect->height < 10) {
            $this->well($r, $rect);

            return $rect->inset(2);
        }

        $box = Rect::of($rect->x, $rect->y, $rect->width - 1, $rect->height - 1);

        $r->setForeground(...($open ? $this->palette->menuHighlight : $this->palette->content));
        $r->fillRect($box->x, $box->y, $box->width, $box->height);
        $this->outline($r, $box, $this->palette->frame);

        $r->setForeground(...$this->palette->frame);
        $r->fillRect($rect->right(), $rect->y + 3, 1, $rect->height - 3);
        $r->fillRect($rect->x + 3, $rect->bottom(), $rect->width - 3, 1);

        $r->setForeground(...($open ? $this->palette->menuHighlightText : $this->palette->text));
        $left = $box->right() - 16;
        $top  = $box->y + intdiv($box->height - 6, 2);
        for ($i = 0; $i < 6; $i++) {
            $r->fillRect($left + $i, $top + $i, 11 - 2 * $i, 1);
        }

        return $box->insetEach(4, 1, 20, 1);
    }

    /** A pop-up's label is on white; while it is open the label reverses. */
    public function dropFieldTextStyle(bool $editable): TextStyle
    {
        return TextStyle::Content;
    }

    /**
     * A black square around white, with a cross from corner to corner when it
     * is checked. No screenshot shows one; this is the control as the era's
     * black-and-white rules draw it.
     */
    public function checkBox(Renderer $r, Rect $rect, bool $checked, ControlState $state): void
    {
        $ink = $state === ControlState::Disabled ? $this->palette->textDisabled : $this->palette->frame;

        $r->setForeground(...$this->palette->content);
        $r->fillRect($rect->x, $rect->y, $rect->width, $rect->height);
        $this->outline($r, $rect, $ink);
        if ($state->isPressed()) $this->outline($r, $rect->inset(1), $ink);

        if (!$checked || $rect->width < 4) return;

        $r->setForeground(...$ink);
        $r->drawLines([
            [$rect->x + 1, $rect->y + 1, $rect->right() - 1, $rect->bottom() - 1],
            [$rect->x + 1, $rect->bottom() - 1, $rect->right() - 1, $rect->y + 1],
        ]);
    }

    /** A circle, and a dot when it is set. Copied from the General Controls panel. */
    public function radioButton(Renderer $r, Rect $rect, bool $checked, ControlState $state): void
    {
        $size = min($rect->width, $rect->height);
        $grey = $state === ControlState::Disabled;

        if ($size !== 12) {
            $radius = intdiv($size, 2);
            $r->setForeground(...$this->palette->content);
            $r->fillCircle($rect->x + $radius, $rect->y + $radius, max(0, $radius - 1));
            $r->setForeground(...($grey ? $this->palette->textDisabled : $this->palette->frame));
            $r->drawArc($rect->x, $rect->y, $size - 1, $size - 1, 0, 360);
            if ($checked) $r->fillCircle($rect->x + $radius, $rect->y + $radius, max(1, $radius - 3));
            return;
        }

        [$from, $to] = $grey ? ['#', '8'] : ['', ''];
        $this->stamp($r, $rect->x, $rect->y, self::RADIO, $from, $to);
        if ($checked) $this->stamp($r, $rect->x, $rect->y + 3, self::RADIO_DOT, $from, $to);
        if ($state->isPressed()) {
            // A held radio button gets a second ring inside the first.
            $r->setForeground(...$this->palette->frame);
            $r->drawArc($rect->x + 1, $rect->y + 1, 9, 9, 0, 360);
        }
    }

    // -------------------------------------------------------------------------
    // Tabs — System 7 had none; these are drawn in its style
    // -------------------------------------------------------------------------

    /** A white tab with a rounded black outline; one that is not in front is grey. */
    public function tab(Renderer $r, Rect $rect, bool $active): void
    {
        if ($rect->width < 8 || $rect->height < 6) return;

        [$x, $y, $right, $bottom] = [$rect->x, $rect->y, $rect->right(), $rect->bottom()];

        $r->setForeground(...($active ? $this->palette->panel : self::TONE['E']));
        $r->fillRect($x + 3, $y + 1, $rect->width - 6, 1);
        $r->fillRect($x + 2, $y + 2, $rect->width - 4, 1);
        $r->fillRect($x + 1, $y + 3, $rect->width - 2, $rect->height - 3 + ($active ? 1 : 0));

        $r->setForeground(...$this->palette->frame);
        $r->drawLines([
            [$x + 3, $y, $right - 3, $y],
            [$x, $y + 3, $x, $bottom],
            [$right, $y + 3, $right, $bottom],
        ]);
        $r->drawPixels([
            [$x + 1, $y + 1], [$x + 2, $y + 1], [$x + 1, $y + 2],
            [$right - 1, $y + 1], [$right - 2, $y + 1], [$right - 1, $y + 2],
        ]);
    }

    /** {@inheritDoc} */
    public function tabPanel(Renderer $r, Rect $rect): void
    {
        $this->fill($r, $rect, Surface::Panel);
        $this->outline($r, $rect, $this->palette->frame);
    }

    // -------------------------------------------------------------------------
    // Scrolling and sliders
    // -------------------------------------------------------------------------

    /**
     * Idle, the trough is flat #EEEEEE. With something to scroll it is
     * #DDDDDD with a #777777 dot on every fourth pixel, each row shifted two
     * pixels from the one above. From TeachText's window.
     */
    public function scrollTrack(Renderer $r, Rect $rect, bool $horizontal, bool $scrollable): void
    {
        if ($rect->isEmpty()) return;

        $r->setForeground(...($scrollable ? self::TONE['D'] : self::TONE['E']));
        $r->fillRect($rect->x, $rect->y, $rect->width, $rect->height);

        if ($scrollable) {
            $dots = [];
            for ($y = $rect->y; $y <= $rect->bottom(); $y++) {
                $first = $rect->x + ((3 - $rect->x - 2 * $y) % 4 + 4) % 4;
                for ($x = $first; $x <= $rect->right(); $x += 4) $dots[] = [$x, $y];
            }
            $r->setForeground(...self::TONE['7']);
            $r->drawPixels($dots);
        }

        $r->setForeground(...$this->palette->frame);
        if ($horizontal) {
            $r->fillRect($rect->x, $rect->y, $rect->width, 1);
            $r->fillRect($rect->x, $rect->bottom(), $rect->width, 1);
        } else {
            $r->fillRect($rect->x, $rect->y, 1, $rect->height);
            $r->fillRect($rect->right(), $rect->y, 1, $rect->height);
        }
    }

    /**
     * An arrow in a cell with a black line all round. With something to
     * scroll the cell is #DDDDDD, white along its top and left and #777777
     * along its bottom and right, and the arrow is a dark blue outline filled
     * with lavender. Idle, the cell is flat and the arrow a grey outline.
     */
    public function scrollArrow(Renderer $r, Rect $rect, Direction $direction, ControlState $state): void
    {
        if ($rect->isEmpty()) return;

        $this->outline($r, $rect, $this->palette->frame);

        $body = $rect->inset(1);
        if ($body->isEmpty()) return;

        $idle = $state === ControlState::Disabled;
        $r->setForeground(...match (true) {
            $idle               => self::TONE['E'],
            $state->isPressed() => self::TONE['A'],
            default             => self::TONE['D'],
        });
        $r->fillRect($body->x, $body->y, $body->width, $body->height);

        if (!$idle && $body->width >= 4 && $body->height >= 4) {
            $r->setForeground(...$this->palette->faceHighlight);
            $r->fillRect($body->x, $body->y, $body->width - 1, 1);
            $r->fillRect($body->x, $body->y, 1, $body->height - 1);
            $r->setForeground(...self::TONE['7']);
            $r->fillRect($body->right(), $body->y, 1, $body->height);
            $r->fillRect($body->x, $body->bottom(), $body->width, 1);
        }

        if ($body->width < 14 || $body->height < 14) return;

        $rows = match ($direction) {
            Direction::Up    => self::ARROW,
            Direction::Down  => array_reverse(self::ARROW),
            Direction::Left  => $this->turned(self::ARROW),
            Direction::Right => array_map('strrev', $this->turned(self::ARROW)),
        };
        $vertical = $direction === Direction::Up || $direction === Direction::Down;
        [$from, $to] = $idle ? ['sa', '7E'] : ['', ''];

        $this->stamp(
            $r,
            $body->x + intdiv($body->width - 14, 2) + ($vertical ? 1 : 2),
            $body->y + intdiv($body->height - 14, 2) + ($vertical ? 2 : 1),
            $rows,
            $from,
            $to,
        );
    }

    /**
     * A block of pixel rows turned a quarter, so an up arrow points left.
     *
     * @param list<string> $rows
     * @return list<string>
     */
    private function turned(array $rows): array
    {
        $width = max(array_map('strlen', $rows));
        $out   = array_fill(0, $width, '');

        foreach ($rows as $row) {
            $row = str_pad($row, $width);
            for ($i = 0; $i < $width; $i++) $out[$i] .= $row[$i];
        }

        return $out;
    }

    /**
     * The scroll box: a #555555 line, then #AAAAAA edged in lavender on two
     * sides and dark blue on the other two, with a small ribbed grip. Its two
     * long sides are the bar's own black lines.
     */
    public function scrollThumb(Renderer $r, Rect $rect, bool $horizontal): void
    {
        if ($rect->isEmpty()) return;

        $length = $horizontal ? $rect->width : $rect->height;
        $across = $horizontal ? $rect->height : $rect->width;

        // (along, across, length, thickness) so one drawing serves both bars.
        $put = static function (int $a, int $c, int $len, int $thick, array $colour) use ($r, $rect, $horizontal): void {
            if ($len <= 0 || $thick <= 0) return;
            $r->setForeground(...$colour);
            $horizontal
                ? $r->fillRect($rect->x + $a, $rect->y + $c, $len, $thick)
                : $r->fillRect($rect->x + $c, $rect->y + $a, $thick, $len);
        };

        $put(0, 0, $length, $across, $this->palette->frame);
        if ($length < 4 || $across < 6) return;

        $put(0, 1, 1, $across - 2, self::TONE['5']);
        $put(1, 1, $length - 1, $across - 2, self::TONE['A']);
        $put(1, 1, 1, $across - 3, self::TONE['l']);
        $put(1, 1, $length - 2, 1, self::TONE['l']);
        $put(1, $across - 2, $length - 1, 1, self::TONE['s']);
        $put($length - 1, 1, 1, $across - 2, self::TONE['s']);

        if ($length < 16 || $across < 14) return;

        // Ten rows of grip: one of the darker lavender, then lavender and
        // blue-grey in turn.
        $start = 3 + intdiv($length - 16, 2);
        $put($start, 5, 1, $across - 10, self::TONE['a']);
        for ($i = 1; $i < 10; $i++) {
            $put($start + $i, 5, 1, $across - 10, self::TONE[$i % 2 === 1 ? 'l' : 'r']);
        }
    }

    /** A thin white channel with a black outline. System 7 had no slider. */
    public function sliderTrack(Renderer $r, Rect $rect, bool $horizontal): void
    {
        $this->fill($r, $rect, Surface::Content);
        $this->outline($r, $rect, $this->palette->frame);
    }

    /** A small white box with a black outline, doubled when it has the focus. */
    public function sliderThumb(Renderer $r, Rect $rect, Direction $point, bool $focused): void
    {
        $this->fill($r, $rect, Surface::Content);
        $this->outline($r, $rect, $this->palette->frame);
        if ($focused) $this->outline($r, $rect->inset(1), $this->palette->frame);
    }

    /** {@inheritDoc} */
    public function tick(Renderer $r, Rect $rect): void
    {
        if ($rect->isEmpty()) return;
        $r->setForeground(...$this->palette->frame);
        $r->fillRect($rect->x, $rect->y, $rect->width, $rect->height);
    }

    /** One flat dark grey, as the installer's bar is. */
    public function progressFill(Renderer $r, Rect $rect, bool $horizontal): void
    {
        if ($rect->isEmpty()) return;
        $r->setForeground(...$this->palette->progressBar);
        $r->fillRect($rect->x, $rect->y, $rect->width, $rect->height);
    }

    // -------------------------------------------------------------------------
    // Menus
    // -------------------------------------------------------------------------

    /** White, with a black line under it. */
    public function menuBar(Renderer $r, Rect $rect): void
    {
        $this->fill($r, $rect, Surface::MenuBar);
        $r->setForeground(...$this->palette->frame);
        $r->drawLines([[$rect->x, $rect->bottom(), $rect->right(), $rect->bottom()]]);
    }

    /** A white sheet with a black outline and a one-pixel shadow. */
    public function menuPopup(Renderer $r, Rect $rect): void
    {
        $this->shadowed($r, $rect, Surface::Menu);
    }

    /** {@inheritDoc} */
    public function popupFrame(Renderer $r, Rect $rect): void
    {
        $this->shadowed($r, $rect, Surface::Content);
    }

    /** A filled, outlined sheet with a black line below and to the right of it. */
    private function shadowed(Renderer $r, Rect $rect, Surface $surface): void
    {
        $r->setForeground(...$this->palette->frame);
        $r->fillRect($rect->x + 2, $rect->bottom() + 1, $rect->width - 1, 1);
        $r->fillRect($rect->right() + 1, $rect->y + 2, 1, $rect->height - 1);

        $this->fill($r, $rect, $surface);
        $this->outline($r, $rect, $this->palette->frame);
    }

    /** One grey line, as between the buttons of the Open dialog. */
    public function separator(Renderer $r, Rect $rect, bool $horizontal): void
    {
        $r->setForeground(...$this->palette->faceShadow);
        $r->drawLines($horizontal
            ? [[$rect->x, $rect->y, $rect->right(), $rect->y]]
            : [[$rect->x, $rect->y, $rect->x, $rect->bottom()]]);
    }

    // -------------------------------------------------------------------------
    // Window frame
    // -------------------------------------------------------------------------

    /**
     * The title bar. In front: #EEEEEE with lavender along its top and left, a
     * darker lavender along its bottom and right, six #777777 stripes, and a
     * black line as its last row. The stripes cross the whole bar here; the
     * boxes and the title each clear their own place out of them.
     *
     * Not in front it is plain white, with the black line.
     */
    public function caption(Renderer $r, Rect $rect, bool $active): void
    {
        if ($rect->isEmpty()) return;

        $p = $this->palette;
        [$x, $y, $right, $bottom] = [$rect->x, $rect->y, $rect->right(), $rect->bottom()];

        $r->setForeground(...$this->captionBackground($active));
        $r->fillRect($x, $y, $rect->width, $rect->height);

        $r->setForeground(...$p->frame);
        $r->fillRect($x, $bottom, $rect->width, 1);

        if (!$active || $rect->width < 4 || $rect->height < 6) return;

        $r->setForeground(...self::TONE['7']);
        for ($row = $y + 3; $row <= min($y + 13, $bottom - 3); $row += 2) {
            $r->fillRect($x + 1, $row, $rect->width - 2, 1);
        }

        $r->setForeground(...$p->captionShadow());
        $r->fillRect($right, $y, 1, $rect->height - 1);
        $r->fillRect($x, $bottom - 1, $rect->width, 1);
        $r->setForeground(...$p->captionHighlight());
        $r->fillRect($x, $y, $rect->width - 1, 1);
        $r->fillRect($x, $y, 1, $rect->height - 2);
    }

    /** The stripes are part of {@see caption()}, so there is nothing to add. */
    public function captionGrab(Renderer $r, Rect $band, bool $active): void {}

    /** Centred, on a patch cleared out of the stripes. */
    public function captionTitle(Renderer $r, Rect $rect, string $title, bool $active): void
    {
        if ($title === '' || $rect->isEmpty()) return;

        $r->withBold(function () use ($r, $rect, $title, $active): void {
            $clipped = TextClip::toWidth($title, max(0, $rect->width - 16), $r);
            if ($clipped === '') return;

            $width = $r->measureText($clipped);
            $x     = $rect->x + intdiv($rect->width - $width, 2);

            $r->setForeground(...$this->captionBackground($active));
            $r->fillRect($x - 7, $rect->y + 2, $width + 14, max(0, $rect->height - 5));

            $this->text(
                $r,
                $clipped,
                $x,
                $r->baselineYForRect($rect->y, $rect->height - 1),
                $active ? TextStyle::Caption : TextStyle::CaptionInactive,
            );
        });
    }

    /** {@inheritDoc} */
    protected function captionBackground(bool $active): array
    {
        return $active ? $this->palette->captionActive : $this->palette->captionInactive;
    }

    /**
     * The close and the zoom box, with one pixel of bar cleared on each side
     * so the stripes stop short of them. A window that is not in front has no
     * boxes at all.
     */
    public function captionButton(
        Renderer $r,
        Rect $rect,
        CaptionButton $button,
        ControlState $state,
        bool $active,
    ): void {
        if (!$active || $rect->width < 11 || $rect->height < 11) return;

        $x = $rect->x + intdiv($rect->width - 11, 2);
        $y = $rect->y + intdiv($rect->height - 11, 2);

        $r->setForeground(...$this->captionBackground(true));
        $r->fillRect($x - 1, $y, 13, 11);

        $zoom = $button === CaptionButton::Maximize || $button === CaptionButton::Restore;
        $this->stamp($r, $x, $y, $zoom ? self::ZOOM_BOX : self::CAPTION_BOX);

        if ($state->isPressed()) {
            $r->setForeground(...$this->palette->accent);
            $r->fillRect($x + 2, $y + 2, 7, 7);
        }
    }

    /** One black line. */
    public function windowBorder(Renderer $r, Rect $rect, bool $active = true): void
    {
        for ($i = 0; $i < $this->metrics->windowBorder; $i++) {
            $ring = $rect->inset($i);
            if ($ring->isEmpty()) break;
            $this->outline($r, $ring, $this->palette->frame);
        }
    }

    /**
     * A dialog's five-pixel frame, from the Open dialog: black, lavender on
     * the lit sides and the darker tone on the others, grey, the same pair
     * the other way round, then black.
     */
    public function dialogFrame(Renderer $r, Rect $rect): void
    {
        $this->fill($r, $rect, Surface::Face);

        $p = $this->palette;
        $this->outline($r, $rect, $p->frame);
        $this->bevelRing($r, $rect->inset(1), self::TONE['l'], self::TONE['v']);
        $this->outline($r, $rect->inset(2), self::TONE['B']);
        $this->bevelRing($r, $rect->inset(3), self::TONE['v'], self::TONE['l']);
        $this->outline($r, $rect->inset(4), $p->frame);
    }

    /** The size box: two overlapping squares on #EEEEEE. */
    public function grip(Renderer $r, Rect $rect): void
    {
        $side = min($rect->width, $rect->height, 14);
        if ($side < 12) return;

        $box = $rect->rightSlice($side)->bottomSlice($side);
        $r->setForeground(...self::TONE['E']);
        $r->fillRect($box->x, $box->y, $box->width, $box->height);
        $this->stamp($r, $box->x + 2, $box->y + 2, self::SIZE_BOX);
    }

    /** A triangle that turns down when the row is open, as in a Finder list. */
    public function treeToggle(Renderer $r, Rect $rect, bool $expanded, bool $onSelection): void
    {
        $this->arrow(
            $r,
            $rect,
            $expanded ? Direction::Down : Direction::Right,
            $onSelection ? $this->palette->selectionText : $this->palette->text,
            $this->metrics->smallArrowSize + 1,
        );
    }

    /** The focus is a second black line. */
    public function focusRect(Renderer $r, Rect $rect): void
    {
        if ($rect->isEmpty()) return;
        $this->outline($r, $rect, $this->palette->focus);
    }

    /** Disabled text is grey; it is never engraved. */
    protected function drawDisabledText(Renderer $r, string $text, int $x, int $baselineY): void
    {
        $r->setForeground(...$this->palette->textDisabled);
        $r->drawGlyphs($text, $x, $baselineY);
    }

    /** Draws a block of pixels written as rows of {@see TONE} letters. */
    private function stamp(Renderer $r, int $x, int $y, array $rows, string $from = '', string $to = ''): void
    {
        $this->stampPixels($r, $x, $y, $rows, self::TONE, $from, $to);
    }
}

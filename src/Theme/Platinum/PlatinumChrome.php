<?php
declare(strict_types=1);

namespace Cyrnetix\X11\Theme\Platinum;

use Cyrnetix\X11\Drawing\Rect;
use Cyrnetix\X11\Drawing\Renderer;
use Cyrnetix\X11\Drawing\TextClip;
use Cyrnetix\X11\Theme\BaseChrome;
use Cyrnetix\X11\Theme\CaptionButton;
use Cyrnetix\X11\Theme\ControlState;
use Cyrnetix\X11\Theme\Direction;
use Cyrnetix\X11\Theme\Edge;
use Cyrnetix\X11\Theme\MessageIcon;
use Cyrnetix\X11\Theme\Surface;
use Cyrnetix\X11\Theme\TextStyle;

/**
 * Mac OS 9 "Apple platinum" chrome, transcribed from screenshots of the real
 * thing rather than from memory.
 *
 * The grammar is completely unlike the Windows bevel. Every control is outlined
 * in **black** with its corners clipped, filled **flat** #DDDDDD, and shaded
 * inside that outline: a white hairline two pixels in along the top and left, a
 * #AAAAAA/#777777 pair along the bottom and right. Nothing is gradient-filled
 * except the three caption boxes (a 45° ramp) and the progress bar (a blue ramp
 * with a bright centre line).
 *
 * Other things measured off the originals and reproduced here:
 *  - the title bar is #CCCCCC with a band of white/#777777 pinstripes either
 *    side of the title, and its boxes vanish when the window goes inactive;
 *  - selections are pale lavender #CCCCFF with the text left **black**, while
 *    menus reverse to white on #333399;
 *  - the menu bar is white, not grey;
 *  - tab panels are #EEEEEE and their tabs are trapezoids with sloped sides;
 *  - both scrollbar arrows sit at the far end of the bar;
 *  - a pop-up menu is a push button with a stacked-arrow box, not a sunken
 *    field.
 */
final class PlatinumChrome extends BaseChrome
{
    /** Corner pixels dropped to fake the 1px radius Platinum draws. */
    private const CORNER = 1;

    // The Platinum grey ramp, straight off a Mac OS 9 screenshot. Recorded whole:
    // an entry with no current caller is a sampled measurement rather than dead
    // code, and re-deriving one means re-sampling the screenshot.
    private const GRAY_LIGHT   = [0xEE, 0xEE, 0xEE];
    private const GRAY_CAPTION = [0xCC, 0xCC, 0xCC];
    private const GRAY_TROUGH  = [0xBB, 0xBB, 0xBB];
    private const GRAY_MID     = [0xAA, 0xAA, 0xAA];
    private const GRAY_WELL    = [0x88, 0x88, 0x88];
    private const GRAY_LINE    = [0x99, 0x99, 0x99];
    private const GRAY_DARK    = [0x77, 0x77, 0x77];
    private const INK          = [0x22, 0x22, 0x22];

    /**
     * The tones the pixel blocks below are written in, one letter each: the
     * grey ramp by its hex digit, `#` for black, and the five lavenders.
     */
    private const TONE = [
        'W' => [0xFF, 0xFF, 0xFF], 'E' => [0xEE, 0xEE, 0xEE], 'D' => [0xDD, 0xDD, 0xDD],
        'C' => [0xCC, 0xCC, 0xCC], 'B' => [0xBB, 0xBB, 0xBB], 'A' => [0xAA, 0xAA, 0xAA],
        '9' => [0x99, 0x99, 0x99], '8' => [0x88, 0x88, 0x88], '7' => [0x77, 0x77, 0x77],
        '6' => [0x66, 0x66, 0x66], '5' => [0x55, 0x55, 0x55], '4' => [0x44, 0x44, 0x44],
        '3' => [0x33, 0x33, 0x33], '2' => [0x22, 0x22, 0x22], '#' => [0x00, 0x00, 0x00],
        'l' => [0xCC, 0xCC, 0xFF], 'p' => [0x99, 0x99, 0xFF], 'm' => [0x66, 0x66, 0xCC],
        'n' => [0x33, 0x33, 0x99], 'k' => [0x00, 0x00, 0x55],
    ];

    /** A radio button that is not set, from the General Controls panel. */
    private const RADIO_OFF = [
        '    4##4',
        '  #5DDDB4#',
        ' #BDEWWWD8#',
        ' 5DEWWEEDB4',
        '4DEWWEEDDB84',
        '#DWWEEDDBB8#',
        '#DWEEDDBBA8#',
        '4BWEDDBBAA84',
        ' 5DDDBBAA84',
        ' #8BBBAA88#',
        '  #588884#',
        '    4##4',
    ];

    /** And one that is set: the pearl sinks and fills with black. */
    private const RADIO_ON = [
        '    2##2',
        '  2#45554#',
        ' 245777889#',
        ' #57####994',
        '247######9B4',
        '#57######BB#',
        '#57######BD#',
        '258######DW4',
        ' 289####DW4',
        ' 2999BBDWW#',
        '  24BBDW4#',
        '    4##4',
    ];

    /** A caption box with nothing in it, from a Finder window. */
    private const CAPTION_BOX = [
        '888888888888',
        '822222222222W',
        '82WCCCCCCCC2W',
        '82C99AABBC82W',
        '82C9AABBCC82W',
        '82CAABBCCD82W',
        '82CABBCCDD82W',
        '82CBBCCDDE82W',
        '82CBCCDDEE82W',
        '82CCCDDEEW82W',
        '82C888888882W',
        '822222222222W',
        ' WWWWWWWWWWWW',
    ];

    /** Diagonal ramp for a radio button of an unusual size, top-left → bottom-right. */
    private const BOX_RAMP = [
        [0x99, 0x99, 0x99], [0xAA, 0xAA, 0xAA], [0xBB, 0xBB, 0xBB],
        [0xCC, 0xCC, 0xCC], [0xDD, 0xDD, 0xDD], [0xEE, 0xEE, 0xEE],
    ];

    /**
     * The progress bar's vertical ramp: dark blue at the edges, a bright line
     * through the middle. Measured row by row off the installer's bar.
     */
    private const PROGRESS_RAMP = [
        [0x33, 0x33, 0x99], [0x66, 0x66, 0xCC], [0x99, 0x99, 0xFF],
        [0xCC, 0xCC, 0xFF], [0xEE, 0xEE, 0xEE], [0xCC, 0xCC, 0xFF],
        [0x99, 0x99, 0xFF], [0x66, 0x66, 0xCC], [0x33, 0x33, 0x99],
        [0x00, 0x00, 0x55],
    ];

    // -------------------------------------------------------------------------
    // Edges
    // -------------------------------------------------------------------------

    /** {@inheritDoc} */
    public function edge(Renderer $r, Rect $rect, Edge $edge): void
    {
        if ($rect->isEmpty()) return;

        $p     = $this->palette;
        $inner = $rect->inset(1);

        switch ($edge) {
            case Edge::None:
                return;

            case Edge::Raised:
                $this->outline($r, $rect, $p->frame);
                $this->bevelRing($r, $inner, $p->faceHighlight, self::GRAY_MID);
                return;

            case Edge::Sunken:
                // A field is a black frame with the shading *outside* it: a
                // #888888 hairline above and to the left, a white one below and
                // to the right. The two corners where they would meet stay the
                // colour of whatever the field sits on. Measured on the date
                // field of the Date & Time panel.
                $this->sunkenHairlines($r, $rect);
                $this->outline($r, $inner, $p->frame);
                return;

            case Edge::RaisedThin:
                $this->bevelRing($r, $rect, $p->faceHighlight, self::GRAY_MID);
                return;

            case Edge::SunkenThin:
                $this->sunkenHairlines($r, $rect);
                return;

            case Edge::Etched:
                // Platinum's group divider: a grey hairline with a white one
                // underneath it.
                $this->outline($r, $rect, self::GRAY_WELL);
                $this->outline($r, $inner, $p->faceHighlight);
                return;

            case Edge::Outline:
                $this->outline($r, $rect, $p->frame);
                return;
        }
    }

    /**
     * White content inside the frame only, so the two open corners of the
     * shading keep the colour of the surface underneath.
     */
    public function well(Renderer $r, Rect $rect): void
    {
        $this->fill($r, $rect->inset(1), Surface::Content);
        $this->edge($r, $rect, Edge::Sunken);
    }

    /** The #888888 / white pair around a sunken frame, open at two corners. */
    private function sunkenHairlines(Renderer $r, Rect $rect): void
    {
        if ($rect->width < 2 || $rect->height < 2) return;

        $r->setForeground(...self::GRAY_WELL);
        $r->drawLines([
            [$rect->x, $rect->y, $rect->right() - 1, $rect->y],
            [$rect->x, $rect->y, $rect->x, $rect->bottom() - 1],
        ]);
        $r->setForeground(...$this->palette->faceHighlight);
        $r->drawLines([
            [$rect->x + 1, $rect->bottom(), $rect->right(), $rect->bottom()],
            [$rect->right(), $rect->y + 1, $rect->right(), $rect->bottom()],
        ]);
    }

    // -------------------------------------------------------------------------
    // Buttons
    // -------------------------------------------------------------------------

    /**
     * Push button: a black frame with its corners cut two pixels deep, a flat
     * face, a white hairline two pixels in along the top and left, and an
     * #AAAAAA / #777777 pair along the bottom and right. The default action
     * wears a three-pixel ring outside all that.
     */
    public function button(Renderer $r, Rect $rect, ControlState $state): void
    {
        if ($state === ControlState::Default && $rect->width >= 16 && $rect->height >= 16) {
            $this->defaultRing($r, $rect);
            $rect = $rect->inset(3);
        }

        $this->buttonBody($r, $rect, $state);
    }

    /**
     * The ring around the default button, pixel for pixel from the Open button
     * of the Open dialog: black, then the face and #777777, then #AAAAAA.
     */
    private function defaultRing(Renderer $r, Rect $rect): void
    {
        $p = $this->palette;
        [$x, $y, $right, $bottom] = [$rect->x, $rect->y, $rect->right(), $rect->bottom()];

        $r->setForeground(...$p->frame);
        $r->drawLines([
            [$x + 5, $y, $right - 5, $y],
            [$x + 5, $bottom, $right - 5, $bottom],
            [$x, $y + 5, $x, $bottom - 5],
            [$right, $y + 5, $right, $bottom - 5],
        ]);
        $r->setForeground(...$p->face);
        $r->drawLines([
            [$x + 5, $y + 1, $right - 5, $y + 1],
            [$x + 1, $y + 5, $x + 1, $bottom - 5],
        ]);
        $r->setForeground(...self::GRAY_DARK);
        $r->drawLines([
            [$x + 5, $bottom - 1, $right - 5, $bottom - 1],
            [$right - 1, $y + 5, $right - 1, $bottom - 5],
        ]);
        $r->setForeground(...self::GRAY_MID);
        $r->drawLines([
            [$x + 5, $y + 2, $right - 5, $y + 2],
            [$x + 5, $bottom - 2, $right - 5, $bottom - 2],
            [$x + 2, $y + 5, $x + 2, $bottom - 5],
            [$right - 2, $y + 5, $right - 2, $bottom - 5],
        ]);

        // The corners include the pixels just outside the button's own cut
        // corners, which the ring shades. A space leaves a pixel alone.
        $this->stamp($r, $x, $y, ['   2#', '  #DD', ' #DDA', '2DDA7', '#DA7 ']);
        $this->stamp($r, $right - 4, $y, ['#2   ', 'DC#  ', 'AAB# ', '7AA82', ' 7A7#']);
        $this->stamp($r, $x, $bottom - 4, ['#DA7 ', '2CAA7', ' #BAA', '  #87', '   2#']);
        $this->stamp($r, $right - 4, $bottom - 4, [' 7A7#', '7A872', 'A87# ', '77#  ', '#2   ']);
    }

    /**
     * The body of a push button, without its label. Each corner is a 4 x 4
     * block copied from the Desktop button of the Open dialog; the straight
     * runs between them are lines.
     *
     * Held, the tones swap sides. Disabled, the frame turns #888888 and the
     * shading goes away, as on the dialog's Eject button.
     */
    private function buttonBody(Renderer $r, Rect $rect, ControlState $state): void
    {
        if ($rect->isEmpty()) return;

        $p = $this->palette;
        [$x, $y, $right, $bottom] = [$rect->x, $rect->y, $rect->right(), $rect->bottom()];

        if ($rect->width < 8 || $rect->height < 8) {
            // Too small for the cut corners: a plain framed face.
            $r->setForeground(...($state->isPressed() ? self::GRAY_MID : $p->face));
            $r->fillRect($x, $y, $rect->width, $rect->height);
            $this->outline($r, $rect, $state === ControlState::Disabled ? self::GRAY_WELL : $p->frame);
            return;
        }

        // Which tone each letter of the corner blocks becomes in this state.
        [$from, $to] = match (true) {
            $state === ControlState::Disabled => ['#2BWA7', '88DDDD'],
            $state->isPressed()               => ['DWA7B', 'A7EW8'],
            default                           => ['', ''],
        };
        $tone = fn(string $letter): array => self::TONE[$to === '' ? $letter : strtr($letter, $from, $to)];

        // Face, leaving the cut corners to whatever is underneath.
        $r->setForeground(...$tone('D'));
        $r->fillRect($x + 1, $y + 1, $rect->width - 2, $rect->height - 2);

        $r->setForeground(...$tone('#'));
        $r->drawLines([
            [$x + 4, $y, $right - 4, $y],
            [$x + 4, $bottom, $right - 4, $bottom],
            [$x, $y + 4, $x, $bottom - 4],
            [$right, $y + 4, $right, $bottom - 4],
        ]);
        $r->setForeground(...$tone('7'));
        $r->drawLines([
            [$x + 4, $bottom - 1, $right - 4, $bottom - 1],
            [$right - 1, $y + 4, $right - 1, $bottom - 4],
        ]);
        $r->setForeground(...$tone('W'));
        $r->drawLines([
            [$x + 4, $y + 2, $right - 4, $y + 2],
            [$x + 2, $y + 4, $x + 2, $bottom - 4],
        ]);
        $r->setForeground(...$tone('A'));
        $r->drawLines([
            [$x + 4, $bottom - 2, $right - 4, $bottom - 2],
            [$right - 2, $y + 4, $right - 2, $bottom - 4],
        ]);

        $this->stamp($r, $x, $y, ['  2#', ' #BD', '2BWW', '#DWW'], $from, $to);
        $this->stamp($r, $right - 3, $y, ['#2  ', 'DB# ', 'WDB2', 'DA7#'], $from, $to);
        $this->stamp($r, $x, $bottom - 3, ['#DWD', '2BDA', ' #B7', '  2#'], $from, $to);
        $this->stamp($r, $right - 3, $bottom - 3, ['AA7#', 'A772', '77# ', '#2  '], $from, $to);
    }

    /** Toolbar buttons are ordinary buttons once hovered, flat until then. */
    public function toolbarButton(Renderer $r, Rect $rect, ControlState $state, bool $checked): void
    {
        if ($checked || $state === ControlState::Pressed) {
            $this->buttonBody($r, $rect, ControlState::Pressed);
            return;
        }
        if ($state === ControlState::Hovered) {
            $this->buttonBody($r, $rect, ControlState::Normal);
        }
    }

    /** Finder column header: flat #CCCCCC, black rule under it, white glint. */
    public function headerCell(Renderer $r, Rect $rect, ControlState $state): void
    {
        $p = $this->palette;

        $r->setForeground(...($state->isPressed() ? self::GRAY_MID : self::GRAY_CAPTION));
        $r->fillRect($rect->x, $rect->y, $rect->width, $rect->height);

        $r->setForeground(...$p->faceHighlight);
        $r->drawLines([[$rect->x, $rect->y, $rect->right(), $rect->y]]);

        $r->setForeground(...$p->frame);
        $r->drawLines([
            [$rect->x, $rect->bottom(), $rect->right(), $rect->bottom()],
            [$rect->right(), $rect->y, $rect->right(), $rect->bottom()],
        ]);
    }

    // -------------------------------------------------------------------------
    // Fields
    // -------------------------------------------------------------------------

    /**
     * A closed pop-up menu is one framed *button* whose right end is a raised
     * section carrying two triangles; an editable field keeps the white well
     * and gets the same section inside it. Measured on the pop-up at the top
     * of the Open dialog.
     */
    public function dropField(Renderer $r, Rect $rect, bool $open, bool $editable): Rect
    {
        $p       = $this->palette;
        $section = $this->metrics->fieldButtonWidth + 1;

        if ($editable) {
            $this->well($r, $rect);
            $inside = $rect->inset(2);
            $this->arrowSection($r, $inside->rightSlice(min($section, $inside->width)), $open);

            return $inside->insetEach(0, 0, $section + 1, 0);
        }

        [$x, $y, $right, $bottom] = [$rect->x, $rect->y, $rect->right(), $rect->bottom()];
        if ($rect->width < $section + 8 || $rect->height < 12) {
            $this->buttonBody($r, $rect, $open ? ControlState::Pressed : ControlState::Normal);

            return $rect->inset(3);
        }

        $r->setForeground(...($open ? self::GRAY_MID : $p->face));
        $r->fillRect($x + 1, $y + 1, $rect->width - 2, $rect->height - 2);

        $r->setForeground(...$p->frame);
        $r->drawLines([
            [$x + 3, $y, $right - 3, $y],
            [$x + 3, $bottom, $right - 3, $bottom],
            [$x, $y + 3, $x, $bottom - 3],
            [$right, $y + 3, $right, $bottom - 3],
        ]);

        // The label's part: white above and to the left, #AAAAAA below.
        $split = $right - $section;
        $r->setForeground(...($open ? self::GRAY_DARK : $p->faceHighlight));
        $r->drawLines([
            [$x + 2, $y + 1, $split - 1, $y + 1],
            [$x + 1, $y + 2, $x + 1, $bottom - 2],
        ]);
        $r->setForeground(...($open ? self::GRAY_LIGHT : self::GRAY_MID));
        $r->drawLines([[$x + 2, $bottom - 1, $split, $bottom - 1]]);

        $this->arrowSection($r, Rect::of($split, $y + 1, $section, $rect->height - 2), $open);

        $this->stamp($r, $x, $y, ['  2', ' # ', '2  ']);
        $this->stamp($r, $right - 2, $y, ['2  ', 'B# ', 'DA2']);
        $this->stamp($r, $x, $bottom - 2, ['2  ', ' # ', '  2']);
        $this->stamp($r, $right - 2, $bottom - 2, ['772', '7# ', '2  ']);

        return $rect->insetEach(4, 2, $section + 2, 2);
    }

    /**
     * The raised end of a pop-up: an #AAAAAA rule, then a small bevelled face
     * with an up and a down triangle, seven pixels wide and four tall.
     */
    private function arrowSection(Renderer $r, Rect $s, bool $open): void
    {
        if ($s->width < 12 || $s->height < 12) return;

        $p = $this->palette;
        [$x, $y, $right, $bottom] = [$s->x, $s->y, $s->right(), $s->bottom()];

        $r->setForeground(...($open ? self::GRAY_MID : $p->face));
        $r->fillRect($x + 1, $y, $s->width - 1, $s->height);

        $r->setForeground(...self::GRAY_MID);
        $r->drawLines([
            [$x, $y + 1, $x, $bottom],
            [$x + 3, $bottom - 1, $right - 2, $bottom - 1],
            [$right - 1, $y + 2, $right - 1, $bottom - 2],
        ]);
        $r->setForeground(...$p->faceHighlight);
        $r->drawLines([
            [$x + 2, $y + 1, $right - 2, $y + 1],
            [$x + 2, $y + 1, $x + 2, $bottom - 2],
        ]);
        $r->setForeground(...self::GRAY_DARK);
        $r->drawLines([
            [$x + 2, $bottom, $right - 1, $bottom],
            [$right, $y + 2, $right, $bottom - 1],
            [$right - 1, $bottom - 1, $right - 1, $bottom - 1],
        ]);
        $r->setForeground(...self::GRAY_TROUGH);
        $r->drawPixels([[$x + 1, $bottom], [$right - 1, $y]]);

        // Two triangles around the middle row, two rows apart.
        $cx  = $right - 10;
        $mid = $y + intdiv($s->height, 2);
        $r->setForeground(...$p->text);
        for ($i = 0; $i < 4; $i++) {
            $r->fillRect($cx - $i, $mid - 5 + $i, 2 * $i + 1, 1);
            $r->fillRect($cx - $i, $mid + 4 - $i, 2 * $i + 1, 1);
        }
    }

    /** Text on a closed pop-up sits on the button's face, not in a white well. */
    public function dropFieldTextStyle(bool $editable): TextStyle
    {
        return $editable ? TextStyle::Content : TextStyle::Normal;
    }

    /**
     * Mac OS 9's checkbox is a *raised* box, not a sunken white well: face
     * coloured inside a black frame, a white hairline along the top and left
     * and a #888888 one along the bottom and right, with the two corners where
     * they meet left in the face colour. The tick is drawn larger than the box
     * and casts a shadow; it is copied pixel for pixel from the Open dialog's
     * "Show Preview". A disabled box is a flat #888888 frame.
     */
    public function checkBox(Renderer $r, Rect $rect, bool $checked, ControlState $state): void
    {
        $p        = $this->palette;
        $disabled = $state === ControlState::Disabled;

        $r->setForeground(...($state->isPressed() ? self::GRAY_MID : $p->face));
        $r->fillRect($rect->x, $rect->y, $rect->width, $rect->height);

        $this->outline($r, $rect, $disabled ? self::GRAY_WELL : $p->frame);

        $inner = $rect->inset(1);
        if (!$disabled && $inner->width >= 2 && $inner->height >= 2) {
            $r->setForeground(...$p->faceHighlight);
            $r->drawLines([
                [$inner->x, $inner->y, $inner->right() - 1, $inner->y],
                [$inner->x, $inner->y, $inner->x, $inner->bottom() - 1],
            ]);
            $r->setForeground(...self::GRAY_WELL);
            $r->drawLines([
                [$inner->x + 1, $inner->bottom(), $inner->right(), $inner->bottom()],
                [$inner->right(), $inner->y + 1, $inner->right(), $inner->bottom()],
            ]);
        }

        if (!$checked) return;

        if ($rect->width !== 12 || $rect->height !== 12) {
            $this->checkGlyph($r, $rect->inset(2), $disabled ? $p->textDisabled : $p->text);
            return;
        }

        // The tick leaves the box at the top right, by two pixels.
        $tick = [
            '',
            '            #',
            '          # 7A',
            '         ## A',
            '        ##5',
            '  ##   ##77',
            '   ## ##7A',
            '   A###7A',
            '    A#7A',
            '     7A',
        ];
        if ($disabled) {
            $this->stamp($r, $rect->x, $rect->y, $tick, '#57A', '88  ');
        } else {
            $this->stamp($r, $rect->x, $rect->y, $tick);
        }
    }

    /**
     * The radio button is a little pearl, 12 pixels across. Both states are
     * copied pixel for pixel from the General Controls panel, because a circle
     * this small is a drawing, not a formula. Other sizes fall back to a ramp.
     */
    public function radioButton(Renderer $r, Rect $rect, bool $checked, ControlState $state): void
    {
        $p    = $this->palette;
        $size = min($rect->width, $rect->height);

        if ($size === 12) {
            $rows = $checked || $state->isPressed() ? self::RADIO_ON : self::RADIO_OFF;
            if ($state === ControlState::Disabled) {
                // Flat: a #888888 rim, and a #888888 dot when it is set.
                $this->stamp($r, $rect->x, $rect->y, self::RADIO_OFF, '45#8BEWA', '888DDDDD');
                if ($checked) {
                    $r->setForeground(...self::GRAY_WELL);
                    $r->fillRect($rect->x + 4, $rect->y + 4, 4, 4);
                }
                return;
            }
            $this->stamp($r, $rect->x, $rect->y, $rows);
            return;
        }

        $radius = intdiv($size, 2);
        $cx     = $rect->x + $radius;
        $cy     = $rect->y + $radius;

        if ($state->isPressed()) {
            $r->setForeground(...self::GRAY_MID);
            $r->fillCircle($cx, $cy, $radius - 1);
        } else {
            $this->diagonalRampDisc($r, $cx, $cy, $radius - 1);
        }

        $r->setForeground(...$p->frame);
        $r->drawArc($rect->x, $rect->y, $size - 1, $size - 1, 0, 360);

        if ($checked) {
            $r->setForeground(...($state === ControlState::Disabled ? $p->textDisabled : $p->text));
            $r->fillCircle($cx, $cy, max(1, $radius - 2));
        }
    }

    // -------------------------------------------------------------------------
    // Tabs
    // -------------------------------------------------------------------------

    /**
     * A tab with sloped, anti-aliased sides: one pixel of slope for every three
     * rows, and a rounded top. Every row was read off the Appearance control
     * panel, where a tab is 21 rows tall. An inactive tab is #CCCCCC with a
     * face-coloured glint; the active one is the panel's #EEEEEE with a white
     * glint, and it opens into the panel through the panel's top edge.
     */
    public function tab(Renderer $r, Rect $rect, bool $active): void
    {
        $h = $rect->height;
        if ($h < 8 || $rect->width < 26) {
            $this->fill($r, $rect, $active ? Surface::Panel : Surface::Face);
            $this->outline($r, $rect, $this->palette->frame);
            return;
        }

        $edges = [];
        for ($row = 0; $row < $h; $row++) {
            [$lo, $left]  = $this->tabLeftEdge($row, $h, $active);
            [$rd, $right] = $this->tabRightEdge($row, $h, $active);

            $x0 = $rect->x + $lo;
            $x1 = $rect->right() - $rd;
            if ($x1 < $x0) continue;

            $tone = match ($row) {
                0       => '#',
                1       => 'C',
                2       => $active ? 'W' : 'D',
                default => $active ? 'E' : 'C',
            };
            $r->setForeground(...self::TONE[$tone]);
            $r->fillRect($x0, $rect->y + $row, $x1 - $x0 + 1, 1);

            $gap     = max(0, $rect->width - $lo - $rd - strlen($left) - strlen($right));
            $edges[] = str_repeat(' ', $lo) . $left . str_repeat(' ', $gap) . $right;
        }
        $this->stamp($r, $rect->x, $rect->y, $edges);

        if (!$active) return;

        // The three rows of the panel's top edge, opened under the tab.
        $below = $rect->bottom() + 1;
        $r->setForeground(...self::TONE['E']);
        $r->fillRect($rect->x + 3, $below, $rect->width - 6, 1);
        $r->fillRect($rect->x + 2, $below + 1, $rect->width - 4, 1);
        $r->fillRect($rect->x + 1, $below + 2, $rect->width - 2, 1);
        $this->stamp($r, $rect->x + 1, $below, ['CW', 'C']);
        $this->stamp($r, $rect->right() - 2, $below, ['DB']);
    }

    /**
     * The left edge of one tab row: how far in it starts, and its pixels.
     *
     * @return array{int, string}
     */
    private function tabLeftEdge(int $row, int $height, bool $active): array
    {
        if ($row < 5) {
            // The rounded top, relative to where the straight slope ends.
            $base = intdiv($height - 4, 3);
            [$extra, $pixels] = $active
                ? [[5, '2'], [3, '2#B'], [2, '2BC'], [1, '2BWW'], [1, '#CW']][$row]
                : [[5, '2'], [3, '2#A'], [2, '2AC'], [1, '2ACD'], [1, '#CD']][$row];

            return [$base + $extra, $pixels];
        }

        $fromBottom = $height - 1 - $row;
        $offset     = intdiv($fromBottom + 2, 3);
        $step       = $fromBottom % 3 === 0;

        if ($active) return [$offset, $step ? '2BW' : '#CW'];

        return [$offset, $fromBottom === 0 ? '#AD' : ($step ? '2AD' : '#CD')];
    }

    /**
     * The right edge of one tab row: how far in its last pixel is, and its
     * pixels. The right side is drawn a little heavier than the left.
     *
     * @return array{int, string}
     */
    private function tabRightEdge(int $row, int $height, bool $active): array
    {
        $fromBottom = $height - 1 - $row;

        if ($row < 4) {
            if ($active) {
                $base = intdiv($height - 5 + 2, 3);

                return [[$base + 4, ''], [$base + 2, 'B##'], [$base + 1, 'D8#'], [$base, 'B42']][$row];
            }
            $base = intdiv($height - 5, 3);

            return [[$base + 5, ''], [$base + 3, 'BA##'], [$base + 2, '8#'], [$base, 'B43']][$row];
        }

        if ($fromBottom === 0) return [0, 'B4#'];

        $step = $fromBottom % 3 === 0;
        if ($active) {
            return $step ? [intdiv($fromBottom, 3), 'B42'] : [intdiv($fromBottom + 2, 3), 'D8#'];
        }

        return $step
            ? [intdiv($fromBottom, 3) - 1, 'B43']
            : [intdiv($fromBottom, 3), ($fromBottom % 3 === 2 ? '8' : 'A') . '#'];
    }

    /**
     * The panel under the tabs: #EEEEEE inside a black frame, with a
     * #CCCCCC / #999999 ring and a white / #BBBBBB ring inside it. The corners
     * where light meets dark take the colour between the two.
     */
    public function tabPanel(Renderer $r, Rect $rect): void
    {
        $p = $this->palette;

        $this->fill($r, $rect, Surface::Panel);
        $this->outline($r, $rect, $p->frame);

        if ($rect->width < 8 || $rect->height < 8) return;

        [$x, $y, $right, $bottom] = [$rect->x + 1, $rect->y + 1, $rect->right() - 1, $rect->bottom() - 1];

        $r->setForeground(...self::GRAY_CAPTION);
        $r->drawLines([[$x, $y, $right - 1, $y], [$x, $y, $x, $bottom - 1]]);
        $r->setForeground(...self::GRAY_LINE);
        $r->drawLines([[$right, $y + 1, $right, $bottom], [$x + 1, $bottom, $right, $bottom]]);
        $r->setForeground(...$p->face);
        $r->drawPixels([[$right, $y], [$x, $bottom]]);

        $r->setForeground(...$p->faceHighlight);
        $r->drawLines([[$x + 1, $y + 1, $right - 2, $y + 1], [$x + 1, $y + 1, $x + 1, $bottom - 2]]);
        $r->setForeground(...self::GRAY_TROUGH);
        $r->drawLines([[$right - 1, $y + 2, $right - 1, $bottom - 1], [$x + 2, $bottom - 1, $right - 1, $bottom - 1]]);
    }

    // -------------------------------------------------------------------------
    // Scrolling and sliders
    // -------------------------------------------------------------------------

    /**
     * An idle bar is flat #EEEEEE. One with something to scroll is #AAAAAA,
     * shaded #777777 then #888888 from the near end and one side, and
     * #BBBBBB then #CCCCCC along the other side. Both straight off Mac OS 9:
     * the Finder's empty bars and the Control Panels window's scrolled one.
     *
     * The far end has no line of its own: both arrows sit there, and the
     * first of them draws the line between.
     */
    public function scrollTrack(Renderer $r, Rect $rect, bool $horizontal, bool $scrollable): void
    {
        if ($rect->isEmpty()) return;

        $put    = $this->alongAcross($r, $rect, $horizontal);
        $length = $horizontal ? $rect->width : $rect->height;
        $across = $horizontal ? $rect->height : $rect->width;

        $put(0, 0, $length, $across, $scrollable ? self::GRAY_MID : self::GRAY_LIGHT);

        if ($scrollable && $across >= 8) {
            $put(1, $across - 3, $length - 1, 1, self::GRAY_TROUGH);
            $put(1, $across - 2, $length - 1, 1, self::GRAY_CAPTION);
            $put(1, 2, $length - 1, 1, self::GRAY_WELL);
            $put(2, 2, 1, $across - 5, self::GRAY_WELL);
            $put(1, 1, $length - 1, 1, self::GRAY_DARK);
            $put(1, 1, 1, $across - 3, self::GRAY_DARK);
        }

        $frame = $this->palette->frame;
        $put(0, 0, $length, 1, $frame);
        $put(0, $across - 1, $length, 1, $frame);
        $put(0, 0, 1, $across, $frame);
    }

    /**
     * An arrow in its own cell at the far end of the bar: white along two
     * sides, #BBBBBB along the other two, and a black triangle eight pixels
     * wide and four deep. Idle, the cell is flat #EEEEEE with a grey triangle.
     *
     * Each cell draws the line at its near edge, and the last one also closes
     * the bar. The original shares every line, so its cells are 15 pixels
     * apart; these are 16, which leaves the first cell one row longer.
     */
    public function scrollArrow(Renderer $r, Rect $rect, Direction $direction, ControlState $state): void
    {
        if ($rect->isEmpty()) return;

        $horizontal = $direction === Direction::Left || $direction === Direction::Right;
        $last       = $direction === Direction::Down || $direction === Direction::Right;
        $idle       = $state === ControlState::Disabled;

        $put    = $this->alongAcross($r, $rect, $horizontal);
        $length = $horizontal ? $rect->width : $rect->height;
        $across = $horizontal ? $rect->height : $rect->width;
        $body   = $length - 1 - ($last ? 1 : 0);

        $put(1, 1, $body, $across - 2, match (true) {
            $idle               => self::GRAY_LIGHT,
            $state->isPressed() => self::GRAY_MID,
            default             => $this->palette->face,
        });

        if (!$idle && $body >= 4 && $across >= 6) {
            $light = $state->isPressed() ? self::GRAY_DARK : $this->palette->faceHighlight;
            $dark  = $state->isPressed() ? self::GRAY_LIGHT : self::GRAY_TROUGH;
            $put(1, 1, $body - 1, 1, $light);
            $put(1, 1, 1, $across - 3, $light);
            $put(2, $across - 2, $body - 1, 1, $dark);
            $put($body, 2, 1, $across - 3, $dark);
        }

        // The triangle: 2, 4, 6 and 8 pixels, starting five rows into the cell.
        $ink    = $idle ? self::GRAY_WELL : $this->palette->text;
        $centre = intdiv($across, 2);
        for ($i = 0; $i < 4; $i++) {
            $at = $last ? 9 - $i : 6 + $i;
            $put($at, $centre - 1 - $i, 1, 2 * $i + 2, $ink);
        }

        $frame = $this->palette->frame;
        $put(0, 0, 1, $across, match (true) {
            !$idle  => $frame,
            $last   => self::GRAY_WELL,
            default => self::TONE['5'],
        });
        $put(0, 0, $length, 1, $frame);
        $put(0, $across - 1, $length, 1, $frame);
        if ($last) $put($length - 1, 0, 1, $across, $frame);
    }

    /**
     * A fill that takes its rectangle as (along, across, length, thickness),
     * so one drawing serves a vertical bar and a horizontal one.
     *
     * @return \Closure(int, int, int, int, array{int,int,int}): void
     */
    private function alongAcross(Renderer $r, Rect $rect, bool $horizontal): \Closure
    {
        return static function (int $along, int $across, int $length, int $thickness, array $colour) use ($r, $rect, $horizontal): void {
            if ($length <= 0 || $thickness <= 0) return;

            $r->setForeground(...$colour);
            if ($horizontal) {
                $r->fillRect($rect->x + $along, $rect->y + $across, $length, $thickness);
            } else {
                $r->fillRect($rect->x + $across, $rect->y + $along, $thickness, $length);
            }
        };
    }

    /**
     * The scroll box is the one control Mac OS 9 tints: #9999FF with a #CCCCFF
     * edge on two sides and a #6666CC edge on the other two, between two black
     * lines. Four pairs of grip lines sit in its middle: a pale one over a
     * #333399 one that runs a pixel further. (The Appearance panel called this
     * "Lavender … for menus and controls".)
     */
    public function scrollThumb(Renderer $r, Rect $rect, bool $horizontal): void
    {
        if ($rect->isEmpty()) return;

        $put    = $this->alongAcross($r, $rect, $horizontal);
        $length = $horizontal ? $rect->width : $rect->height;
        $across = $horizontal ? $rect->height : $rect->width;

        $put(0, 0, $length, $across, $this->palette->frame);
        if ($length < 4 || $across < 6) return;

        $put(1, 1, $length - 2, $across - 2, self::TONE['p']);
        $put(1, 1, $length - 2, 1, self::TONE['l']);
        $put(1, 1, 1, $across - 3, self::TONE['l']);
        $put(1, 1, 1, 1, self::GRAY_LIGHT);
        $put(2, $across - 2, $length - 3, 1, self::TONE['m']);
        $put($length - 2, 2, 1, $across - 3, self::TONE['m']);
        $put($length - 2, 1, 1, 1, self::TONE['p']);

        // The grip needs eight rows and some room either side of them.
        $inside = $length - 2;
        if ($inside < 16 || $across < 13) return;

        $start = 1 + intdiv($inside - 8, 2);
        for ($i = 0; $i < 4; $i++) {
            $put($start + 2 * $i, 4, 1, 1, self::GRAY_LIGHT);
            $put($start + 2 * $i, 5, 1, $across - 10, self::TONE['l']);
            $put($start + 2 * $i + 1, 5, 1, $across - 9, self::TONE['n']);
        }
    }

    /** Thin channel: black frame, grey interior, white hairline beneath it. */
    public function sliderTrack(Renderer $r, Rect $rect, bool $horizontal): void
    {
        $r->setForeground(...self::GRAY_WELL);
        $r->fillRect($rect->x, $rect->y, $rect->width, $rect->height);
        $this->outline($r, $rect, $this->palette->frame);

        $r->setForeground(...$this->palette->faceHighlight);
        if ($horizontal) {
            $r->drawLines([[$rect->x, $rect->bottom() + 1, $rect->right(), $rect->bottom() + 1]]);
        } else {
            $r->drawLines([[$rect->right() + 1, $rect->y, $rect->right() + 1, $rect->bottom()]]);
        }
    }

    /**
     * The slider thumb really is pointed in Mac OS 9 — a lavender shield aimed
     * at the tick marks, with three grip lines across it.
     */
    public function sliderThumb(Renderer $r, Rect $rect, Direction $point, bool $focused): void
    {
        $p    = $this->palette;
        $tip  = $this->metrics->trackbarThumbPoint;
        $vert = $point === Direction::Down || $point === Direction::Up;

        $body = $vert
            ? Rect::of($rect->x, $rect->y, $rect->width, $rect->height - $tip)
            : Rect::of($rect->x, $rect->y, $rect->width - $tip, $rect->height);

        // Shield body.
        $r->setForeground(...$p->selection);
        $r->fillRect($body->x, $body->y, $body->width, $body->height);

        // Point, narrowing one step per row/column.
        for ($i = 0; $i < $tip; $i++) {
            if ($vert) {
                $w = $body->width - 2 * $i;
                if ($w <= 0) break;
                $r->setForeground(...$p->selection);
                $r->fillRect($body->x + $i, $body->bottom() + 1 + $i, $w, 1);
            } else {
                $h = $body->height - 2 * $i;
                if ($h <= 0) break;
                $r->setForeground(...$p->selection);
                $r->fillRect($body->right() + 1 + $i, $body->y + $i, 1, $h);
            }
        }

        // Black outline + a light glint along the top.
        $r->setForeground(...$p->frame);
        if ($vert) {
            $r->drawLines([
                [$body->x, $body->y, $body->right(), $body->y],
                [$body->x, $body->y, $body->x, $body->bottom()],
                [$body->right(), $body->y, $body->right(), $body->bottom()],
                [$body->x, $body->bottom(), $body->x + $tip, $body->bottom() + $tip],
                [$body->right(), $body->bottom(), $body->right() - $tip, $body->bottom() + $tip],
            ]);
        } else {
            $r->drawLines([
                [$body->x, $body->y, $body->right(), $body->y],
                [$body->x, $body->y, $body->x, $body->bottom()],
                [$body->x, $body->bottom(), $body->right(), $body->bottom()],
                [$body->right(), $body->y, $body->right() + $tip, $body->y + $tip],
                [$body->right(), $body->bottom(), $body->right() + $tip, $body->bottom() - $tip],
            ]);
        }

        $r->setForeground(...self::GRAY_LIGHT);
        $r->drawLines([[$body->x + 1, $body->y + 1, $body->right() - 1, $body->y + 1]]);

        // Three grip lines across the travel axis.
        $grip = $body->inset(3);
        if (!$grip->isEmpty()) {
            $r->setForeground(...self::PROGRESS_RAMP[1]);
            if ($vert) {
                $cx = $grip->centerX();
                foreach ([-2, 0, 2] as $d) {
                    $r->drawLines([[$cx + $d, $grip->y, $cx + $d, $grip->bottom()]]);
                }
            } else {
                $cy = $grip->centerY();
                foreach ([-2, 0, 2] as $d) {
                    $r->drawLines([[$grip->x, $cy + $d, $grip->right(), $cy + $d]]);
                }
            }
        }

        if ($focused) {
            $this->focusRect($r, $rect->inset(-2));
        }
    }

    /** {@inheritDoc} */
    public function tick(Renderer $r, Rect $rect): void
    {
        if ($rect->isEmpty()) return;
        $r->setForeground(...self::GRAY_DARK);
        $r->fillRect($rect->x, $rect->y, $rect->width, $rect->height);
    }

    /**
     * Blue ramp with a bright line through the middle. The ends are rounded by
     * shading: a #6666CC column at the start with the ramp stepped one row
     * towards the centre beside it, and #333399 then #000055 at the far end.
     * Row for row off the installer's bar, which is ten rows tall.
     */
    public function progressFill(Renderer $r, Rect $rect, bool $horizontal): void
    {
        if ($rect->isEmpty()) return;

        $ramp   = self::PROGRESS_RAMP;
        $steps  = count($ramp);
        $put    = $this->alongAcross($r, $rect, $horizontal);
        $length = $horizontal ? $rect->width : $rect->height;
        $across = $horizontal ? $rect->height : $rect->width;
        $centre = intdiv($steps - 1, 2);

        for ($i = 0; $i < $across; $i++) {
            $stop = min($steps - 1, intdiv($i * $steps, max(1, $across)));
            $put(0, $i, $length, 1, $ramp[$stop]);

            if ($length < 5) continue;

            // Start cap: one column of #6666CC, then the row nearer the centre.
            $put(0, $i, 1, 1, $ramp[1]);
            $put(1, $i, 1, 1, $ramp[$stop + ($stop <=> $centre) * -1]);

            // End cap.
            $put($length - 2, $i, 1, 1, match (true) {
                $stop === 1          => $ramp[1],
                $stop === $steps - 1 => $ramp[$steps - 1],
                default              => $ramp[0],
            });
            $put($length - 1, $i, 1, 1, $stop === 0 ? $ramp[0] : $ramp[$steps - 1]);

            // The bright line stops one pixel before the cap.
            if ($stop === $centre) $put($length - 3, $i, 1, 1, $ramp[$centre - 1]);
        }
    }

    // -------------------------------------------------------------------------
    // Menus
    // -------------------------------------------------------------------------

    /** The classic Mac menu bar is white with a hairline under it. */
    public function menuBar(Renderer $r, Rect $rect): void
    {
        $r->setForeground(...$this->palette->forSurface(Surface::MenuBar));
        $r->fillRect($rect->x, $rect->y, $rect->width, $rect->height);

        $r->setForeground(...$this->palette->frame);
        $r->drawLines([[$rect->x, $rect->bottom(), $rect->right(), $rect->bottom()]]);
    }

    /** Menus are #DDDDDD sheets with a black frame and a hard drop shadow. */
    public function menuPopup(Renderer $r, Rect $rect): void
    {
        $p = $this->palette;

        // Shadow first, offset down-right, then the sheet over it.
        $r->setForeground(...self::GRAY_WELL);
        $r->fillRect($rect->x + 3, $rect->y + 3, $rect->width, $rect->height);

        $this->fill($r, $rect, Surface::Menu);
        $this->outline($r, $rect, $p->frame);

        $r->setForeground(...$p->faceHighlight);
        $r->drawLines([
            [$rect->x + 1, $rect->y + 1, $rect->right() - 1, $rect->y + 1],
            [$rect->x + 1, $rect->y + 1, $rect->x + 1, $rect->bottom() - 1],
        ]);
    }

    /** {@inheritDoc} */
    public function popupFrame(Renderer $r, Rect $rect): void
    {
        $r->setForeground(...self::GRAY_WELL);
        $r->fillRect($rect->x + 3, $rect->y + 3, $rect->width, $rect->height);

        $this->fill($r, $rect, Surface::Content);
        $this->outline($r, $rect, $this->palette->frame);
    }

    /** {@inheritDoc} */
    public function separator(Renderer $r, Rect $rect, bool $horizontal): void
    {
        $r->setForeground(...self::GRAY_WELL);
        if ($horizontal) {
            $r->drawLines([[$rect->x, $rect->y, $rect->right(), $rect->y]]);
            $r->setForeground(...$this->palette->faceHighlight);
            $r->drawLines([[$rect->x, $rect->y + 1, $rect->right(), $rect->y + 1]]);
            return;
        }
        $r->drawLines([[$rect->x, $rect->y, $rect->x, $rect->bottom()]]);
        $r->setForeground(...$this->palette->faceHighlight);
        $r->drawLines([[$rect->x + 1, $rect->y, $rect->x + 1, $rect->bottom()]]);
    }

    // -------------------------------------------------------------------------
    // Window frame
    // -------------------------------------------------------------------------

    /**
     * A flat bar: #CCCCCC on the active window, and the face's #DDDDDD on one
     * that is not. The stripes are a separate pass, see {@see captionGrab()}.
     */
    public function caption(Renderer $r, Rect $rect, bool $active): void
    {
        if ($rect->isEmpty()) return;

        $r->setForeground(...$this->captionBackground($active));
        $r->fillRect($rect->x, $rect->y, $rect->width, $rect->height);
    }

    /**
     * The grab texture: six white rows with a #777777 row under each. The dark
     * rows sit one pixel to the right of the white ones, which is what makes
     * each stripe read as a ridge.
     *
     * The twelve rows end four rows above the bottom of the bar, as in the
     * original. In the main window the bar is 16 rows, so they start at its
     * top row, and the two plain rows above them belong to the window frame.
     * A dialog's bar is 18 rows because its frame is thinner, and there the
     * stripes start two rows down. Counting from the bottom gives both.
     */
    public function captionGrab(Renderer $r, Rect $band, bool $active): void
    {
        if (!$active || $band->width < 2) return;

        $rows = min(12, max(0, $band->height - 4));
        $rows -= $rows % 2;
        $top  = $band->y + $band->height - 4 - $rows;
        for ($i = 0; $i < $rows; $i += 2) {
            $r->setForeground(...$this->palette->faceHighlight);
            $r->fillRect($band->x, $top + $i, $band->width - 1, 1);
            $r->setForeground(...self::GRAY_DARK);
            $r->fillRect($band->x + 1, $top + $i + 1, $band->width - 1, 1);
        }
    }

    /**
     * Bold, centred, with a plain patch cleared out of the stripes behind it —
     * measured in bold so the patch is the right width.
     */
    public function captionTitle(Renderer $r, Rect $rect, string $title, bool $active): void
    {
        if ($title === '' || $rect->isEmpty()) return;

        $r->withBold(function () use ($r, $rect, $title, $active): void {
            $clipped = TextClip::toWidth($title, max(0, $rect->width - 12), $r);
            if ($clipped === '') return;

            $width = $r->measureText($clipped);
            $x     = $rect->x + intdiv($rect->width - $width, 2);

            $r->setForeground(...$this->captionBackground($active));
            $r->fillRect($x - 5, $rect->y, $width + 10, $rect->height);

            $this->text(
                $r,
                $clipped,
                $x,
                $r->baselineYForRect($rect->y, $rect->height),
                $active ? TextStyle::Caption : TextStyle::CaptionInactive,
            );
        });
    }

    /** {@inheritDoc} */
    protected function captionBackground(bool $active): array
    {
        return $active ? self::GRAY_CAPTION : $this->palette->face;
    }


    /**
     * Close, zoom and collapse boxes, 13 pixels square: a #222222 frame with a
     * #888888 hairline above and to its left and a white one below and to its
     * right, around a small raised face filled with a 45° grey ramp. Copied
     * pixel for pixel from a Finder window. They disappear on an inactive
     * window, exactly as they did.
     */
    public function captionButton(
        Renderer $r,
        Rect $rect,
        CaptionButton $button,
        ControlState $state,
        bool $active,
    ): void {
        if (!$active) return;

        if ($rect->width < 13 || $rect->height < 13) {
            $this->outline($r, $rect, self::INK);
            return;
        }

        $x = $rect->x + intdiv($rect->width - 13, 2);
        $y = $rect->y + intdiv($rect->height - 13, 2);

        $this->stamp($r, $x, $y, self::CAPTION_BOX);

        // A pressed box inverts to the ink colour, which is how they flash.
        if ($state->isPressed()) {
            $r->setForeground(...self::INK);
            $r->fillRect($x + 2, $y + 2, 9, 9);
            return;
        }

        $r->setForeground(...self::INK);
        switch ($button) {
            case CaptionButton::Maximize:
            case CaptionButton::Restore:
                // A smaller pane in the top left corner of the box.
                $r->fillRect($x + 7, $y + 2, 1, 5);
                $r->fillRect($x + 2, $y + 7, 6, 1);
                return;

            case CaptionButton::Minimize:
                // Two rules across: the window shade.
                $r->fillRect($x + 2, $y + 5, 9, 1);
                $r->fillRect($x + 2, $y + 7, 9, 1);
                return;

            case CaptionButton::Close:
            case CaptionButton::Menu:
                // Both are plain in Mac OS.
                return;
        }
    }

    /**
     * The window's edge, from the outside in: black, then white along the top
     * and left with #999999 along the bottom and right, then two pixels of the
     * caption grey. An inactive window keeps only a #555555 line around the
     * face colour.
     */
    public function windowBorder(Renderer $r, Rect $rect, bool $active = true): void
    {
        $t = $this->metrics->windowBorder;
        if ($t <= 0 || $rect->isEmpty()) return;

        $fill = $active ? self::GRAY_CAPTION : $this->palette->face;
        for ($i = 1; $i < $t; $i++) {
            $ring = $rect->inset($i);
            if ($ring->isEmpty()) break;
            $this->outline($r, $ring, $fill);
        }

        $this->outline($r, $rect, $active ? $this->palette->frame : self::TONE['5']);

        $ring = $rect->inset(1);
        if (!$active || $t < 2 || $ring->width < 2 || $ring->height < 2) return;

        // The outer #999999 / white pair of the edge; the inner pair belongs to
        // the client area and is drawn by clientEdge().
        $r->setForeground(...$this->palette->faceHighlight);
        $r->drawLines([
            [$ring->x, $ring->y, $ring->right() - 1, $ring->y],
            [$ring->x, $ring->y, $ring->x, $ring->bottom() - 1],
        ]);
        $r->setForeground(...self::GRAY_LINE);
        $r->drawLines([
            [$ring->x + 1, $ring->bottom(), $ring->right(), $ring->bottom()],
            [$ring->right(), $ring->y + 1, $ring->right(), $ring->bottom()],
        ]);
    }

    /**
     * A sunken pair hugging the client area: #999999 above and to the left,
     * white below and to the right, then a black frame. The two corners where
     * grey meets white stay the caption grey. Inactive, it is the face colour
     * and a #555555 frame.
     */
    public function clientEdge(Renderer $r, Rect $content, bool $active = true): void
    {
        if ($content->isEmpty()) return;

        $outer = $content->inset(-2);

        if (!$active) {
            $this->outline($r, $outer, $this->palette->face);
            $this->outline($r, $content->inset(-1), self::TONE['5']);
            return;
        }

        $this->outline($r, $outer, self::GRAY_CAPTION);
        $r->setForeground(...self::GRAY_LINE);
        $r->drawLines([
            [$outer->x, $outer->y, $outer->right() - 1, $outer->y],
            [$outer->x, $outer->y, $outer->x, $outer->bottom() - 1],
        ]);
        $r->setForeground(...$this->palette->faceHighlight);
        $r->drawLines([
            [$outer->x + 1, $outer->bottom(), $outer->right(), $outer->bottom()],
            [$outer->right(), $outer->y + 1, $outer->right(), $outer->bottom()],
        ]);

        $this->outline($r, $content->inset(-1), $this->palette->frame);
    }

    /** Disclosure triangle, not a boxed [+]/[−]. */
    public function treeToggle(Renderer $r, Rect $rect, bool $expanded, bool $onSelection): void
    {
        $this->arrow(
            $r,
            $rect,
            $expanded ? Direction::Down : Direction::Right,
            $this->palette->text,
            $this->metrics->smallArrowSize + 1,
        );
    }

    /** {@inheritDoc} */
    public function focusRect(Renderer $r, Rect $rect): void
    {
        if ($rect->isEmpty()) return;
        $this->outline($r, $rect, $this->palette->accent);
    }

    /** Mac OS greys disabled text out; it never engraves it like Windows. */
    protected function drawDisabledText(Renderer $r, string $text, int $x, int $baselineY): void
    {
        $r->setForeground(...$this->palette->textDisabled);
        $r->drawGlyphs($text, $x, $baselineY);
    }

    /** {@inheritDoc} */
    public function messageIcon(Renderer $r, Rect $rect, MessageIcon $icon): void
    {
        $p = $this->palette;

        [$bg, $label] = match ($icon) {
            MessageIcon::Error       => [$p->iconError,    '!'],
            MessageIcon::Warning     => [$p->iconWarning,  '!'],
            MessageIcon::Question    => [$p->iconQuestion, '?'],
            MessageIcon::Information => [$p->iconInfo,     'i'],
        };

        $r->setForeground(...$bg);
        $r->fillRect($rect->x + 1, $rect->y + 1, $rect->width - 2, $rect->height - 2);
        $this->roundedFrame($r, $rect, $p->frame);

        $r->setForeground(...$p->faceHighlight);
        $r->drawGlyphs(
            $label,
            $rect->centerX() - intdiv($r->measureText($label), 2),
            $rect->centerY() + intdiv($r->fontAscent(), 2),
        );
    }

    // -------------------------------------------------------------------------
    // Platinum-specific helpers
    // -------------------------------------------------------------------------

    /**
     * Draws a block of pixels written as rows of {@see TONE} letters; see
     * {@see BaseChrome::stampPixels()}.
     *
     * @param list<string> $rows
     */
    private function stamp(Renderer $r, int $x, int $y, array $rows, string $from = '', string $to = ''): void
    {
        $this->stampPixels($r, $x, $y, $rows, self::TONE, $from, $to);
    }

    /** Rectangle outline with the four corner pixels left out. */
    private function roundedFrame(Renderer $r, Rect $rect, array $color): void
    {
        $r->setForeground(...$color);
        $this->roundedFrameOn($r, $rect);
    }

    /** As {@see roundedFrame()} but leaves the current colour alone. */
    private function roundedFrameOn(Renderer $r, Rect $rect): void
    {
        if ($rect->width <= 2 * self::CORNER || $rect->height <= 2 * self::CORNER) {
            $r->drawRect($rect->x, $rect->y, max(0, $rect->width - 1), max(0, $rect->height - 1));
            return;
        }

        $c = self::CORNER;
        $r->drawLines([
            [$rect->x + $c,  $rect->y,         $rect->right() - $c, $rect->y],
            [$rect->x + $c,  $rect->bottom(),  $rect->right() - $c, $rect->bottom()],
            [$rect->x,       $rect->y + $c,    $rect->x,            $rect->bottom() - $c],
            [$rect->right(), $rect->y + $c,    $rect->right(),      $rect->bottom() - $c],
        ]);
    }

    /** A 45° grey ramp clipped to a disc, for a radio button that is not 12 pixels. */
    private function diagonalRampDisc(Renderer $r, int $cx, int $cy, int $radius): void
    {
        if ($radius <= 0) return;

        $steps   = count(self::BOX_RAMP);
        $span    = max(1, 4 * $radius);
        $buckets = array_fill(0, $steps, []);

        for ($dy = -$radius; $dy <= $radius; $dy++) {
            $half = (int) floor(sqrt(max(0, $radius * $radius - $dy * $dy)));
            for ($dx = -$half; $dx <= $half; $dx++) {
                $stop = min($steps - 1, intdiv(($dx + $dy + 2 * $radius) * $steps, $span));
                $buckets[$stop][] = [$cx + $dx, $cy + $dy];
            }
        }

        foreach ($buckets as $stop => $points) {
            if ($points === []) continue;
            $r->setForeground(...self::BOX_RAMP[$stop]);
            $r->drawPixels($points);
        }
    }

    /**
     * Grow box: three diagonal ridges, each a white leading edge with a #777777
     * one two pixels behind it. Transcribed from the corner of a Mac OS 9
     * window; it deliberately paints no background so it sits on whatever strip
     * hosts it.
     */
    public function grip(Renderer $r, Rect $rect): void
    {
        $side = min($rect->width, $rect->height);
        if ($side < 8) return;

        $box = $rect->rightSlice($side)->bottomSlice($side);

        // Ridges run along the anti-diagonals, four pixels apart, clipped to a
        // band so the texture reads as three strokes rather than a full hatch.
        $base   = intdiv($side, 2) + 1;
        $firstY = 3;
        $lastY  = $side - 5;

        $whites = [];
        $darks  = [];

        for ($k = 0; $k < 3; $k++) {
            $c = $base + 4 * $k;
            for ($by = $firstY; $by <= $lastY; $by++) {
                foreach ([[$c, &$whites], [$c + 2, &$darks]] as [$diagonal, &$into]) {
                    $bx = $diagonal - $by;
                    if ($bx < 1 || $bx > $side - 2) continue;
                    $into[] = [$box->x + $bx, $box->y + $by];
                }
                unset($into);
            }
        }

        if ($whites !== []) {
            $r->setForeground(...$this->palette->faceHighlight);
            $r->drawPixels($whites);
        }
        if ($darks !== []) {
            $r->setForeground(...self::GRAY_DARK);
            $r->drawPixels($darks);
        }
    }
}

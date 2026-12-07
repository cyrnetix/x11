<?php
declare(strict_types=1);

/**
 * System 7: the sampled pixels, pinned.
 *
 * Every expected string here is a line of a real System 7.0 screenshot from
 * GUIdebook (guidebookgallery.org/screenshots/macos70), copied, in the same
 * notation as {@see platinum_test.php}: `EEEEEE*2` is two pixels of that
 * colour and `------` is a pixel the chrome left alone.
 *
 * Only what a screenshot shows is pinned. The check box, a window that is not
 * in front, and held controls are not in any of them, and neither are tabs or
 * sliders, which System 7 did not have.
 */
require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/lib/WireRaster.php';

use Cyrnetix\X11\Drawing\Rect;
use Cyrnetix\X11\Drawing\Renderer;
use Cyrnetix\X11\Theme\ControlState;
use Cyrnetix\X11\Theme\Direction;
use Cyrnetix\X11\Theme\CaptionButton;
use Cyrnetix\X11\Theme\System7\System7Theme;
use Cyrnetix\X11\Theme\ThemeManager;
use Cyrnetix\X11\UI\Painter\WindowFramePainter;
use Cyrnetix\X11\UI\Widget\WindowFrame;
use Cyrnetix\X11\UI\WidgetTree;

$fail = 0;
$check = function (string $what, $got, $want) use (&$fail): void {
    $ok = $got === $want;
    if (!$ok) $fail++;
    $show = static fn($v): string => is_array($v) ? (string) json_encode($v) : (is_string($v) ? $v : var_export($v, true));
    printf("  %-58s %s\n", $what, $ok ? 'ok' : 'FAIL');
    if (!$ok) printf("      got  %s\n      want %s\n", $show($got), $show($want));
};

/** A raster of what a paint drew, from a renderer of its own. */
$rasterOf = static function (callable $paint): Raster {
    $sink = new Sink();
    $r    = new Renderer();
    $r->init($sink, windowId: 0x100, gcId: 0x200);
    $paint($r);
    $r->flush();

    $raster = new Raster();
    $raster->replay($sink->written);

    return $raster;
};

/** Writes a run list the short way: "# W C*2" with one letter per grey. */
$runs = static function (string $short): string {
    $tones = [
        '#' => '000000', 'W' => 'FFFFFF', 'E' => 'EEEEEE', 'D' => 'DDDDDD', 'C' => 'CCCCCC', 'B' => 'BBBBBB',
        'A' => 'AAAAAA', '9' => '999999', '8' => '888888', '7' => '777777', '5' => '555555', '4' => '444444',
        '3' => '333333', '2' => '222222', '-' => '------',
        'l' => 'CCCCFF', 's' => '333366', 'a' => 'A3A3D7', 'g' => 'A4A4A4', 'r' => '666699', 'v' => '7A7A99',
    ];
    $out = [];
    foreach (explode(' ', $short) as $run) {
        [$tone, $count] = array_pad(explode('*', $run), 2, '1');
        $out[] = $tones[$tone] . '*' . $count;
    }

    return implode(' ', $out);
};

$themes = new ThemeManager(new System7Theme());
$chrome = $themes->chrome();
$m      = $themes->metrics();
$tree   = new WidgetTree($themes);

// ---- a window: the Finder's "Mac OS 7.0", 406 x 208 -------------------------
// system/managers/filemanager/macos70.png, without its one-pixel shadow.
echo "a window's frame and caption\n";
$frame = new WindowFrame(406, 208, '', drawsChrome: true);
$tree->addRoot($frame);
$window = $rasterOf(static fn(Renderer $r) => (new WindowFramePainter($themes))->paint($frame, $r));

$check('down the title bar: lavender, six stripes, shadow, black',
    $window->runs(30, 0, 30, 18), $runs('# l E*2 7 E 7 E 7 E 7 E 7 E 7 E*2 a #'));
$check('the close box: its top row, one clear pixel either side',
    $window->runs(0, 4, 22, 4), $runs('# l 7*6 E s*11 E 7*2'));
$check('  its lit second row', $window->runs(0, 5, 22, 5), $runs('# l E*7 s l*10 E*3'));
$check('  through its middle', $window->runs(0, 10, 22, 10), $runs('# l 7*6 E s l g*7 s l E 7*2'));
$check('  the inner frame\'s bottom', $window->runs(0, 13, 22, 13), $runs('# l E*7 s l s*8 l E*3'));
$check('the zoom box, with its smaller square',
    [$window->runs(376, 6, 405, 6), $window->runs(376, 10, 405, 10)],
    [$runs('7*9 E s l g*4 s g*2 s l E 7*6 a #'), $runs('7*9 E s l s*5 g*2 s l E 7*6 a #')]);
$check('the bar\'s right end: highlight, then shadow at the corner',
    $window->runs(400, 1, 405, 1), $runs('l*4 a #'));
$check('its shadow row starts at the left corner', $window->runs(0, 17, 5, 17), $runs('# a*5'));
$check('the frame is one black line', [$window->runs(0, 100, 2, 100), $window->runs(403, 100, 405, 100)],
    [$runs('# -*2'), $runs('-*2 #')]);

$buttons = [];
foreach ($frame->captionButtons(new Renderer()) as [$button, $rect]) $buttons[$button->name] = [$rect->x, $rect->y, $rect->width];
$check('a close box and a zoom box, eight pixels in', $buttons, ['Close' => [9, 4, 11], 'Maximize' => [386, 4, 11]]);
$check('nothing to minimise with', in_array(CaptionButton::Minimize, [...$m->captionLeading, ...$m->captionTrailing], true), false);

// ---- the Open dialog ----------------------------------------------------------
// interface/dialogs/openfile/macos70.png, 360 x 246.
echo "a dialog's frame\n";
$dialog = $rasterOf(static fn(Renderer $r) => $chrome->dialogFrame($r, Rect::of(0, 0, 360, 246)));
$check('black, lavender, grey, the darker tone, black', $dialog->runs(0, 100, 5, 100), $runs('# l B v # W'));
$check('the other way round on the right', $dialog->runs(354, 100, 359, 100), $runs('W # l B v #'));
$check('and at the bottom', $dialog->runs(100, 240, 100, 245), $runs('W # l B v #'));
$check('the top', $dialog->runs(100, 0, 100, 5), $runs('# l B v # W'));

echo "buttons\n";
$desktop = $rasterOf(static fn(Renderer $r) => $chrome->button($r, Rect::of(260, 100, 74, 20), ControlState::Normal));
$check('Desktop: a corner that turns over three pixels',
    [$desktop->runs(260, 100, 266, 100), $desktop->runs(260, 101, 266, 101), $desktop->runs(260, 102, 266, 102), $desktop->runs(260, 103, 266, 103)],
    [$runs('-*3 #*4'), $runs('- #*2 W*4'), $runs('- # W*5'), $runs('# W*6')]);
$check('  white, with no shading', $desktop->runs(300, 100, 300, 119), $runs('# W*18 #'));

$open = $rasterOf(static fn(Renderer $r) => $chrome->button($r, Rect::of(256, 171, 88, 28), ControlState::Default));
$check('Open, the default: a three-pixel ring',
    [$open->runs(256, 171, 266, 171), $open->runs(256, 172, 266, 172), $open->runs(256, 173, 266, 173)],
    [$runs('-*5 #*6'), $runs('-*3 #*8'), $runs('-*2 #*9')]);
$check('  one pixel of white, then the button',
    [$open->runs(256, 174, 266, 174), $open->runs(256, 175, 266, 175), $open->runs(256, 176, 266, 176), $open->runs(256, 177, 266, 177)],
    [$runs('- #*5 W*5'), $runs('- #*3 W*3 #*4'), $runs('#*4 W #*2 W*4'), $runs('#*3 W*2 # W*5')]);
$check('  across its middle', $open->runs(256, 185, 343, 185), $runs('#*3 W # W*78 # W #*3'));
$check('  the ring\'s lower corner', [$open->runs(256, 195, 266, 195), $open->runs(256, 198, 266, 198)],
    [$runs('- #*5 W*5'), $runs('-*5 #*6')]);

echo "a pop-up menu\n";
$popup = $rasterOf(static fn(Renderer $r) => $chrome->dropField($r, Rect::of(71, 14, 116, 19), false, false));
$check('a plain black outline', $popup->runs(71, 14, 186, 14), $runs('#*115 -'));
$check('the shadow starts three pixels down', [$popup->runs(71, 16, 186, 16), $popup->runs(71, 17, 186, 17)],
    [$runs('# W*113 # -'), $runs('# W*113 #*2')]);
$check('the triangle: eleven pixels at its top', $popup->runs(71, 20, 186, 20), $runs('# W*97 #*11 W*5 #*2'));
$check('  and one at its point', $popup->runs(71, 25, 186, 25), $runs('# W*102 # W*10 #*2'));
$check('the shadow under it starts three pixels in', $popup->runs(71, 32, 186, 32), $runs('-*3 #*113'));

// settings/general/macos70.png
echo "radio buttons\n";
$off = $rasterOf(static fn(Renderer $r) => $chrome->radioButton($r, Rect::of(143, 75, 12, 12), false, ControlState::Normal));
$check('a circle', [$off->runs(143, 75, 154, 75), $off->runs(143, 76, 154, 76), $off->runs(143, 77, 154, 77), $off->runs(143, 79, 154, 79)],
    [$runs('-*4 #*4 -*4'), $runs('-*2 #*2 W*4 #*2 -*2'), $runs('- # W*8 # -'), $runs('# W*10 #')]);
$on = $rasterOf(static fn(Renderer $r) => $chrome->radioButton($r, Rect::of(167, 75, 12, 12), true, ControlState::Normal));
$check('set: a dot six pixels across', [$on->runs(167, 78, 178, 78), $on->runs(167, 79, 178, 79), $on->runs(167, 83, 178, 83)],
    [$runs('- # W*2 #*4 W*2 # -'), $runs('# W*2 #*6 W*2 #'), $runs('- # W*2 #*4 W*2 # -')]);

// ---- a scrollbar: TeachText's window -------------------------------------------
// applications/office/texteditor/macos70.png, the bar at x = 553.
echo "a scrollbar\n";
$bar = $rasterOf(static function (Renderer $r) use ($chrome): void {
    $chrome->scrollTrack($r, Rect::of(553, 34, 16, 116), false, true);
    $chrome->scrollArrow($r, Rect::of(553, 18, 16, 16), Direction::Up, ControlState::Normal);
    $chrome->scrollThumb($r, Rect::of(553, 34, 16, 16), false);
});
$check('the up arrow\'s cell: white above, #777777 at the right', $bar->runs(553, 19, 568, 19), $runs('# W*13 7 #'));
$check('  the arrow\'s point', $bar->runs(553, 21, 568, 21), $runs('# W D*5 s D*6 7 #'));
$check('  its widest row of fill', $bar->runs(553, 25, 568, 25), $runs('# W D s a*7 s D*2 7 #'));
$check('  its barbs', $bar->runs(553, 26, 568, 26), $runs('# W s*4 a*3 s*4 D 7 #'));
$check('  its shaft and its foot', [$bar->runs(553, 28, 568, 28), $bar->runs(553, 30, 568, 30)],
    [$runs('# W D*3 s a*3 s D*4 7 #'), $runs('# W D*3 s*5 D*4 7 #')]);
$check('  the cell\'s last rows', [$bar->runs(553, 32, 568, 32), $bar->runs(553, 33, 568, 33)],
    [$runs('# 7*14 #'), $runs('#*16')]);
$check('the scroll box: a #555555 line, then its lit edge',
    [$bar->runs(553, 34, 568, 34), $bar->runs(553, 35, 568, 35), $bar->runs(553, 36, 568, 36)],
    [$runs('# 5*14 #'), $runs('# l*13 s #'), $runs('# l A*12 s #')]);
$check('  its grip', [$bar->runs(553, 37, 568, 37), $bar->runs(553, 38, 568, 38), $bar->runs(553, 39, 568, 39)],
    [$runs('# l A*3 a*6 A*3 s #'), $runs('# l A*3 l*6 A*3 s #'), $runs('# l A*3 r*6 A*3 s #')]);
$check('  down through the grip', $bar->runs(560, 34, 560, 49), $runs('5 l A a l r l r l r l r l A*2 s'));
$check('the trough: a dot on every fourth pixel, shifted by two each row',
    [$bar->runs(553, 50, 568, 50), $bar->runs(553, 51, 568, 51)],
    [$runs('# D 7 D*3 7 D*3 7 D*3 7 #'), $runs('# D*3 7 D*3 7 D*3 7 D*2 #')]);

// The Open dialog's list and the Finder window: nothing to scroll.
$idle = $rasterOf(static function (Renderer $r) use ($chrome): void {
    $chrome->scrollArrow($r, Rect::of(222, 37, 16, 16), Direction::Up, ControlState::Disabled);
    $chrome->scrollArrow($r, Rect::of(390, 177, 16, 16), Direction::Down, ControlState::Disabled);
});
$check('idle, the up arrow is a grey outline on a flat cell',
    [$idle->runs(222, 40, 237, 40), $idle->runs(222, 45, 237, 45), $idle->runs(222, 49, 237, 49)],
    [$runs('# E*6 7 E*7 #'), $runs('# E 7*4 E*3 7*4 E*2 #'), $runs('# E*4 7*5 E*5 #')]);
$check('  and the down arrow is the same, turned over',
    [$idle->runs(390, 180, 405, 180), $idle->runs(390, 184, 405, 184), $idle->runs(390, 189, 405, 189)],
    [$runs('# E*4 7*5 E*5 #'), $runs('# E 7*4 E*3 7*4 E*2 #'), $runs('# E*6 7 E*7 #')]);

$grow = $rasterOf(static fn(Renderer $r) => $chrome->grip($r, Rect::of(391, 193, 14, 14)));
$check('the size box: two overlapping squares',
    [$grow->runs(391, 195, 404, 195), $grow->runs(391, 198, 404, 198), $grow->runs(391, 204, 404, 204)],
    [$runs('E*2 s*6 E*6'), $runs('E*2 s l B*3 s g*3 s E*2'), $runs('E*3 s l s*7 E*2')]);

// ---- colours that are read through the palette ---------------------------------
// installation/copying/macos70.png and the Open dialog.
echo "palette and metrics\n";
$p = $themes->palette();
$check('a dialog is white', $p->face, [0xFF, 0xFF, 0xFF]);
$check('a selected row is black with white text', [$p->selection, $p->selectionText], [[0, 0, 0], [0xFF, 0xFF, 0xFF]]);
$check('the progress bar is #404040 on lavender', [$p->progressBar, $p->track], [[0x40, 0x40, 0x40], [0xCC, 0xCC, 0xFF]]);
$check('disabled text is #808080', $p->textDisabled, [0x80, 0x80, 0x80]);
$check('one arrow at each end of a scrollbar', $m->scrollBarArrowsTogether, false);
$check('a dialog\'s frame is five pixels', $m->dialogBorder(), 5);
$check('the other eras place their caption buttons by the padding, as before',
    (new \Cyrnetix\X11\Theme\Win9x\Win9xTheme())->metrics()->captionButtonInset(), 2);

printf("\n%s\n", $fail === 0 ? 'system7: all checks passed' : sprintf('system7: %d FAILED', $fail));
exit($fail === 0 ? 0 : 1);

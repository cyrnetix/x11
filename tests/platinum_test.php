<?php
declare(strict_types=1);

/**
 * Mac OS 9: the sampled pixels, pinned.
 *
 * Every expected string here is a line of a real Mac OS 9.0 screenshot from
 * GUIdebook (guidebookgallery.org/screenshots/macos90), copied. The test
 * replays what the chrome put on the wire into a pixel grid and scans the same
 * line in the same notation: `CCCCCC*2` means two pixels of that colour, and
 * `------` is a pixel the chrome left alone.
 *
 * Each block names the screenshot and the rectangle the control has in it, so
 * a failing line can be looked up in the original.
 *
 * Text is not compared: Charcoal is not on an X server, so labels can never
 * match and the scans keep clear of them.
 */
require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/lib/WireRaster.php';

use Cyrnetix\X11\Drawing\Rect;
use Cyrnetix\X11\Drawing\Renderer;
use Cyrnetix\X11\Theme\ControlState;
use Cyrnetix\X11\Theme\Direction;
use Cyrnetix\X11\Theme\Platinum\PlatinumTheme;
use Cyrnetix\X11\Theme\ThemeManager;
use Cyrnetix\X11\UI\Painter\FormWindowPainter;
use Cyrnetix\X11\UI\Painter\WindowFramePainter;
use Cyrnetix\X11\UI\Widget\FormWindow;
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
        'l' => 'CCCCFF', 'p' => '9999FF', 'm' => '6666CC', 'n' => '333399', 'k' => '000055',
    ];
    $out = [];
    foreach (explode(' ', $short) as $run) {
        [$tone, $count] = array_pad(explode('*', $run), 2, '1');
        $out[] = $tones[$tone] . '*' . $count;
    }

    return implode(' ', $out);
};

$themes = new ThemeManager(new PlatinumTheme());
$chrome = $themes->chrome();
$m      = $themes->metrics();
$tree   = new WidgetTree($themes);

// ---- a window: the Finder's "Mac OS 9", 355 x 310 ---------------------------
// system/managers/filemanager/macos90-1-1.png, without its one-pixel shadow.
echo "a window's frame and caption\n";
$frame = new WindowFrame(355, 310, '', drawsChrome: true);
$tree->addRoot($frame);
$window = $rasterOf(static fn(Renderer $r) => (new WindowFramePainter($themes))->paint($frame, $r));

$check('down through the stripes: edge, six ridges, rule, frame',
    $window->runs(30, 0, 30, 21),
    $runs('# W C*2 W 7 W 7 W 7 W 7 W 7 W 7 C*4 9 #'));
$check('the close box, then the stripes start four pixels on',
    $window->runs(0, 10, 22, 10),
    $runs('# W C*2 8 2 C A B*2 C*2 D*2 8 2 W C*4 W*2'));
$check('a dark stripe starts one pixel later than a white one',
    $window->runs(0, 11, 22, 11),
    $runs('# W C*2 8 2 C B*2 C*2 D*2 E 8 2 W C*5 7'));
$check('the box\'s top hairline stops short of its right one',
    $window->runs(0, 4, 20, 4), $runs('# W C*2 8*12 C*5'));
$check('and its white hairline runs under it, on the thirteenth row',
    $window->runs(0, 16, 20, 16), $runs('# W C*3 W*12 C*4'));
$check('zoom and collapse, with their marks, three pixels apart',
    $window->runs(312, 9, 354, 9),
    $runs('7*6 C*4 8 2 C A*2 B*2 2 C D 8 2 W C*3 8 2*11 W C*2 9 #'));
$check('the row below: the zoom box\'s pane, the collapse box\'s ramp',
    $window->runs(312, 10, 354, 10),
    $runs('W*5 C*5 8 2 C A B*2 C 2 D*2 8 2 W C*3 8 2 C A B*2 C*2 D*2 8 2 W C*2 9 #'));
$check('the top right corner of the edge is the caption grey',
    $window->runs(350, 1, 354, 1), $runs('W*3 C #'));
$check('the right edge: black, white, two of grey, #999999, black',
    $window->runs(349, 150, 354, 150), $runs('# W C*2 9 #'));
$check('the left edge is not its mirror',
    $window->runs(0, 150, 5, 150), $runs('# W C*2 9 #'));
$check('the bottom edge',
    $window->runs(100, 304, 100, 309), $runs('# W C*2 9 #'));
$check('the bottom left corner',
    [$window->runs(0, 305, 6, 305), $window->runs(0, 308, 6, 308)],
    [$runs('# W C*3 W*2'), $runs('# C 9*5')]);

$buttons = [];
foreach ($frame->captionButtons(new Renderer()) as [$button, $rect]) $buttons[$button->name] = [$rect->x, $rect->y, $rect->width];
$check('the three boxes, where the Finder has them',
    $buttons, ['Close' => [4, 4, 13], 'Maximize' => [322, 4, 13], 'Minimize' => [338, 4, 13]]);

// installation/copying/macos90-1-1.png: the installer, behind its own dialog.
$frame->setActive(false);
$inactive = $rasterOf(static fn(Renderer $r) => (new WindowFramePainter($themes))->paint($frame, $r));
$check('not in front: a #555555 line around the face colour, no stripes',
    $inactive->runs(100, 0, 100, 21), $runs('5 D*20 5'));
$check('  and no boxes', $inactive->runs(0, 10, 22, 10), $runs('5 D*22'));
$check('  the right edge', $inactive->runs(349, 150, 354, 150), $runs('5 D*4 5'));

// ---- push buttons: the Open dialog -----------------------------------------
// interface/dialogs/openfile/macos90.png
echo "push buttons\n";
$desktop = $rasterOf(static fn(Renderer $r) => $chrome->button($r, Rect::of(361, 66, 80, 20), ControlState::Normal));
$check('Desktop: the top row, corners cut two deep',
    $desktop->runs(361, 66, 440, 66), $runs('-*2 2 #*74 2 -*2'));
$check('  the second row', $desktop->runs(361, 67, 440, 67), $runs('- # B D*74 B # -'));
$check('  the third: white starts here', $desktop->runs(361, 68, 440, 68), $runs('2 B W*75 D B 2'));
$check('  the fourth', $desktop->runs(361, 69, 440, 69), $runs('# D W*2 D*73 A 7 #'));
$check('  a row of the face', $desktop->runs(361, 75, 440, 75), $runs('# D W D*74 A 7 #'));
$check('  the last row of the face', $desktop->runs(361, 82, 440, 82), $runs('# D W D*73 A*2 7 #'));
$check('  the shading turns the corner', $desktop->runs(361, 83, 440, 83), $runs('2 B D A*74 7*2 2'));
$check('  the row above the frame', $desktop->runs(361, 84, 440, 84), $runs('- # B 7*75 # -'));
$check('  the bottom row', $desktop->runs(361, 85, 440, 85), $runs('-*2 2 #*74 2 -*2'));
$check('  down a column', $desktop->runs(370, 66, 370, 85), $runs('# D W D*14 A 7 #'));

$open = $rasterOf(static fn(Renderer $r) => $chrome->button($r, Rect::of(358, 138, 86, 26), ControlState::Default));
$check('Open, the default: the ring\'s top row',
    $open->runs(358, 138, 443, 138), $runs('-*3 2 #*78 2 -*3'));
$check('  the row where the button\'s own frame starts',
    $open->runs(358, 141, 443, 141), $runs('2 D*2 A 7 2 #*74 2 7 A*2 8 2'));
$check('  two rows on', $open->runs(358, 143, 443, 143), $runs('# D A 2 B W*75 D B 2 A 7 #'));
$check('  a row of the face', $open->runs(358, 150, 443, 150), $runs('# D A # D W D*74 A 7 # A 7 #'));
$check('  the button\'s last row', $open->runs(358, 160, 443, 160), $runs('2 C A*2 7 2 #*74 2 7 A 8 7 2'));
$check('  the ring under it', $open->runs(358, 161, 443, 161), $runs('- # B A*79 8 7 # -'));
$check('  and its dark row', $open->runs(358, 162, 443, 162), $runs('-*2 # 8 7*79 # -*2'));
$check('  the ring\'s bottom row', $open->runs(358, 163, 443, 163), $runs('-*3 2 #*78 2 -*3'));

// installation/copying/macos90-1-1.png: "Customize", which cannot be used yet.
$dim = $rasterOf(static fn(Renderer $r) => $chrome->button($r, Rect::of(18, 288, 100, 20), ControlState::Disabled));
$check('disabled: a #888888 frame, no shading',
    [$dim->runs(18, 288, 24, 288), $dim->runs(18, 289, 24, 289), $dim->runs(18, 290, 24, 290), $dim->runs(18, 295, 24, 295)],
    [$runs('-*2 8*5'), $runs('- 8 D*5'), $runs('8 D*6'), $runs('8 D*6')]);

// ---- the pop-up menu at the top of the Open dialog --------------------------
echo "a pop-up menu\n";
$popup = $rasterOf(static fn(Renderer $r) => $chrome->dropField($r, Rect::of(167, 12, 133, 19), false, false));
$check('the top row', $popup->runs(167, 12, 299, 12), $runs('-*2 2 #*127 2 -*2'));
$check('white under it, as far as the arrow section', $popup->runs(167, 13, 299, 13), $runs('- # W*109 D*19 B # -'));
$check('the section: a rule, a gap, then its own bevel', $popup->runs(167, 14, 299, 14), $runs('2 W D*109 A D W*17 D A 2'));
$check('the up triangle\'s base, seven pixels', $popup->runs(167, 19, 299, 19), $runs('# W D*109 A D W D*4 #*7 D*5 A 7 #'));
$check('two rows between the triangles', $popup->runs(289, 15, 289, 26), $runs('D*2 #*3 D*2 #*3 D*2'));
$check('the row above the frame', $popup->runs(167, 28, 299, 28), $runs('2 W D*109 A D*2 A*16 7*2 2'));
$check('the last row inside', $popup->runs(167, 29, 299, 29), $runs('- # A*110 B 7*18 # -'));

// ---- check box and radio buttons --------------------------------------------
// openfile for the check box; settings/general/macos90.png for the rest.
echo "check box and radio buttons\n";
$box = $rasterOf(static fn(Renderer $r) => $chrome->checkBox($r, Rect::of(126, 171, 12, 12), true, ControlState::Normal));
$check('checked: the tick leaves the box at the top right',
    $box->runs(126, 172, 139, 172), $runs('# W*9 D #*2 -'));
$check('  and casts a shadow', $box->runs(126, 173, 139, 173), $runs('# W D*8 #*2 7 A'));
$check('  across its two strokes', $box->runs(126, 176, 139, 176), $runs('# W #*2 D*3 #*2 7*2 # -*2'));
$check('  where they meet', $box->runs(126, 178, 139, 178), $runs('# W D A #*3 7 A D 8 # -*2'));
$check('  the box\'s lower shading, open at the left corner', $box->runs(126, 181, 139, 181), $runs('# D 8*9 # -*2'));

$plain = $rasterOf(static fn(Renderer $r) => $chrome->checkBox($r, Rect::of(33, 215, 12, 12), false, ControlState::Disabled));
$check('disabled: a #888888 frame around the face', $plain->runs(33, 220, 44, 220), $runs('8 D*10 8'));

$off = $rasterOf(static fn(Renderer $r) => $chrome->radioButton($r, Rect::of(268, 224, 12, 12), false, ControlState::Normal));
$check('a radio button: its top rows',
    [$off->runs(268, 224, 279, 224), $off->runs(268, 225, 279, 225), $off->runs(268, 226, 279, 226)],
    [$runs('-*4 4 #*2 4 -*4'), $runs('-*2 # 5 D*3 B 4 # -*2'), $runs('- # B D E W*3 D 8 # -')]);
$check('  through its middle', $off->runs(268, 229, 279, 229), $runs('# D W*2 E*2 D*2 B*2 8 #'));
$check('  its lower rows', [$off->runs(268, 233, 279, 233), $off->runs(268, 234, 279, 234)],
    [$runs('- # 8 B*3 A*2 8*2 # -'), $runs('-*2 # 5 8*4 4 # -*2')]);
$on = $rasterOf(static fn(Renderer $r) => $chrome->radioButton($r, Rect::of(268, 241, 12, 12), true, ControlState::Normal));
$check('set: the pearl sinks and fills', $on->runs(268, 246, 279, 246), $runs('# 5 7 #*6 B*2 #'));
$check('  its lit lower rim', $on->runs(268, 250, 279, 250), $runs('- 2 9*3 B*2 D W*2 # -'));

// ---- a text field: the date in Date & Time ----------------------------------
// settings/timedate/macos90-1-1.png
echo "a text field\n";
$field = $rasterOf(static fn(Renderer $r) => $chrome->well($r, Rect::of(41, 53, 106, 25)));
$check('a hairline above, open at the right corner', $field->runs(41, 53, 146, 53), $runs('8*105 -'));
$check('the frame, with white outside it on the right', $field->runs(41, 54, 146, 54), $runs('8 #*104 W'));
$check('plain white inside', $field->runs(41, 60, 146, 60), $runs('8 # W*102 # W'));
$check('a hairline below, open at the left corner', $field->runs(41, 77, 146, 77), $runs('- W*105'));

// ---- tabs: the Appearance control panel -------------------------------------
// settings/appearance/macos90-1-1.png
echo "tabs\n";
$tabs = $rasterOf(static function (Renderer $r) use ($chrome): void {
    $chrome->tab($r, Rect::of(10, 32, 72, 21), false);
    $chrome->tab($r, Rect::of(82, 32, 101, 21), true);
});
$check('Themes: its top row', $tabs->runs(10, 32, 81, 32), $runs('-*10 2 #*51 -*10'));
$check('  the rounded shoulder', $tabs->runs(10, 33, 81, 33), $runs('-*8 2 # A C*49 B A #*2 -*8'));
$check('  the glint under it', $tabs->runs(10, 34, 81, 34), $runs('-*7 2 A C D*53 8 # -*7'));
$check('  where the slope becomes straight',
    [$tabs->runs(10, 35, 81, 35), $tabs->runs(10, 36, 81, 36), $tabs->runs(10, 37, 81, 37)],
    [$runs('-*6 2 A C D C*54 B 4 3 -*5'), $runs('-*6 # C D C*56 A # -*5'), $runs('-*5 2 A D C*57 B 4 3 -*4')]);
$check('  a step of the slope', $tabs->runs(10, 40, 81, 40), $runs('-*4 2 A D C*59 B 4 3 -*3'));
$check('  the two rows after a step',
    [$tabs->runs(10, 41, 81, 41), $tabs->runs(10, 42, 81, 42)],
    [$runs('-*4 # C D C*60 8 # -*3'), $runs('-*4 # C D C*60 A # -*3')]);
$check('  its foot', $tabs->runs(10, 52, 81, 52), $runs('# A D C*66 B 4 #'));
$check('Appearance, in front: white glint, lighter fill',
    $tabs->runs(82, 35, 182, 35), $runs('-*6 2 B W*2 E*82 B 4 2 -*6'));
$check('  its top rows',
    [$tabs->runs(82, 32, 182, 32), $tabs->runs(82, 33, 182, 33), $tabs->runs(82, 34, 182, 34)],
    [$runs('-*10 2 #*80 -*10'), $runs('-*8 2 # B C*79 B #*2 -*8'), $runs('-*7 2 B C W*81 D 8 # -*7')]);
$check('  near its foot', $tabs->runs(82, 50, 182, 50), $runs('- # C W E*93 D 8 # -'));
$check('  its foot', $tabs->runs(82, 52, 182, 52), $runs('2 B W E*95 B 4 #'));
$check('  it opens through the panel\'s three edge rows',
    [$tabs->runs(82, 53, 182, 53), $tabs->runs(82, 54, 182, 54), $tabs->runs(82, 55, 182, 55)],
    [$runs('- C W E*95 D B -'), $runs('- C E*97 -*2'), $runs('- E*99 -')]);

$panel = $rasterOf(static fn(Renderer $r) => $chrome->tabPanel($r, Rect::of(5, 53, 466, 280)));
$check('the panel: black, grey, white, then its fill', $panel->runs(100, 53, 100, 57), $runs('# C W E*2'));
$check('  its right side', $panel->runs(464, 100, 470, 100), $runs('E*4 B 9 #'));
$check('  its bottom', $panel->runs(100, 327, 100, 332), $runs('E*3 B 9 #'));
$check('  the top right corner', [$panel->runs(466, 54, 470, 54), $panel->runs(466, 55, 470, 55), $panel->runs(466, 56, 470, 56)],
    [$runs('C*3 D #'), $runs('W*2 E 9 #'), $runs('E*2 B 9 #')]);

// ---- a scrollbar: the Control Panels window ---------------------------------
// settings/menu/macos90-1-1.png, the bar at x = 395.
echo "a scrollbar\n";
$bar = $rasterOf(static function (Renderer $r) use ($chrome): void {
    $chrome->scrollTrack($r, Rect::of(395, 78, 16, 117), false, true);
    $chrome->scrollThumb($r, Rect::of(395, 42, 16, 37), false);
    $chrome->scrollArrow($r, Rect::of(395, 195, 16, 16), Direction::Up, ControlState::Normal);
});
$check('the scroll box: its first row', $bar->runs(395, 43, 410, 43), $runs('# E l*12 p #'));
$check('  its body', $bar->runs(395, 44, 410, 44), $runs('# l p*12 m #'));
$check('  a pale grip line', $bar->runs(395, 56, 410, 56), $runs('# l p*2 E l*6 p*3 m #'));
$check('  the dark one under it, a pixel longer', $bar->runs(395, 57, 410, 57), $runs('# l p*3 n*7 p*2 m #'));
$check('  four pairs, in the middle', $bar->runs(400, 42, 400, 78), $runs('# l p*12 l n l n l n l n p*13 m #'));
$check('  its last row', $bar->runs(395, 77, 410, 77), $runs('# p m*13 #'));
$check('the trough under it: two dark rows', [$bar->runs(395, 79, 410, 79), $bar->runs(395, 80, 410, 80)],
    [$runs('# 7*13 C #'), $runs('# 7 8*11 B C #')]);
$check('  and its body', $bar->runs(395, 90, 410, 90), $runs('# 7 8 A*10 B C #'));
$check('the up arrow\'s cell', [$bar->runs(395, 195, 410, 195), $bar->runs(395, 196, 410, 196), $bar->runs(395, 197, 410, 197)],
    [$runs('#*16'), $runs('# W*13 D #'), $runs('# W D*12 B #')]);
$check('  the triangle: two pixels, then eight',
    [$bar->runs(395, 201, 410, 201), $bar->runs(395, 204, 410, 204)],
    [$runs('# W D*5 #*2 D*5 B #'), $runs('# W D*2 #*8 D*2 B #')]);

$down = $rasterOf(static fn(Renderer $r) => $chrome->scrollArrow($r, Rect::of(395, 210, 16, 16), Direction::Down, ControlState::Normal));
$check('the down arrow: eight pixels, then two',
    [$down->runs(395, 216, 410, 216), $down->runs(395, 219, 410, 219)],
    [$runs('# W D*2 #*8 D*2 B #'), $runs('# W D*5 #*2 D*5 B #')]);
$check('  its cell closes the bar', [$down->runs(395, 224, 410, 224), $down->runs(395, 225, 410, 225)],
    [$runs('# D B*13 #'), $runs('#*16')]);

// system/managers/filemanager/macos90-1-1.png: nothing to scroll.
$idle = $rasterOf(static function (Renderer $r) use ($chrome): void {
    $chrome->scrollTrack($r, Rect::of(334, 100, 16, 159), false, false);
    $chrome->scrollArrow($r, Rect::of(334, 259, 16, 16), Direction::Up, ControlState::Disabled);
});
$check('idle: a flat pale trough', $idle->runs(334, 255, 349, 255), $runs('# E*14 #'));
$check('  a #555555 line before the arrows', $idle->runs(334, 259, 349, 259), $runs('# 5*14 #'));
$check('  and grey triangles', $idle->runs(334, 268, 349, 268), $runs('# E*3 8*8 E*3 #'));

// ---- the installer's progress bar --------------------------------------------
// installation/copying/macos90-1-1.png, the filled part at (75, 165), 21 x 10.
echo "a progress bar\n";
$fill = $rasterOf(static fn(Renderer $r) => $chrome->progressFill($r, Rect::of(75, 165, 21, 10), true));
$check('the ramp, down the middle', $fill->runs(85, 165, 85, 174), $runs('n m p l E l p m n k'));
$check('its first row', $fill->runs(75, 165, 95, 165), $runs('m*2 n*19'));
$check('its second: both ends shaded', $fill->runs(75, 166, 95, 166), $runs('m p m*18 k'));
$check('the bright line', $fill->runs(75, 169, 95, 169), $runs('m E*17 l n k'));
$check('the row above the bright line', $fill->runs(75, 168, 95, 168), $runs('m E l*17 n k'));
$check('its last row', $fill->runs(75, 174, 95, 174), $runs('m n k*19'));

// ---- a form: the same title bar inside a thinner frame ------------------------
// No screenshot shows a dialog with a title. The rows are the window's own: the
// edge, two plain rows, six ridges, four plain rows. The stripes used to start
// on the first row under the edge, which is what this check is here to stop.
echo "a form's caption\n";
$form = new FormWindow(320, 170, '');
$tree->addRoot($form);
$form->setVisible(true);
$formRaster = $rasterOf(static fn(Renderer $r) => (new FormWindowPainter($themes))->paint($form, $r));
$check('down a form\'s title bar: the same rows as a window\'s',
    $formRaster->runs(30, 0, 30, 19),
    $window->runs(30, 0, 30, 19));
$check('a dialog\'s title bar is 18 rows', $m->dialogTitleHeight, 18);

// ---- the numbers these scans depend on ---------------------------------------
echo "metrics\n";
$check('a scrollbar is 16 pixels, line to line', $m->scrollBarThickness, 16);
$check('a tab is 21 rows', $m->tabHeight, 21);
$check('disabled text is #777777', $themes->palette()->textDisabled, [0x77, 0x77, 0x77]);

printf("\n%s\n", $fail === 0 ? 'platinum: all checks passed' : sprintf('platinum: %d FAILED', $fail));
exit($fail === 0 ? 0 : 1);

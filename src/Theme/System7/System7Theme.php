<?php
declare(strict_types=1);

namespace Cyrnetix\X11\Theme\System7;

use Cyrnetix\X11\Theme\BaseTheme;
use Cyrnetix\X11\Theme\CaptionButton;
use Cyrnetix\X11\Theme\Chrome;
use Cyrnetix\X11\Theme\Metrics;
use Cyrnetix\X11\Theme\Palette;

/**
 * Classic Mac OS — System 7, as it looked on a colour Macintosh in 1991.
 *
 * Transcribed from the System 7.0 screenshots on GUIdebook
 * (guidebookgallery.org/screenshots/macos70): the Finder window, the Open
 * dialog, the General Controls panel, the installer and TeachText.
 *
 * It is the opposite of Platinum in almost every way. Windows and dialogs are
 * **white**, not grey. A control is a black outline around white, with no
 * shading at all. The only colour is in the window furniture: a pale grey
 * title bar with six dark stripes, edged in lavender (#CCCCFF above and to the
 * left, #A3A3D7 below and to the right), and boxes framed in dark blue
 * (#333366). The scrollbar gets the same lavender edge on its scroll box.
 *
 * A selection is plain black with white text, in lists and in menus alike.
 *
 * Three things were not in any screenshot, so they follow the era's rules but
 * are not measured: the check box (a black square with a cross), a window that
 * is not in front (a white title bar with grey text), and held controls.
 * System 7 had no tabs and no slider; those two are drawn in its style.
 */
final class System7Theme extends BaseTheme
{
    /** The id. */
    public function id(): string   { return 'system7'; }
    /** The name. */
    public function name(): string { return 'Mac OS Classic (System 7)'; }

    /** System 7's own icons are not shipped; the Mac OS 9 set is the nearest. */
    public function iconSet(): ?string { return 'macos90'; }

    /** Builds the palette. */
    protected function buildPalette(string $variant): Palette
    {
        $white = Palette::hex(0xFFFFFF);
        $black = Palette::hex(0x000000);
        $gray  = Palette::hex(0x808080);   // disabled labels, separator lines
        $pale  = Palette::hex(0xCCCCFF);   // lavender: caption edge, progress trough

        return new Palette(
            // There is no grey face: a dialog is white and so is a button.
            face:                $white,
            faceHighlight:       $white,
            faceLight:           $white,
            faceShadow:          $gray,
            faceDarkShadow:      $black,
            text:                $black,
            textDisabled:        $gray,
            textEmboss:          $white,
            textDim:             $gray,
            content:             $white,
            contentText:         $black,
            // A selected row reverses, as the Open dialog's list does.
            selection:           $black,
            selectionText:       $white,
            panel:               $white,
            bar:                 $white,
            menuBar:             $white,
            menu:                $white,
            menuText:            $black,
            menuHighlight:       $black,
            menuHighlightText:   $white,
            track:               $pale,
            progressTrough:      $pale,
            // The installer's bar: dark grey on lavender.
            progressBar:         Palette::hex(0x404040),
            captionActive:       Palette::hex(0xEEEEEE),
            captionActiveEnd:    Palette::hex(0xEEEEEE),
            captionActiveText:   $black,
            captionInactive:     $white,
            captionInactiveEnd:  $white,
            captionInactiveText: $gray,
            frame:               $black,
            focus:               $black,
            // The dark blue the caption boxes and the scroll arrows are drawn in.
            accent:              Palette::hex(0x333366),
            tooltip:             Palette::hex(0xFFFFCC),
            tooltipText:         $black,
            todayMarker:         $black,
            iconInfo:            Palette::hex(0x333366),
            iconWarning:         Palette::hex(0xE0A020),
            iconError:           Palette::hex(0xC03030),
            iconQuestion:        Palette::hex(0x333366),
            captionHighlight:    $pale,
            captionShadow:       Palette::hex(0xA3A3D7),
        );
    }

    /** Builds the metrics. */
    protected function buildMetrics(): Metrics
    {
        return new Metrics(
            // Everything is a one-pixel black line.
            edge:                 1,
            thinEdge:             1,
            pressOffset:          0,
            checkBoxSize:         12,
            checkBoxGap:          5,
            radioSize:            12,
            radioGap:             5,
            // Black line to black line, with 14 pixels between them, and one
            // arrow at each end.
            scrollBarThickness:   16,
            scrollBarMinThumb:    16,
            scrollBarArrowsTogether: false,
            textBoxBorder:        2,
            listBoxBorder:        1,
            listViewBorder:       1,
            listViewHeaderHeight: 17,
            listViewRowHeight:    16,
            treeBorder:           1,
            treeRowHeight:        16,
            treeToggleSize:       10,
            tabHeight:            20,
            tabBorder:            1,
            tabSlant:             0,
            tabActiveLift:        0,
            menuBarHeight:        20,
            menuItemHeight:       16,
            menuPopupBorder:      1,
            statusBarHeight:      18,
            toolbarButtonSize:    22,
            progressBorder:       1,
            progressChunked:      false,
            // A pop-up is 18 rows and a one-pixel shadow.
            fieldHeight:          19,
            fieldButtonWidth:     18,
            fieldPadding:         3,
            calendarHeaderHeight: 22,
            upDownWidth:          15,
            upDownHeight:         20,
            trackThickness:       5,
            trackbarThumbLong:    14,
            trackbarThumbShort:   10,
            trackbarThumbPoint:   0,
            tickLength:           4,
            dialogTitleHeight:    19,
            dialogButtonWidth:    62,
            dialogButtonHeight:   20,
            // The title bar is 17 rows and the black line under it. The boxes
            // are 11 pixels square, three rows down and eight pixels in, with
            // stripes on both sides of them.
            captionHeight:          18,
            captionButtonSize:      11,
            captionButtonGap:       2,
            captionPadding:         3,
            captionButtonInset:     8,
            captionInnerBottom:     4,
            captionTitleGap:        1,
            captionTitleCentred:    true,
            // A close box at the left and a zoom box at the right. There was
            // nothing to minimise a window with until System 7.5's WindowShade.
            captionLeading:         [CaptionButton::Close],
            captionTrailing:        [CaptionButton::Maximize],
            dialogCaptionLeading:   [],
            dialogCaptionTrailing:  [],
            // One black line around the window, and it only resizes from its
            // size box.
            windowBorder:           1,
            windowClientEdge:       0,
            windowResizeCorner:     16,
            windowResizeFromEdges:  false,
            // A dialog's frame is five pixels: black, lavender, grey, a darker
            // lavender, black.
            dialogBorder:           5,
        );
    }

    /** Builds the chrome. */
    protected function buildChrome(Palette $palette, Metrics $metrics): Chrome
    {
        return new System7Chrome($palette, $metrics);
    }

    /**
     * Chicago, the System 7 font, is not on an X server. It is a heavy face,
     * so a bold Lucida or Helvetica stands in for it everywhere.
     */
    public function fontCandidates(): array
    {
        return [
            '-*-lucida-bold-r-normal-sans-12-*-*-*-*-*-iso8859-1',
            '-*-helvetica-bold-r-normal-*-12-*-*-*-*-*-iso8859-1',
            'fixed',
        ];
    }

    /** Chicago had one weight, so a title is the same face as everything else. */
    public function boldFontCandidates(): array
    {
        return [
            '-*-lucida-bold-r-normal-sans-12-*-*-*-*-*-iso8859-1',
            '-*-helvetica-bold-r-normal-*-12-*-*-*-*-*-iso8859-1',
        ];
    }
}

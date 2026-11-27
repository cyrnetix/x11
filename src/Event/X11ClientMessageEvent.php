<?php
declare(strict_types=1);

namespace Cyrnetix\X11\Event;

/**
 * A message another client sent to one of our windows.
 *
 * The one this toolkit acts on comes from the window manager: a WM_PROTOCOLS
 * message whose first data word is WM_DELETE_WINDOW, which asks a managed
 * window to close. Only the 32-bit format is parsed; the 8- and 16-bit formats
 * arrive with `data` as five zeros.
 */
final class X11ClientMessageEvent extends AbstractX11Event
{
    /**
     * @param int                             $messageType The atom that says what kind of message it is.
     * @param array{int, int, int, int, int}  $data        The five 32-bit data words.
     */
    public function __construct(
        public readonly int   $windowId,
        public readonly int   $messageType,
        public readonly array $data,
    ) {}
}

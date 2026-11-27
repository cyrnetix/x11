<?php
declare(strict_types=1);

/**
 * Typing into a form after coming back from another program.
 *
 * A form is an override-redirect window, so the window manager never gives it
 * the input focus and its keys arrive on the main window. When the user leaves
 * for another program the focus leaves too, and a click on the form does not
 * bring it back: the form is on screen and every key is dropped. The client
 * therefore gives the main window the focus itself when one of its other
 * windows is clicked.
 *
 * That request is undone by a window manager that owns the focus (Weston, so
 * WSLg). The answer that works there is the second half of this file: a
 * *managed* child window, which the window manager can focus itself.
 *
 * The events are fed in as raw 32-byte records, the way the server sends them,
 * because the fix reads them before they are parsed.
 */
require dirname(__DIR__) . '/vendor/autoload.php';

use Cyrnetix\X11\Client\X11Client;
use Cyrnetix\X11\Dispatcher\AsyncEventDispatcher;
use Cyrnetix\X11\Dispatcher\ListenerRegistry;
use Cyrnetix\X11\Drawing\Renderer;
use Cyrnetix\X11\Event\X11ClientMessageEvent;
use Cyrnetix\X11\Protocol\EventParser;
use Cyrnetix\X11\UI\Widget\FormWindow;
use Cyrnetix\X11\Theme\ThemeManager;
use Cyrnetix\X11\Theme\Win9x\Win9xTheme;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use React\EventLoop\Factory;
use React\Socket\ConnectionInterface;
use React\Stream\WritableStreamInterface;

$fail = 0;
$check = function (string $what, $got, $want) use (&$fail): void {
    $ok = $got === $want;
    if (!$ok) $fail++;
    printf("  %-58s %-18s %s\n", $what, json_encode($got), $ok ? 'ok' : 'FAIL (want ' . json_encode($want) . ')');
};

/** Keeps whatever the client writes. Only write() does anything. */
final class FocusWire implements ConnectionInterface
{
    public string $written = '';
    public function write($data): bool { $this->written .= $data; return true; }
    public function isWritable(): bool { return true; }
    public function isReadable(): bool { return true; }
    public function pause(): void {}
    public function resume(): void {}
    public function pipe(WritableStreamInterface $dest, array $options = []): WritableStreamInterface { return $dest; }
    public function end($data = null): void {}
    public function close(): void {}
    public function getRemoteAddress(): ?string { return null; }
    public function getLocalAddress(): ?string { return null; }
    public function on($event, callable $listener): void {}
    public function once($event, callable $listener): void {}
    public function removeListener($event, callable $listener): void {}
    public function removeAllListeners($event = null): void {}
    public function listeners($event = null): array { return []; }
    public function emit($event, array $arguments = []): void {}

    /** The requests written since the last call, as [opcode, bytes], and forget them. */
    public function take(): array
    {
        $out = [];
        for ($o = 0; $o + 4 <= strlen($this->written);) {
            $len   = max(4, unpack('v', substr($this->written, $o + 2, 2))[1] * 4);
            $out[] = [ord($this->written[$o]), substr($this->written, $o, $len)];
            $o    += $len;
        }
        $this->written = '';
        return $out;
    }

    /** The SetInputFocus requests written since the last call, as [window, time, revert-to]. */
    public function focusRequests(): array
    {
        $out = [];
        foreach ($this->take() as [$opcode, $bytes]) {
            if ($opcode !== 42) continue;
            $out[] = [unpack('V', substr($bytes, 4, 4))[1], unpack('V', substr($bytes, 8, 4))[1], ord($bytes[1])];
        }
        return $out;
    }
}

const MAIN  = 0x100;
const FORM  = 0x105;
const OTHER = 0x900;   // somebody else's window

$logger = new Logger('focus');
$logger->pushHandler(new StreamHandler('php://stderr', Level::Error));
$themes = new ThemeManager(new Win9xTheme());
$wire   = new FocusWire();
$client = new X11Client(Factory::create(), new AsyncEventDispatcher(new ListenerRegistry(), $logger), $logger, new Renderer(), $themes);

$form = $client->createChildWindow(200, 100, modal: true);
$form->attach(FORM);

(new ReflectionProperty(X11Client::class, 'windowId'))->setValue($client, MAIN);
(new ReflectionProperty(X11Client::class, 'conn'))->setValue($client, $wire);
(new ReflectionProperty(X11Client::class, 'stage'))->setValue($client, 'running');

$feed = static function (string $raw) use ($client): void {
    (new ReflectionMethod(X11Client::class, 'onData'))->invoke($client, $raw);
};
$press = static fn(int $window, int $button, int $time): string
    => pack('CCvVVVVssssvCx', 4, $button, 0, $time, 1, $window, 0, 0, 0, 10, 10, 0, 1);
$mapNotify   = static fn(int $window): string => str_pad(pack('CxvVV', 19, 0, $window, $window), 32, "\0");
$unmapNotify = static fn(int $window): string => str_pad(pack('CxvVV', 18, 0, $window, $window), 32, "\0");

echo "before the main window is on screen\n";
$feed($press(FORM, 1, 1000));
$check('a click on the form sets no focus (it would be a BadMatch)', $wire->focusRequests(), []);

echo "with the main window on screen\n";
$feed($mapNotify(MAIN));
$feed($press(FORM, 1, 2000));
$check('a click on the form gives the main window the focus', $wire->focusRequests(), [[MAIN, 2000, 1]]);

$feed($press(MAIN, 1, 3000));
$check('a click on the main window is left to the window manager', $wire->focusRequests(), []);

$feed($press(FORM, 4, 4000));
$check('the wheel over the form is not a click', $wire->focusRequests(), []);

$feed($press(OTHER, 1, 5000));
$check('a window that is not ours is ignored', $wire->focusRequests(), []);

echo "after the main window is minimised\n";
$feed($unmapNotify(MAIN));
$feed($press(FORM, 1, 6000));
$check('a click on the form sets no focus', $wire->focusRequests(), []);

$feed($mapNotify(MAIN));
$feed($press(FORM, 3, 7000));
$check('and does again once it is back', $wire->focusRequests(), [[MAIN, 7000, 1]]);

// ---- a managed window ----------------------------------------------------
// The window manager can focus it, so its keys arrive on the window itself.
const DIALOG        = 0x106;
const WM_PROTOCOLS  = 400;
const WM_DELETE     = 401;
const MOTIF_HINTS   = 402;

echo "a managed window\n";
$closeAsked = 0;
$dialogRoot = new FormWindow(200, 100, 'Log in');
$dialogRoot->setOnCaptionClose(static function () use (&$closeAsked): void { $closeAsked++; });

(new ReflectionProperty(X11Client::class, 'atoms'))->setValue($client, [
    'WM_PROTOCOLS' => WM_PROTOCOLS, 'WM_DELETE_WINDOW' => WM_DELETE, '_MOTIF_WM_HINTS' => MOTIF_HINTS,
]);
$dialog = $client->createChildWindow(200, 100, modal: true, root: $dialogRoot, managed: true);
$dialog->attach(DIALOG);
$wire->take();

$opcodes = static fn(array $requests): array => array_map(static fn(array $r): int => $r[0], $requests);
$expose  = static fn(int $window): string => str_pad(pack('CxvV', 12, 0, $window), 32, "\0");

$dialog->show(300, 200);
$sent = $wire->take();
$check('show makes the window again: destroy, then create', array_slice($opcodes($sent), 0, 2), [4, 1]);
$check('with the same id',
    [unpack('V', substr($sent[0][1], 4, 4))[1], unpack('V', substr($sent[1][1], 4, 4))[1]], [DIALOG, DIALOG]);
$check('at the place it is shown, not moved there after',
    array_values(unpack('s2', substr($sent[1][1], 12, 4))), [300, 200]);
// CreateWindow values, in mask order: background-pixel, override-redirect, event-mask.
$values = array_values(unpack('V3', substr($sent[1][1], 32, 12)));
$check('not override-redirect',                   $values[1], 0);
$check('and it asks for its own key events',      $values[2] & 0x0003, 0x0003);
// A window manager reads the hints when the window is mapped, not after.
$check('it is mapped after its properties are set',
    array_search(8, $opcodes($sent), true) > max(array_keys($opcodes($sent), 18, true)), true);

$properties = [];
foreach ($sent as [$opcode, $bytes]) {
    if ($opcode === 18) $properties[unpack('V', substr($bytes, 8, 4))[1]] = substr($bytes, 24);
}
$check('it names the main window as its owner',   unpack('V', $properties[68] ?? "\0\0\0\0")[1], MAIN);
$check('it asks for no decorations',              array_values(unpack('V2', $properties[MOTIF_HINTS] ?? str_repeat("\0", 8))), [2, 0]);
$check('it can be asked to close',                unpack('V', $properties[WM_PROTOCOLS] ?? "\0\0\0\0")[1], WM_DELETE);
$check('its title is the form\'s',                substr($properties[39] ?? '', 0, 6), 'Log in');
$check('the pointer is not grabbed yet (26)',     in_array(26, $opcodes($sent), true), false);

$feed($expose(DIALOG));
$check('the grab waits for the window to be on screen', in_array(26, $opcodes($wire->take()), true), true);
$feed($expose(DIALOG));
$check('and is taken once, not at every Expose',  in_array(26, $opcodes($wire->take()), true), false);

$feed($press(DIALOG, 1, 8000));
$check('a click on it sets no focus: the window manager does', $wire->focusRequests(), []);

$parsed = (new EventParser())->parseOne(pack('CCvVVVVVVV', 33, 32, 0, DIALOG, WM_PROTOCOLS, WM_DELETE, 0, 0, 0, 0));
$check('a ClientMessage is parsed',               [$parsed instanceof X11ClientMessageEvent, $parsed?->windowId, $parsed?->data[0]], [true, DIALOG, WM_DELETE]);
$client->onClientMessage($parsed);
$check('a close request reaches the form\'s close hook', $closeAsked, 1);
$client->onClientMessage(new X11ClientMessageEvent(DIALOG, WM_PROTOCOLS, [999, 0, 0, 0, 0]));
$check('another protocol message does not',       $closeAsked, 1);

$dialog->hide();
$feed($expose(DIALOG));
$check('a hidden window takes no grab',           in_array(26, $opcodes($wire->take()), true), false);

echo "a window that is not managed\n";
$form->show(10, 10);
$sent = $opcodes($wire->take());
$check('is moved and mapped, not made again',     [in_array(4, $sent, true), in_array(1, $sent, true), in_array(8, $sent, true)], [false, false, true]);
$check('and grabs the pointer at once',           in_array(26, $sent, true), true);

exit($fail === 0 ? 0 : 1);

<?php
declare(strict_types=1);

/**
 * Antrean pesan notifikasi flash berbasis session.
 */
final class Flash
{
    private const SESSION_KEY = '_flash_messages';

    public static function add(string $type, string $message): void
    {
        if (!isset($_SESSION[self::SESSION_KEY]) || !is_array($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = [];
        }
        $_SESSION[self::SESSION_KEY][] = [
            'type' => in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info',
            'message' => $message,
        ];
    }

    /**
     * Mengambil dan menghapus seluruh flash messages.
     *
     * @return array<int, array{type: string, message: string}>
     */
    public static function consumeAll(): array
    {
        $messages = $_SESSION[self::SESSION_KEY] ?? [];
        unset($_SESSION[self::SESSION_KEY]);
        return is_array($messages) ? $messages : [];
    }
}

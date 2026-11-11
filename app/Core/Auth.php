<?php

declare(strict_types=1);

namespace App\Core;

class Auth
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOGIN_WINDOW_SECONDS = 900;

    public static function check(): bool
    {
        return isset($_SESSION['authenticated'])
            && $_SESSION['authenticated'] === true;
    }

    public static function attempt(string $username, string $password): bool
    {
        $config = require __DIR__ . '/../../config/config.php';

        // Authentifizierung nur mit vollständig konfigurierten Zugangsdaten erlauben.
        if (
            empty($config['auth']['username'])
            || empty($config['auth']['password_hash'])
            || !password_get_info($config['auth']['password_hash'])['algo']
        ) {
            throw new \RuntimeException(
                'Die Zugangsdaten für die Authentifizierung sind nicht korrekt konfiguriert.'
            );
        }

        // Alte Login-Versuchsdateien (älter als 24 Stunden) automatisch bereinigen.
        self::cleanupOldAttemptFiles();

        if (self::isRateLimited()) {
            return false;
        }

        $isValid = (
            $username === $config['auth']['username']
            && password_verify($password, $config['auth']['password_hash'])
        );

        if (!$isValid) {
            self::recordFailedAttempt();
            return false;
        }

        self::clearFailedAttempts();

        session_regenerate_id(true);
        unset($_SESSION['_csrf_token']);

        $_SESSION['authenticated'] = true;

        return true;
    }

    private static function getAttemptFile(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $hash = hash('sha256', $ip);

        return __DIR__ . '/../../storage/login-attempts/' . $hash . '.txt';
    }

    private static function cleanupOldAttemptFiles(): void
    {
        $directory = __DIR__ . '/../../storage/login-attempts';

        foreach (glob($directory . '/*.txt') ?: [] as $file) {
            if (filemtime($file) < time() - 86400) {
                unlink($file);
            }
        }
    }

    private static function updateAttempts(string $action): int
    {
        $file = self::getAttemptFile();

        $handle = fopen($file, 'c+');

        if ($handle === false) {
            throw new \RuntimeException(
                'Login-Versuche konnten nicht gespeichert werden.'
            );
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new \RuntimeException(
                    'Login-Versuche konnten nicht gesperrt werden.'
                );
            }

            rewind($handle);
            $content = stream_get_contents($handle);

            $now = time();
            $cutoff = $now - self::LOGIN_WINDOW_SECONDS;

            $attempts = [];

            foreach (explode("\n", trim($content ?: '')) as $timestamp) {
                if (
                    $timestamp !== ''
                    && ctype_digit($timestamp)
                    && (int) $timestamp >= $cutoff
                ) {
                    $attempts[] = (int) $timestamp;
                }
            }

            if ($action === 'fail') {
                $attempts[] = $now;
            } elseif ($action === 'clear') {
                $attempts = [];
            }

            ftruncate($handle, 0);
            rewind($handle);

            if ($attempts !== []) {
                fwrite($handle, implode("\n", $attempts) . "\n");
            }

            fflush($handle);

            return count($attempts);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private static function isRateLimited(): bool
    {
        return self::updateAttempts('count') >= self::MAX_LOGIN_ATTEMPTS;
    }

    private static function recordFailedAttempt(): void
    {
        self::updateAttempts('fail');
    }

    private static function clearFailedAttempts(): void
    {
        self::updateAttempts('clear');
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }
}

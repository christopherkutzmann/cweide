<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Services\BackupService;

class AuthController
{
    public function login(): void
    {
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (Auth::attempt($username, $password)) {
                $this->runBackup();

                header('Location: /field');
                exit;
            }

            $error = 'Benutzername oder Passwort ist falsch.';
        }

        require __DIR__ . '/../Views/Auth/login.php';
    }

    public function logout(): void
    {
        $this->runBackup();

        Auth::logout();

        header('Location: /login');
        exit;
    }

    /**
     * Führt eine Datenbanksicherung aus.
     * Ein Backup-Fehler darf Login oder Logout nicht verhindern.
     */
    private function runBackup(): void
    {
        try {
            $backup = new BackupService();
            $backup->backupIfChanged();
        } catch (\Throwable $exception) {
            error_log(
                'cweide-Backup fehlgeschlagen: ' . $exception->getMessage()
            );
        }
    }
}
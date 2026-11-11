<?php

declare(strict_types=1);

$error = $error ?? null;

use App\Core\Csrf;

$csrfToken = Csrf::token();
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anmelden – CWeide</title>
</head>
<body>

    <h1>CWeide</h1>
    <h2>Anmelden</h2>

    <?php if ($error !== null): ?>
        <p style="color: red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="post" action="/login">
        <div>
            <label for="username">Benutzername</label><br>
            <input
                type="hidden"
                name="_csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >
            <input
                type="text"
                id="username"
                name="username"
                required
                autofocus
                autocomplete="username"
            >
        </div>

        <br>

        <div>
            <label for="password">Passwort</label><br>
            <input
                type="password"
                id="password"
                name="password"
                required
                autocomplete="current-password"
            >
        </div>

        <br>

        <button type="submit">Anmelden</button>
    </form>

</body>
</html>
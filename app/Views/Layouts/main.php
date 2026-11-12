<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'CWeide';
$content = $content ?? '';
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> – CWeide</title>
</head>
<body>

    <header>
        <h1>CWeide</h1>

        <nav>
            <a href="/">Startseite</a> |
            <a href="/field">Weiden</a> |
            <a href="/unit">Tiere</a> |
            <a href="/assignment">Beweidungen</a> |
            <a href="/analysis">Auswertung nach GV</a> |
            <a href="/database">Datenbanksicherungen</a>
        </nav>

        <form method="post" action="/logout">
            <input
                type="hidden"
                name="_csrf_token"
                value="<?= htmlspecialchars(\App\Core\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>"
            >
            <button type="submit">Abmelden</button>
        </form>

        <hr>
    </header>

    <main>
        <?= $content ?>
    </main>

</body>
</html>
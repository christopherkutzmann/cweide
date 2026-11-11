<?php

declare(strict_types=1);

ob_start();
?>

<h1>Willkommen bei CWeide</h1>

<p>Die Anwendung ist erfolgreich gestartet.</p>

<h2>Übersicht</h2>

<ul>
    <li><a href="/field">Weidenbestand</a></li>
    <li><a href="/unit">Tierbestand</a></li>
    <li><a href="/assignment">Beweidungen</a></li>
    <li><a href="/analysis">Flächenauswertung</a></li>
</ul>

<?php
$content = ob_get_clean();
$pageTitle = 'Startseite';

require __DIR__ . '/../Layouts/main.php';
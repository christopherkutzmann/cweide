<?php

declare(strict_types=1);

ob_start();
?>

<div class="mb-4">
    <h1 class="mb-1">Information</h1>
    <p class="text-muted mb-0">
        Informationen zu den bisherigen Versionen von cweide und ihren Änderungen.
    </p>
</div>

<div class="d-flex flex-column gap-3">


    <!-- Version 3.0 -->
    <div class="card shadow-sm border-start border-4 border-success mb-2">
        <div class="card-body p-4">

            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                <div>
                    <span class="badge bg-success mb-2">Großes Update</span>
                    <span class="badge bg-success mb-2">Aktuellste Version</span>
                    <h2 class="h4 mb-0">Version 3.0</h2>
                </div>

                <div class="text-muted small">
                    12.11.2026 · 20:15 Uhr
                </div>
            </div>

            <p class="lead">
                cweide wurde grundlegend überarbeitet und technisch vollständig neu aufgebaut.
            </p>

            <p>
                Die bisherige Anwendung wurde vollständig refaktoriert und
                unabhängig von ihrer ursprünglichen technischen Grundlage
                neu implementiert. Die gesamte Software basiert nun auf
                <strong>PHP</strong> und einer neuen Anwendungsarchitektur.
            </p>

            <h3 class="h6 mt-4">Die wichtigsten Neuerungen</h3>

            <ul class="mb-4">
                <li>
                    <strong>Vollständige Neuimplementierung:</strong>
                    Der bisherige Programmcode wurde durch eine neue
                    PHP-Anwendung ersetzt.
                </li>
                <li>
                    <strong>Neue Anwendungsarchitektur:</strong>
                    Klare Trennung von Darstellung, Geschäftslogik,
                    Datenzugriff und Anwendungssteuerung.
                </li>
                <li>
                    <strong>Überarbeitetes Datenmanagement:</strong>
                    Die Datenbankzugriffe und die Verarbeitung der
                    Anwendungsdaten wurden neu strukturiert.
                </li>
                <li>
                    <strong>Modernisierte Benutzeroberfläche:</strong>
                    Einheitliches Design auf Basis von Bootstrap 5
                    mit verbesserter Übersichtlichkeit.
                </li>
                <li>
                    <strong>Responsive Darstellung:</strong>
                    Die Anwendung lässt sich nun auch auf Tablets
                    und Smartphones komfortabel bedienen.
                </li>
                <li>
                    <strong>Verbesserte Sicherheit:</strong>
                    Überarbeitete Sitzungsverwaltung, CSRF-Schutz
                    und abgesicherte Datenbankzugriffe.
                </li>
                <li>
                    <strong>Überarbeitete Auswertungen:</strong>
                    Die bisherige GV-Auswertung wurde in die neue
                    Anwendungsstruktur übernommen und weiterentwickelt.
                </li>
            </ul>

            <div class="p-3 rounded" style="background-color: #f2f4ed;">
                <strong>Ein neuer technischer Unterbau für cweide.</strong>
                <p class="mb-0 mt-1">
                    Die grundlegenden Funktionen und bisherigen Daten
                    bleiben erhalten. Mit Version 3.0 erhält cweide
                    eine moderne Basis für zukünftige Erweiterungen
                    und Verbesserungen.
                </p>
            </div>

        </div>
    </div>

    <!-- Version 2.2 -->
    <div class="card shadow-sm border-start border-4">
        <div class="card-body">
            <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-0">Version 2.2</h2>
                </div>
                <div class="text-muted small">
                    22.09.2022 · 21:15 Uhr
                </div>
            </div>

            <h3 class="h6">Änderungen</h3>
            <ul class="mb-0">
                <li>
                    <strong>Auswertung – Robuster gemacht:</strong>
                    Es können nun auch Tiere ohne Geburtsdatum einbezogen werden.
                    Das Fehlen eines Geburtsdatums führt nicht mehr zum Absturz des Programms.
                </li>
            </ul>
        </div>
    </div>

    <!-- Version 2.1 -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                <h2 class="h5 mb-0">Version 2.1</h2>
                <div class="text-muted small">
                    20.08.2022 · 21:30 Uhr
                </div>
            </div>

            <h3 class="h6">Änderungen</h3>
            <ul>
                <li>Auswertung – Sortierungsmöglichkeit umgesetzt.</li>
            </ul>

            <img
                src="/assets/images/gv_2.png"
                class="img-fluid rounded border"
                alt="Sortierungsmöglichkeiten in der GV-Auswertung"
                style="max-width: 900px;"
            >
        </div>
    </div>

    <!-- Version 2.0 -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                <h2 class="h5 mb-0">Version 2.0</h2>
                <div class="text-muted small">
                    16.08.2022 · 23:37 Uhr
                </div>
            </div>

            <h3 class="h6">Änderungen</h3>
            <ul class="mb-0">
                <li>
                    Auswertung – Komplette Überarbeitung des Programmcodes
                    für mehr Stabilität und Genauigkeit.
                </li>
            </ul>
        </div>
    </div>

    <!-- Version 1.5 -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                <h2 class="h5 mb-0">Version 1.5</h2>
                <div class="text-muted small">
                    24.05.2022 · 21:15 Uhr
                </div>
            </div>

            <h3 class="h6">Änderungen</h3>
            <ul class="mb-0">
                <li>
                    Auswertung – Geburtstage werden nun richtig behandelt
                    und nicht mehr als separater Eintrag in der Liste aufgeführt.
                </li>
            </ul>
        </div>
    </div>

    <!-- Version 1.4 -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                <h2 class="h5 mb-0">Version 1.4</h2>
                <div class="text-muted small">
                    13.01.2022 · 22:00 Uhr
                </div>
            </div>

            <h3 class="h6">Änderungen</h3>
            <p>
                Auswertung – Änderungen der Großvieheinheiten während
                einer Beweidung führen nun dazu, dass eine Beweidung
                in mehrere einzelne Zeiträume aufgeteilt wird.
            </p>

            <p>
                Beispiel: Das Tier mit der Ohrmarkennummer 130999999
                hat am 05.01.2020 Geburtstag und wird zwei Jahre alt.
            </p>

            <div class="row g-3">
                <div class="col-12">
                    <div class="text-muted small fw-semibold mb-2">
                        Bis Version 1.3
                    </div>
                    <img
                        src="/assets/images/gv_0.png"
                        class="img-fluid rounded border"
                        alt="GV-Auswertung bis Version 1.3"
                    >
                </div>

                <div class="col-12">
                    <div class="text-muted small fw-semibold mb-2">
                        Ab Version 1.4
                    </div>
                    <img
                        src="/assets/images/gv_1.png"
                        class="img-fluid rounded border"
                        alt="GV-Auswertung ab Version 1.4"
                    >
                </div>
            </div>
        </div>
    </div>

    <!-- Version 1.3 -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                <h2 class="h5 mb-0">Version 1.3</h2>
                <div class="text-muted small">
                    13.01.2022 · 20:00 Uhr
                </div>
            </div>

            <h3 class="h6">Änderungen</h3>
            <ul class="mb-0">
                <li>
                    Auswertung – Datumsfilter repariert.
                    Die Auswertung beginnt und endet nun korrekt
                    anhand des eingestellten Start- und Enddatums.
                </li>
            </ul>
        </div>
    </div>

    <!-- Version 1.2 -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                <h2 class="h5 mb-0">Version 1.2</h2>
                <div class="text-muted small">
                    13.01.2022 · 19:00 Uhr
                </div>
            </div>

            <h3 class="h6">Änderungen</h3>
            <ul class="mb-0">
                <li>
                    Auswertung – Ohrmarkennummern werden nun
                    den einzelnen Beweidungszeiträumen zugeordnet.
                </li>
            </ul>
        </div>
    </div>

    <!-- Version 1.1 -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                <h2 class="h5 mb-0">Version 1.1</h2>
                <div class="text-muted small">
                    10.01.2022 · 19:30 Uhr
                </div>
            </div>

            <h3 class="h6">Änderungen</h3>
            <ul class="mb-0">
                <li>
                    Bearbeitung einzelner Beweidungen – Speicherung repariert.
                </li>
                <li>
                    Bearbeitung einzelner Beweidungen – Abweidung kann
                    nun gelöscht beziehungsweise leer gesetzt werden.
                </li>
                <li>
                    Detailansicht einzelner Beweidungen – Anzeigewerte
                    für Weide und Ohrmarkennummer angepasst.
                </li>
            </ul>
        </div>
    </div>

    <!-- Version 1.0 -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                <h2 class="h5 mb-0">Version 1.0</h2>
                <div class="text-muted small">
                    10.01.2022 · 11:00 Uhr
                </div>
            </div>
        </div>
    </div>

</div>

<?php
$content = ob_get_clean();
$pageTitle = 'Versionshistorie';

require __DIR__ . '/../Layouts/main.php';

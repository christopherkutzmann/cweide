<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'cweide';
$content = $content ?? '';
$lastDataChange = \App\Core\Database::getLastDataChange();

?>

<!DOCTYPE html>
<html lang="de">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="theme-color" content="#315f3b">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> – cweide</title>

    <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/bootstrap-icons-1.13.2/bootstrap-icons.min.css">

    <link rel="icon" href="/assets/favicon/favicon.ico" sizes="any">
    <link rel="icon" href="/assets/favicon/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/assets/favicon/apple-touch-icon.png">
    <link rel="manifest" href="/assets/favicon/site.webmanifest">
    <meta name="theme-color" content="#315f3b">

    <style>

        :root {
            --weide-green: #315f3b;
            --weide-green-light: #4e8641;
            --weide-green-dark: #244c30;

            --weide-background: #faf9f5;
            --weide-surface: #ffffff;
            --weide-surface-soft: #f2f4ed;

            --weide-text: #26352a;
            --weide-muted: #718071;
            --weide-border: #e1e6dc;

            --bs-primary: #315f3b;
            --bs-primary-rgb: 49, 95, 59;

            --bs-success: #4e8641;
            --bs-success-rgb: 78, 134, 65;

            --bs-body-bg: #faf9f5;
            --bs-body-color: #26352a;

            --bs-border-color: #e1e6dc;

            --bs-link-color: #315f3b;
            --bs-link-hover-color: #244c30;
        }


        /* Grundlayout */

        * {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
        }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;

            background: var(--weide-background);
            color: var(--weide-text);

            font-family: Arial, Helvetica, sans-serif;
        }

        main {
            flex: 1;
            padding-bottom: 2rem;
        }


        /* Navigation */

        .app-navbar {
            background: var(--weide-green);
            margin-bottom: 1.75rem;
            padding-top: .7rem;
            padding-bottom: .7rem;

            box-shadow: 0 2px 8px rgba(31, 58, 35, .12);
        }

        .navbar-brand {
            color: #fff !important;
            font-size: 1.55rem;
            font-weight: 750;
            letter-spacing: -.7px;
            padding-right: 1.5rem;
        }

        .navbar-brand:hover {
            color: #e2eddf !important;
        }

        .app-navbar .navbar-nav {
            gap: .2rem;
        }

        .app-navbar .nav-link {
            color: rgba(255, 255, 255, .83);
            font-size: .95rem;
            font-weight: 500;

            padding: .65rem .85rem;
            border-radius: 7px;

            transition:
                background-color .2s ease,
                color .2s ease;
        }

        .app-navbar .nav-link:hover,
        .app-navbar .nav-link:focus {
            color: #fff;
            background: rgba(255, 255, 255, .12);
        }

        .app-navbar .nav-link.active {
            color: #fff;
            background: rgba(255, 255, 255, .17);
        }

        .app-navbar .navbar-toggler {
            border-color: rgba(255, 255, 255, .35);
        }

        .app-navbar .navbar-toggler:focus {
            box-shadow: 0 0 0 .2rem rgba(255, 255, 255, .2);
        }

        .app-navbar .navbar-toggler-icon {
            filter: brightness(0) invert(1);
        }

        .logout-button {
            color: #fff;
            border-color: rgba(255, 255, 255, .55);
            border-radius: 7px;
            padding: .4rem .85rem;
        }

        .logout-button:hover {
            color: var(--weide-green);
            background: #fff;
            border-color: #fff;
        }


        /* Überschriften */

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            color: var(--weide-text);
            font-weight: 650;
        }

        h1 {
            margin-bottom: 1.5rem;
            letter-spacing: -.5px;
        }

        h2 {
            letter-spacing: -.3px;
        }


        /* Links */

        a {
            color: var(--weide-green);
        }

        a:hover {
            color: var(--weide-green-dark);
        }


        /* Buttons */

        .btn-primary {
            --bs-btn-bg: #4e8641;
            --bs-btn-border-color: #4e8641;
            --bs-btn-hover-bg: #407b35;
            --bs-btn-hover-border-color: #407b35;
            --bs-btn-active-bg: #315f3b;
            --bs-btn-active-border-color: #315f3b;
            --bs-btn-disabled-bg: #4e8641;
            --bs-btn-disabled-border-color: #4e8641;
        }

        .btn-success {
            --bs-btn-bg: #4e8641;
            --bs-btn-border-color: #4e8641;
            --bs-btn-hover-bg: #407b35;
            --bs-btn-hover-border-color: #407b35;
        }

        .btn-outline-primary {
            --bs-btn-color: #4e8641;
            --bs-btn-border-color: #4e8641;
            --bs-btn-hover-bg: #4e8641;
            --bs-btn-hover-border-color: #4e8641;
        }

        .btn {
            border-radius: 7px;
        }


        /* Karten und Inhaltsbereiche */

        .card {
            border: 1px solid var(--weide-border);
            border-radius: 10px;
            background: var(--weide-surface);
            box-shadow: 0 2px 7px rgba(38, 53, 42, .035);
        }

        .card-header {
            background: var(--weide-surface-soft);
            border-bottom: 1px solid var(--weide-border);
            color: var(--weide-text);
            font-weight: 600;
        }


        /* Allgemeine Tabellen */

        .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--weide-text);
            --bs-table-border-color: var(--weide-border);
            margin-bottom: 0;
        }

        .table thead th {
            background: var(--weide-surface-soft);
            color: #455448;
            font-weight: 650;
            border-bottom: 1px solid #dce3d7;
            white-space: nowrap;
        }

        .table > tbody > tr > td {
            vertical-align: middle;
        }

        .table-hover > tbody > tr:hover > * {
            --bs-table-bg-state: #f3f6ef;
        }

        .table-light {
            --bs-table-bg: #f2f4ed;
            --bs-table-color: var(--weide-text);
        }


        /* Tierbestand: Tabellenlayout */

        #unitTable {
            width: 100%;
            table-layout: fixed;
        }

        #unitTable th,
        #unitTable td {
            overflow-wrap: anywhere;
            vertical-align: middle;
        }

        #unitTable thead th {
            white-space: normal;
        }

        #unitTable .sort-button {
            display: inline;
            max-width: 100%;
            white-space: normal;
            text-align: left;
            line-height: 1.3;
        }

        /* Feste Spaltenbreiten */

        #unitTable th:nth-child(1),
        #unitTable td:nth-child(1) {
            width: 14%;
        }

        #unitTable th:nth-child(2),
        #unitTable td:nth-child(2) {
            width: 8%;
        }

        #unitTable th:nth-child(3),
        #unitTable td:nth-child(3) {
            width: 14%;
        }

        #unitTable th:nth-child(4),
        #unitTable td:nth-child(4) {
            width: 10%;
        }

        #unitTable th:nth-child(5),
        #unitTable td:nth-child(5) {
            width: 12%;
        }

        #unitTable th:nth-child(6),
        #unitTable td:nth-child(6) {
            width: 13%;
        }

        #unitTable th:nth-child(7),
        #unitTable td:nth-child(7) {
            width: 7%;
        }

        #unitTable th:nth-child(8),
        #unitTable td:nth-child(8) {
            width: 22%;
        }

        /* Ohrmarkennummer und Datumswerte bleiben einzeilig */

        #unitTable td:nth-child(1),
        #unitTable td:nth-child(5),
        #unitTable td:nth-child(6) {
            white-space: nowrap;
        }

        /* Aktionsschaltflächen dürfen umbrechen */

        #unitTable td.unit-actions {
            white-space: normal;
            text-align: right;
        }

        #unitTable .unit-actions-inner {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: .35rem;
        }

        #unitTable .unit-actions-inner .btn {
            flex: 0 0 auto;
            white-space: nowrap;
            padding: .25rem .4rem;
        }


        /* Formulare */

        .form-label {
            color: #455448;
            font-weight: 600;
        }

        .form-control,
        .form-select {
            border-color: #d9dfd5;
            border-radius: 7px;
            background-color: #fff;
            color: var(--weide-text);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #73966f;
            box-shadow: 0 0 0 .2rem rgba(49, 95, 59, .12);
        }

        .form-check-input:checked {
            background-color: var(--weide-green);
            border-color: var(--weide-green);
        }

        .form-check-input:focus {
            border-color: #73966f;
            box-shadow: 0 0 0 .2rem rgba(49, 95, 59, .12);
        }


        /* Badges */

        .badge.bg-primary {
            background-color: var(--weide-green) !important;
        }

        .badge.bg-success {
            background-color: var(--weide-green-light) !important;
        }


        /* Alerts */

        .alert {
            border-radius: 8px;
        }

        .alert-info {
            --bs-alert-color: #426044;
            --bs-alert-bg: #edf3e9;
            --bs-alert-border-color: #d5e2d0;

            color: #426044;
            background-color: #edf3e9;
            border-color: #d5e2d0;
        }


        /* Pagination */

        .page-link {
            color: var(--weide-green);
            border-color: var(--weide-border);
        }

        .page-link:hover {
            color: var(--weide-green-dark);
            background: var(--weide-surface-soft);
        }

        .page-item.active .page-link {
            background: var(--weide-green);
            border-color: var(--weide-green);
        }


        /* Footer */

        footer {
            margin-top: auto;
            padding: 1rem 0;
            background: #f3f4ed;
            border-top: 1px solid var(--weide-border);
            color: var(--weide-muted);
        }

        footer small {
            font-size: .85rem;
        }


        /* Kleine Bildschirme */

        @media (max-width: 1199.98px) {

            .navbar-nav {
                padding-top: .5rem;
            }

            .navbar-nav .nav-link {
                padding: .7rem .85rem;
            }

            .navbar form {
                margin-top: .75rem;
                margin-bottom: .5rem;
            }

        }


        /* Smartphones */

        @media (max-width: 767.98px) {

            .app-navbar {
                margin-bottom: 1.25rem;
            }

            h1 {
                font-size: 1.6rem;
            }

            h2 {
                font-size: 1.35rem;
            }

            main {
                padding-bottom: 1rem;
            }

            footer {
                padding: .8rem 0;
            }

            /* Auf Smartphones darf die Tabelle horizontal scrollen. */

            #unitTable {
                min-width: 980px;
                table-layout: fixed;
            }

        }

    </style>

</head>

<body>

    <header>

        <nav class="navbar navbar-expand-xl navbar-dark app-navbar">

            <div class="container">

                <a class="navbar-brand" href="/">
                    cweide
                </a>


                <button
                    class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#navbarContent"
                    aria-controls="navbarContent"
                    aria-expanded="false"
                    aria-label="Navigation umschalten"
                >

                    <span class="navbar-toggler-icon"></span>

                </button>


                <div class="collapse navbar-collapse" id="navbarContent">

                    <ul class="navbar-nav flex-grow-1">

                        <li class="nav-item">
                            <a class="nav-link" href="/field">
                                Weidenbestand
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="/unit">
                                Tierbestand
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="/assignment">
                                Beweidungen
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="/analysis">
                                Auswertung nach GV
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="/database">
                                Datenbank
                            </a>
                        </li>

                    </ul>


                    <form method="post" action="/logout" class="d-flex">

                        <input
                            type="hidden"
                            name="_csrf_token"
                            value="<?= htmlspecialchars(\App\Core\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <button
                            type="submit"
                            class="btn btn-sm logout-button"
                        >
                            Abmelden
                        </button>

                    </form>

                </div>

            </div>

        </nav>

    </header>


    <main class="container-fluid container-xl px-0 px-xl-3">

        <?= $content ?>

    </main>


    <footer>

        <div class="container">

            <small>
                &copy; <?= date('Y') ?> – cweide | version 3.0 | Entwicklungsstand November 2026 | Letzte Datenänderung

                <?php if ($lastDataChange !== null): ?>

                    <?= htmlspecialchars(
                        'am ' . (new \DateTimeImmutable($lastDataChange))->format('d.m.Y') .
                        ' um ' . (new \DateTimeImmutable($lastDataChange))->format('H:i') . ' Uhr',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                <?php else: ?>

                    ist unbekannt

                <?php endif; ?>
            </small>

        </div>

    </footer>


    <script src="/assets/js/bootstrap.bundle.min.js"></script>

</body>

</html>

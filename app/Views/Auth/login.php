<?php

declare(strict_types=1);

$error = $error ?? null;

use App\Core\Csrf;

$csrfToken = Csrf::token();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="de">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#faf9f5">

    <title>Anmeldung – cweide</title>

    <link
        rel="stylesheet"
        href="/assets/bootstrap/css/bootstrap.min.css"
    >

    <link rel="icon" href="/assets/favicon/favicon.ico" sizes="any">
    <link rel="icon" href="/assets/favicon/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/assets/favicon/apple-touch-icon.png">
    <link rel="manifest" href="/assets/favicon/site.webmanifest">
    <meta name="theme-color" content="#315f3b">

    <style>

        :root {
            --green: #315f3b;
            --green-light: #4e8641;
            --green-dark: #244c30;
            --text: #202b24;
            --muted: #65716b;
            --background: #faf9f5;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            min-height: 100%;
            margin: 0;
        }

        body {
            min-height: 100vh;
            overflow-x: hidden;
            background: var(--background);
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
        }

        /* Gesamtlayout */

        .login-page {
            position: relative;
            display: flex;
            min-height: 100vh;
            overflow: hidden;
            background: var(--background);
        }

        /* Linke Bildseite */

        .login-image {
            position: absolute;
            inset: 0 auto 0 0;
            width: 55%;
            height: 100%;
            z-index: 2;
            overflow: hidden;
            clip-path: polygon(0 0, 100% 0, 86% 100%, 0 100%);
            background: #dce7d3;
        }

        .login-image img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
            object-position: center center;
        }

        /* Rechte Seite */

        .login-panel {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            width: 100%;
            min-height: 100vh;
            padding: 55px 8% 55px 0;
        }

        .login-content {
            position: relative;
            width: 100%;
            max-width: 540px;
            margin-left: 46%;
            text-align: center;
            z-index: 1;
        }

        /* Logo */

        .brand {
            margin-bottom: 28px;
            color: var(--green);
        }

        .brand-logo {
            display: block;
            width: 100%;
            max-width: 430px;
            height: 105px;
            margin: 0 auto 0;
        }

        .brand h1 {
            margin: -4px 0 0;
            font-size: clamp(2.4rem, 3.2vw, 3.5rem);
            font-weight: 750;
            letter-spacing: -2px;
            line-height: 1.1;
            color: #245332;
        }

        .brand p {
            margin: 12px 0 0;
            font-size: 1.25rem;
            color: #315f3b;
        }

        .brand-divider {
            width: 94%;
            height: 2px;
            margin: 27px auto 34px;
            background: #689447;
        }

        /* Überschrift */

        .login-heading {
            margin-bottom: 22px;
        }

        .login-heading h2 {
            margin: 0;
            font-size: 2.1rem;
            font-weight: 700;
            color: #171717;
        }

        /* Eingabefelder */

        .login-form {
            width: 100%;
        }

        .input-wrapper {
            position: relative;
            margin-bottom: 15px;
        }

        .input-wrapper .field-icon {
            position: absolute;
            top: 50%;
            left: 20px;
            width: 25px;
            height: 25px;
            transform: translateY(-50%);
            color: #52616d;
            pointer-events: none;
        }

        .login-input {
            width: 100%;
            height: 59px;
            padding: 0 58px 0 76px;
            border: 1.5px solid #c9cdd0;
            border-radius: 12px;
            background: rgba(255,255,255,0.35);
            color: #26352a;
            font-size: 1.25rem;
            outline: none;
            box-shadow: none;
            transition: border-color .2s, box-shadow .2s;
        }

        .login-input::placeholder {
            color: #687586;
            opacity: 1;
        }

        .login-input:focus {
            border-color: #5e8b52;
            box-shadow: 0 0 0 3px rgba(78,134,65,.12);
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 17px;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            padding: 0;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #52616d;
            cursor: pointer;
        }

        .password-toggle svg {
            width: 25px;
            height: 25px;
        }

        /* Anmelden-Button */

        .login-button {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            width: 100%;
            min-height: 57px;
            margin-top: 23px;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(100deg, #518844, #407d37);
            color: white;
            font-size: 1.2rem;
            font-weight: 600;
            transition: background .2s, transform .2s;
        }

        .login-button:hover {
            background: linear-gradient(100deg, #407b35, #326c30);
            color: white;
        }

        .login-button:active {
            transform: scale(.99);
        }

        .login-button svg {
            width: 22px;
            height: 22px;
        }

        /* Willkommen */

        .welcome {
            width: 84%;
            margin: 28px auto 0;
            padding-top: 21px;
            border-top: 2px solid #d5dbd0;
            color: #315f3b;
            font-size: 1.2rem;
            font-weight: 500;
        }

        /* Landschaft unten rechts */

        .landscape {
            position: absolute;
            right: 0;
            bottom: 0;
            width: 53%;
            height: 22%;
            min-height: 150px;
            z-index: 0;
            pointer-events: none;
            opacity: .78;
        }

        /* Fehlermeldung */

        .login-error {
            padding: 12px 15px;
            margin-bottom: 18px;
            border: 1px solid #e6bcbc;
            border-radius: 10px;
            background: #fff0ef;
            color: #a52d2d;
            text-align: left;
        }

        /* Tablet */

        @media (max-width: 1100px) {

            .login-image {
                width: 45%;
            }

            .login-content {
                margin-left: 37%;
                max-width: 490px;
            }

            .login-panel {
                padding-right: 4%;
            }

            .brand h1 {
                font-size: 2.7rem;
            }

            .brand p {
                font-size: 1.05rem;
            }

            .landscape {
                width: 55%;
            }

        }

        /* Smartphone */

        @media (max-width: 767.98px) {

            .login-page {
                display: block;
                min-height: 100vh;
                overflow: visible;
            }

            .login-image {
                position: relative;
                width: 100%;
                height: 220px;
                clip-path: none;
            }

            .login-image img {
                object-position: center 42%;
            }

            .login-panel {
                display: block;
                width: 100%;
                min-height: calc(100vh - 220px);
                padding: 32px 22px 170px;
            }

            .login-content {
                max-width: 480px;
                margin: 0 auto;
            }

            .brand {
                margin-bottom: 23px;
            }

            .brand-logo {
                height: 75px;
                max-width: 300px;
            }

            .brand h1 {
                font-size: 2.5rem;
            }

            .brand p {
                font-size: 1rem;
            }

            .brand-divider {
                margin: 20px auto 25px;
            }

            .login-heading h2 {
                font-size: 1.8rem;
            }

            .login-input {
                height: 56px;
                font-size: 1.05rem;
            }

            .login-button {
                min-height: 54px;
            }

            .welcome {
                font-size: 1rem;
            }

            .landscape {
                width: 100%;
                height: 130px;
                min-height: 0;
            }

        }

        @media (max-width: 380px) {

            .login-image {
                height: 180px;
            }

            .login-panel {
                padding: 25px 17px 140px;
            }

            .brand h1 {
                font-size: 2.2rem;
            }

        }

    </style>

</head>

<body>

<div class="login-page">

    <!-- Linkes Yak-Foto -->

    <div class="login-image">

        <img
            src="/assets/images/yakzurind.jpg"
            alt="Yak auf einer Weide in Mecklenburg"
        >

    </div>


    <!-- Loginbereich -->

    <main class="login-panel">

        <div class="login-content">

            <!-- Logo -->

            <div class="brand">

                <h1>cweide</h1>

                <p>Weideflächen. Yaks. Auswertungen.</p>

            </div>


            <div class="brand-divider"></div>


            <!-- Überschrift -->

            <div class="login-heading">

                <h2>Anmeldung</h2>

            </div>


            <!-- Fehlermeldung -->

            <?php if ($error !== null): ?>

                <div class="login-error" role="alert">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>


            <!-- Loginformular -->

            <form
                method="post"
                action="/login"
                class="login-form"
            >

                <input
                    type="hidden"
                    name="_csrf_token"
                    value="<?= e($csrfToken) ?>"
                >


                <!-- Benutzername -->

                <div class="input-wrapper">

                    <svg
                        class="field-icon"
                        viewBox="0 0 24 24"
                        fill="currentColor"
                        aria-hidden="true"
                    >
                        <path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5Zm0 2c-3.33 0-10 1.67-10 5v3h20v-3c0-3.33-6.67-5-10-5Z"/>
                    </svg>

                    <input
                        type="text"
                        class="login-input"
                        id="username"
                        name="username"
                        placeholder="Benutzername"
                        required
                        autofocus
                        autocomplete="username"
                    >

                </div>


                <!-- Passwort -->

                <div class="input-wrapper">

                    <svg
                        class="field-icon"
                        viewBox="0 0 24 24"
                        fill="currentColor"
                        aria-hidden="true"
                    >
                        <path d="M18 8h-1V6a5 5 0 0 0-10 0v2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2ZM9 6a3 3 0 0 1 6 0v2H9Zm3 11a2 2 0 1 1 0-4 2 2 0 0 1 0 4Z"/>
                    </svg>

                    <input
                        type="password"
                        class="login-input"
                        id="password"
                        name="password"
                        placeholder="Passwort"
                        required
                        autocomplete="current-password"
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        id="togglePassword"
                        aria-label="Passwort anzeigen"
                        title="Passwort anzeigen"
                    >

                        <svg
                            id="eyeIcon"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>

                    </button>

                </div>


                <!-- Anmelden -->

                <button
                    type="submit"
                    class="btn login-button"
                >

                    Anmelden

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M5 12h14"/>
                        <path d="m13 5 7 7-7 7"/>
                    </svg>

                </button>

            </form>

        </div>


        <!-- Dekorative mecklenburgische Landschaft -->

        <svg
            class="landscape"
            viewBox="0 0 900 190"
            preserveAspectRatio="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >

            <path
                d="M0 105 Q130 65 260 100 T520 95 T900 75 L900 190 L0 190Z"
                fill="#d6e1ad"
            />

            <path
                d="M0 135 Q160 92 300 130 T580 115 T900 110 L900 190 L0 190Z"
                fill="#c1d294"
            />

            <path
                d="M0 160 Q170 130 350 155 T650 140 T900 145 L900 190 L0 190Z"
                fill="#e0e8bd"
            />

        </svg>

    </main>

</div>


<script>

    const passwordInput = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function () {

        const passwordVisible = passwordInput.type === 'text';

        passwordInput.type = passwordVisible ? 'password' : 'text';

        togglePassword.setAttribute(
            'aria-label',
            passwordVisible ? 'Passwort anzeigen' : 'Passwort verbergen'
        );

        togglePassword.title = passwordVisible
            ? 'Passwort anzeigen'
            : 'Passwort verbergen';

        eyeIcon.innerHTML = passwordVisible
            ? '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>'
            : '<path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a16 16 0 0 1-3.1 3.8"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1 0 2-.2 2.9-.5"/>';

    });

</script>

</body>
</html>

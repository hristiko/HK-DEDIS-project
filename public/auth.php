<?php declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

AuthSession::start();

header('Cache-Control: no-store');

if (AuthSession::isAuthenticated()) {
    header('Location: /');
    exit;
}

$isRegister = ($_GET['mode'] ?? '') === 'register';

$action = $isRegister ? 'register' : 'login';

$pageTitle = $isRegister ? 'Register' : 'Login';

$csrfToken = AuthSession::csrfToken();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= $pageTitle ?> - FPL Insight</title>

    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/auth.js" defer></script>
</head>
<body>

    <header>
        <h1>FPL Insight</h1>
        <a href="/">Home</a>
    </header>

    <main>
        <section class="auth-card">

            <h2><?= $pageTitle ?></h2>

            <?php if (!$isRegister &&
                ($_GET['registered'] ?? '') === '1'): ?>

                <p class="success-message">
                    Registration successful. You can now log in.
                </p>

            <?php endif; ?>

            <form
                method="post"
                action="/api/auth.php"
                data-auth-action="<?= $action ?>"
                class="auth-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $csrfToken,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

                <label for="email">Email address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="254"
                    autocomplete="email"
                    required
                >

                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="<?= $isRegister
                        ? 'new-password'
                        : 'current-password' ?>"
                    required
                >

                <?php if ($isRegister): ?>

                    <small>
                        Use at least 12 characters
                        (maximum 72 bytes).
                    </small>

                <?php endif; ?>

                <button type="submit">
                    <?= $pageTitle ?>
                </button>

                <p class="form-message" role="status"></p>

            </form>

            <?php if ($isRegister): ?>

                <p>
                    Already have an account?
                    <a href="/auth.php">Log in</a>
                </p>

            <?php else: ?>

                <p>
                    Do not have an account?
                    <a href="/auth.php?mode=register">
                        Register
                    </a>
                </p>

            <?php endif; ?>

            <noscript>
                JavaScript is required to submit this form.
            </noscript>

        </section>
    </main>

</body>
</html>
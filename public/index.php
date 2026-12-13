<?php declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

AuthSession::start();

header('Cache-Control: no-store');

$config = require __DIR__ . '/../config/app.php';

$appName = $config['name'];
$appVersion = $config['version'];

$user = AuthSession::user();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($appName) ?></title>

    <link rel="stylesheet" href="/assets/css/style.css">

    <script src="/assets/js/app.js" defer></script>
    <script src="/assets/js/auth.js" defer></script>
</head>
<body>

    <header>

        <h1><?= htmlspecialchars($appName) ?></h1>

        <nav class="account-nav">

            <?php if ($user !== null): ?>

                <span>
                    <?= htmlspecialchars(
                        $user['email'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>

                <form
                    method="post"
                    action="/api/auth.php"
                    data-auth-action="logout"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            AuthSession::csrfToken(),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >

                    <button type="submit">Logout</button>

                    <p class="form-message" role="status"></p>

                </form>

            <?php else: ?>

                <a href="/auth.php">Login</a>

                <a href="/auth.php?mode=register">
                    Register
                </a>

            <?php endif; ?>

        </nav>

    </header>

    <main>

        <p>Version <?= htmlspecialchars($appVersion) ?></p>

        <h2>Fantasy Premier League Analysis</h2>

        <?php if ($user !== null): ?>

            <p>
                Welcome,
                <?= htmlspecialchars(
                    $user['email'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>.
            </p>

            <section>
                <h3>Player data</h3>

                <p>
                    You are authenticated and can access
                    player information.
                </p>

                <a href="/api/players.php">
                    View player API data
                </a>
            </section>

        <?php else: ?>

            <p>
                Log in or register to explore player
                statistics and plan your FPL squads.
            </p>

        <?php endif; ?>

        <section>
            <h3>System status</h3>

            <p id="api-status">
                Checking backend connection...
            </p>

            <button id="check-api">
                Check backend connection
            </button>
        </section>

    </main>

</body>
</html>

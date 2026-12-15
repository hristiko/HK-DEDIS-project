<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

function escapeHtml(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function requireAuthenticatedPage(): void
{
    if (!AuthSession::isAuthenticated()) {
        header('Location: /auth.php');
        exit;
    }
}

function renderPageStart(string $title, string $activePage = '', array $scripts = []): void
{
    $config = require __DIR__ . '/../../config/app.php';
    $user = AuthSession::user();
    header('Cache-Control: no-store');

    $links = [
        'dashboard' => ['Dashboard', '/'],
        'players' => ['Player Explorer', '/players.php'],
        'comparison' => ['Player Comparison', '/feature.php?view=comparison'],
        'squads' => ['Squad Builder', '/feature.php?view=squads'],
        'transfers' => ['Transfer Assistant', '/feature.php?view=transfers']
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeHtml($title) ?> | <?= escapeHtml($config['name']) ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/auth.js" defer></script>
    <?php foreach ($scripts as $script): ?>
        <script src="<?= escapeHtml($script) ?>" defer></script>
    <?php endforeach; ?>
</head>
<body>
    <header class="site-header">
        <a class="brand" href="/">FPL Insight</a>
        <div class="account-nav">
            <?php if ($user !== null): ?>
                <span><?= escapeHtml($user['email']) ?></span>
                <form method="post" action="/api/auth.php" data-auth-action="logout">
                    <input type="hidden" name="csrf_token" value="<?= escapeHtml(AuthSession::csrfToken()) ?>">
                    <button type="submit">Logout</button>
                    <p class="form-message" role="status"></p>
                </form>
            <?php else: ?>
                <a href="/auth.php">Login</a>
                <a href="/auth.php?mode=register">Register</a>
            <?php endif; ?>
        </div>
    </header>
    <?php if ($user !== null): ?>
        <nav class="site-nav" aria-label="Main navigation">
            <?php foreach ($links as $key => [$label, $url]): ?>
                <a href="<?= escapeHtml($url) ?>" class="<?= $key === $activePage ? 'active' : '' ?>"
                   <?= $key === $activePage ? 'aria-current="page"' : '' ?>><?= escapeHtml($label) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <main>
    <?php
}

function renderPageEnd(): void
{
    $config = require __DIR__ . '/../../config/app.php';
    ?>
    </main>
    <footer>FPL Insight &middot; v<?= escapeHtml($config['version']) ?> &middot; Educational project</footer>
</body>
</html>
    <?php
}

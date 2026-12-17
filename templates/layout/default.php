<?php
    $links = [
        'dashboard' => ['Dashboard', '/'],
        'players' => ['Player Explorer', '/players'],
        'comparison' => ['Player Comparison', '/comparison'],
        'squads' => ['Squad Builder', '/squads'],
        'transfers' => ['Transfer Assistant', '/transfers']
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> | <?= h($config['name']) ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/auth.js" defer></script>
    <?php foreach ($scripts as $script): ?>
        <script src="<?= h($script) ?>" defer></script>
    <?php endforeach; ?>
</head>
<body>
    <header class="site-header">
        <a class="brand" href="/">FPL Insight</a>
        <div class="account-nav">
            <?php if ($user !== null): ?>
                <span><?= h($user['email']) ?></span>
                <form method="post" action="/api/auth" data-auth-action="logout">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <button type="submit">Logout</button>
                    <p class="form-message" role="status"></p>
                </form>
            <?php else: ?>
                <a href="/auth">Login</a>
                <a href="/auth?mode=register">Register</a>
            <?php endif; ?>
        </div>
    </header>
    <?php if ($user !== null): ?>
        <nav class="site-nav" aria-label="Main navigation">
            <?php foreach ($links as $key => [$label, $url]): ?>
                <a href="<?= h($url) ?>" class="<?= $key === $activePage ? 'active' : '' ?>"
                   <?= $key === $activePage ? 'aria-current="page"' : '' ?>><?= h($label) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <main>

    <?= $this->fetch('content') ?>
    </main>
</body>
</html>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Views/layout.php';

$config = require __DIR__ . '/../config/app.php';
$user = AuthSession::user();
renderPageStart($user === null ? 'Welcome' : 'Dashboard', 'dashboard', [
    '/assets/js/app.js', '/assets/js/dashboard.js'
]);
?>

<?php if ($user === null): ?>
    <section class="hero">
        <h1>Fantasy Premier League Analysis</h1>
        <p>Explore player statistics, compare performances and plan hypothetical FPL squads.</p>
        <a class="button" href="/auth.php?mode=register">Create account</a>
        <a class="button secondary" href="/auth.php">Login</a>
    </section>
<?php else: ?>
    <h1>Dashboard</h1>
    <?php if ($config['active_season'] === 'DEMO'): ?>
        <p class="notice">Development mode: synthetic demonstration data.</p>
    <?php endif; ?>
    <div id="dashboard" class="stats-grid">
        <section><span>Active season</span><strong id="dashboard-season">&mdash;</strong></section>
        <section><span>Preview players</span><strong id="dashboard-count">&mdash;</strong></section>
        <section><span>Leading player</span><strong id="dashboard-leader">&mdash;</strong></section>
    </div>
    <section>
        <h2>Top players</h2>
        <p id="dashboard-status" role="status">Loading player information...</p>
        <div class="table-wrapper" id="dashboard-table" hidden>
            <table class="data-table">
                <thead><tr>
                    <th scope="col">Player</th><th scope="col">Club</th>
                    <th scope="col">Position</th><th scope="col">Price</th>
                    <th scope="col">Points</th><th scope="col">Minutes</th>
                </tr></thead>
                <tbody id="dashboard-rows"></tbody>
            </table>
        </div>
        <p><a href="/players.php">Open Player Explorer</a></p>
    </section>
<?php endif; ?>

<h2>Application features</h2>
<div class="feature-grid">
    <?php foreach ([
        ['Player Explorer', 'Search and filter player statistics.', '/players.php'],
        ['Player Comparison', 'Compare players by price and performance.', '/comparison.php'],
        ['Squad Builder', 'Create and manage hypothetical squads.', '/squads.php'],
        ['Transfer Assistant', 'Find eligible replacement players.', '/feature.php?view=transfers']
    ] as [$title, $description, $url]): ?>
        <section>
            <small class="muted"><?= in_array($url, ['/players.php', '/comparison.php', '/squads.php'], true) ? 'Available' : 'In development' ?></small>
            <h3><?= escapeHtml($title) ?></h3>
            <p><?= escapeHtml($description) ?></p>
            <?php if ($user !== null): ?>
                <a href="<?= escapeHtml($url) ?>">Open page</a>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
<section>
    <h3>System status</h3>
    <p id="api-status" role="status">Checking backend connection...</p>
    <button id="check-api">Check backend connection</button>
</section>
<?php renderPageEnd(); ?>

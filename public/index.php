<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Views/layout.php';

$config = require __DIR__ . '/../config/app.php';
$user = AuthSession::user();
renderPageStart($user === null ? 'Welcome' : 'Dashboard', 'dashboard', $user === null ? [] : [
    'https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js',
    '/assets/js/dashboard.js'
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
    <h1>Statistical Dashboard</h1>
    <?php if ($config['active_season'] === 'DEMO'): ?>
        <p class="notice">Development mode: synthetic demonstration data, snapshot dated 21 November 2026.</p>
    <?php endif; ?>
    <p id="dashboard-status" role="status">Loading statistical dashboard...</p>
    <div id="dashboard" hidden>
        <div class="stats-grid">
            <section><span>Active season</span><strong id="dashboard-season">&mdash;</strong></section>
            <section><span>Stored players</span><strong id="dashboard-count">&mdash;</strong></section>
            <section><span>Clubs</span><strong id="dashboard-clubs">&mdash;</strong></section>
            <section><span>Completed and checked gameweeks</span><strong id="dashboard-completed">&mdash;</strong></section>
            <section><span>Latest gameweek with recorded statistics</span><strong id="dashboard-latest">&mdash;</strong></section>
            <section><span>Leading player</span><strong id="dashboard-leader">&mdash;</strong></section>
        </div>
        <section>
            <h2>Data update information</h2>
            <dl class="profile-details dashboard-update">
                <div><dt>Last successful import (UTC)</dt><dd id="dashboard-update">&mdash;</dd></div>
                <div><dt>Data source</dt><dd id="dashboard-source">&mdash;</dd></div>
                <div><dt>Latest completed and checked gameweek</dt><dd id="dashboard-checked">&mdash;</dd></div>
            </dl>
            <p class="muted">The timestamp refers to the last successful combined import, not the time the source data changed. Recorded statistics may be incomplete.</p>
        </section>
        <section>
            <h2>Highest-scoring players</h2>
            <p class="muted">Up to ten players with recorded season points.</p>
            <div class="chart-area" id="dashboard-top-area" hidden><canvas id="dashboard-top-chart" role="img" aria-label="Highest-scoring players"></canvas></div>
            <div class="table-wrapper" id="dashboard-table">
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
        <p id="dashboard-chart-status" class="muted" role="status" hidden></p>
        <section>
            <h2>Player statistics</h2>
            <div class="profile-charts dashboard-charts">
                <div>
                    <h3>Average season points by position</h3>
                    <p class="muted">Only players with known season points contribute to the average.</p>
                    <div class="chart-area" id="dashboard-position-area" hidden><canvas id="dashboard-position-chart" role="img" aria-label="Average season points by position"></canvas></div>
                    <details>
                        <summary>View position statistics</summary>
                        <div class="table-wrapper"><table class="data-table">
                            <thead><tr><th scope="col">Position</th><th scope="col">Recorded / all</th><th scope="col">Average</th></tr></thead>
                            <tbody id="dashboard-position-rows"></tbody>
                        </table></div>
                    </details>
                </div>
                <div>
                    <h3>Player price distribution</h3>
                    <p class="muted">Number of players in each price interval (million pounds).</p>
                    <div class="chart-area" id="dashboard-price-area" hidden><canvas id="dashboard-price-chart" role="img" aria-label="Player price distribution"></canvas></div>
                    <details>
                        <summary>View price distribution</summary>
                        <div class="table-wrapper"><table class="data-table">
                            <thead><tr><th scope="col">Price (&pound;m)</th><th scope="col">Players</th></tr></thead>
                            <tbody id="dashboard-price-rows"></tbody>
                        </table></div>
                    </details>
                </div>
                <div class="dashboard-scatter">
                    <h3>Price versus season points</h3>
                    <p class="muted">Each point represents one player with known season points.</p>
                    <div class="chart-area" id="dashboard-scatter-area" hidden><canvas id="dashboard-scatter-chart" role="img" aria-label="Player price versus season points"></canvas></div>
                    <details>
                        <summary>View player price and points records</summary>
                        <div class="table-wrapper"><table class="data-table">
                            <thead><tr><th scope="col">Player</th><th scope="col">Price</th><th scope="col">Points</th></tr></thead>
                            <tbody id="dashboard-scatter-rows"></tbody>
                        </table></div>
                    </details>
                </div>
            </div>
        </section>
    </div>
<?php endif; ?>

<h2>Application features</h2>
<div class="feature-grid">
    <?php foreach ([
        ['Player Explorer', 'Search and filter player statistics.', '/players.php'],
        ['Player Comparison', 'Compare players by price and performance.', '/comparison.php'],
        ['Squad Builder', 'Create and manage hypothetical squads.', '/squads.php'],
        ['Transfer Assistant', 'Find eligible replacement players.', '/transfers.php']
    ] as [$title, $description, $url]): ?>
        <section>
            <small class="muted"><?= in_array($url, ['/players.php', '/comparison.php', '/squads.php', '/transfers.php'], true) ? 'Available' : 'In development' ?></small>
            <h3><?= escapeHtml($title) ?></h3>
            <p><?= escapeHtml($description) ?></p>
            <?php if ($user !== null): ?>
                <a href="<?= escapeHtml($url) ?>">Open page</a>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
<?php renderPageEnd(); ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Views/layout.php';
requireAuthenticatedPage();
$config = require __DIR__ . '/../config/app.php';
renderPageStart('Player Comparison', 'comparison', [
    'https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js',
    '/assets/js/comparison.js'
]);
?>
<h1>Player Comparison</h1>
<p class="muted">Compare two players from the active season.</p>
<?php if ($config['active_season'] === 'DEMO'): ?>
    <p class="notice">Development mode: synthetic demonstration data.</p>
<?php endif; ?>
<section>
    <form id="comparison-form" class="filter-grid">
        <label>First player
            <select id="first-player" required disabled><option value="">Select a player</option></select>
        </label>
        <label>Second player
            <select id="second-player" required disabled><option value="">Select a player</option></select>
        </label>
        <div class="filter-actions"><button id="compare-button" type="submit" disabled>Compare players</button></div>
    </form>
    <p id="comparison-status" role="status" class="muted">Loading players...</p>
</section>
<div id="comparison-result" hidden>
    <section>
        <h2>Player statistics</h2>
        <p class="muted">Season totals and latest stored prices. A dash indicates an unavailable metric.</p>
        <div class="table-wrapper">
            <table class="data-table">
                <thead><tr><th scope="col">Statistic</th><th scope="col" id="comparison-first-name"></th><th scope="col" id="comparison-second-name"></th></tr></thead>
                <tbody id="comparison-rows"></tbody>
            </table>
        </div>
        <p class="muted">Average points use gameweeks with recorded points only. Recent metrics require five known values in the same last five completed and checked gameweeks; confirmed blanks in the fixed demo roster count as zero for recent metrics; unknown values remain unavailable.</p>
    </section>
    <section>
        <h2>Performance charts</h2>
        <p id="comparison-chart-status" class="muted" role="status" hidden></p>
        <div id="comparison-charts" class="profile-charts">
            <div>
                <h3>Season statistics</h3>
                <label for="comparison-metric">Statistic</label>
                <select id="comparison-metric" class="comparison-metric">
                    <option value="total_points">Total points</option>
                    <option value="minutes">Minutes played</option>
                    <option value="goals">Goals</option>
                    <option value="assists">Assists</option>
                    <option value="clean_sheets">Clean sheets</option>
                    <option value="bonus">Bonus points</option>
                    <option value="price_millions">Price (£m)</option>
                    <option value="average_points">Average recorded points</option>
                    <option value="recent_average_points">Last five average points</option>
                    <option value="recent_total_minutes">Last five total minutes</option>
                    <option value="points_per_million">Points per million</option>
                </select>
                <p id="comparison-metric-empty" class="muted" hidden>No recorded values for this statistic.</p>
                <div class="chart-area" id="comparison-bar-area"><canvas id="comparison-bar" role="img" aria-label="Selected statistic for both players"></canvas></div>
            </div>
            <div>
                <h3>Gameweek points</h3>
                <p class="muted">Gaps indicate unavailable records.</p>
                <p id="comparison-history-empty" class="muted" hidden>No recorded gameweek points.</p>
                <div class="chart-area" id="comparison-line-area"><canvas id="comparison-line" role="img" aria-label="Gameweek points for both players"></canvas></div>
            </div>
        </div>
    </section>
    <section>
        <h2>Gameweek performance</h2>
        <p class="muted">Recorded fixture totals by completed gameweek.</p>
        <div class="table-wrapper">
            <table class="data-table">
                <thead><tr><th scope="col">GW</th><th scope="col" id="first-points-heading"></th><th scope="col" id="second-points-heading"></th><th scope="col" id="first-minutes-heading"></th><th scope="col" id="second-minutes-heading"></th></tr></thead>
                <tbody id="comparison-history-rows"></tbody>
            </table>
        </div>
        <p id="comparison-history-note" class="muted" hidden>No completed gameweeks available.</p>
    </section>
</div>
<noscript>JavaScript is required to compare players.</noscript>
<?php renderPageEnd(); ?>

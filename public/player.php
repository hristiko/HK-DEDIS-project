<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Views/layout.php';
requireAuthenticatedPage();
$config = require __DIR__ . '/../config/app.php';
renderPageStart('Player profile', 'players', [
    'https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js',
    '/assets/js/player.js'
]);
?>
<p><a href="/players.php">&larr; Back to Player Explorer</a></p>
<?php if ($config['active_season'] === 'DEMO'): ?>
    <p class="notice">Development mode: synthetic demonstration data, snapshot dated 21 November 2026.</p>
<?php endif; ?>
<h1 id="profile-name">Player profile</h1>
<p id="profile-status" role="status" class="muted">Loading player information...</p>
<div id="player-profile" hidden>
    <section>
        <h2>Player information</h2>
        <dl class="profile-details">
            <div><dt>Full name</dt><dd id="profile-full-name"></dd></div>
            <div><dt>Club</dt><dd id="profile-club"></dd></div>
            <div><dt>Position</dt><dd id="profile-position"></dd></div>
            <div><dt>Latest stored price</dt><dd id="profile-price"></dd></div>
            <div><dt>Season</dt><dd id="profile-season"></dd></div>
        </dl>
    </section>
    <section>
        <h2>Season statistics</h2>
        <dl class="profile-details">
            <div><dt>Total points</dt><dd id="profile-points"></dd></div>
            <div><dt>Minutes played</dt><dd id="profile-minutes"></dd></div>
            <div><dt>Goals</dt><dd id="profile-goals"></dd></div>
            <div><dt>Assists</dt><dd id="profile-assists"></dd></div>
            <div><dt>Clean sheets</dt><dd id="profile-clean-sheets"></dd></div>
            <div><dt>Bonus points</dt><dd id="profile-bonus"></dd></div>
        </dl>
    </section>
    <p id="history-status" class="muted" role="status">Loading historical information...</p>
    <div id="profile-history" hidden>
        <section>
            <h2>Performance charts</h2>
            <p class="muted">Completed, checked gameweeks only. Gaps indicate unavailable recorded values. Cumulative points sum known records; they may differ from the season total if history is incomplete.</p>
            <p id="chart-status" class="muted" role="status" hidden></p>
            <div class="profile-charts" id="performance-charts">
                <div><h3>Gameweek points</h3><div class="chart-area"><canvas id="points-chart" role="img" aria-label="Points per gameweek"></canvas></div></div>
                <div><h3>Cumulative recorded points</h3><div class="chart-area"><canvas id="cumulative-chart" role="img" aria-label="Cumulative recorded points"></canvas></div></div>
                <div><h3>Minutes played</h3><div class="chart-area"><canvas id="minutes-chart" role="img" aria-label="Minutes per gameweek"></canvas></div></div>
                <div><h3>Price observations</h3><div class="chart-area"><canvas id="price-chart" role="img" aria-label="Historical observed prices"></canvas></div></div>
            </div>
        </section>
        <section>
            <h2>Gameweek history</h2>
            <p class="muted">Multiple recorded fixtures in a gameweek are combined. A dash means no recorded value. Confirmed blanks are labelled for the fixed demo roster; other missing records do not establish zero points.</p>
            <p id="gameweek-empty" class="muted" hidden>No completed gameweeks available.</p>
            <div class="table-wrapper" id="gameweek-table" hidden>
                <table class="data-table">
                    <thead><tr><th>GW</th><th>Recorded fixtures</th><th>Points</th><th>Minutes</th><th>Goals</th><th>Assists</th><th>Clean sheets</th><th>Bonus</th></tr></thead>
                    <tbody id="gameweek-rows"></tbody>
                </table>
            </div>
        </section>
        <section>
            <h2>Price history</h2>
            <p class="muted">Recorded observation dates only, not reconstructed daily prices.</p>
            <p id="price-empty" class="muted" hidden>No price observations available.</p>
            <div class="table-wrapper" id="price-table" hidden>
                <table class="data-table"><thead><tr><th>Observed on</th><th>Price</th></tr></thead><tbody id="price-rows"></tbody></table>
            </div>
        </section>
        <section>
            <h2>Upcoming fixtures</h2>
            <p class="muted">Unfinished fixtures of the player's current club in the latest stored snapshot. Kick-off times are in UTC. These do not guarantee that the player will appear.</p>
            <p id="fixture-empty" class="muted" hidden>No unfinished fixtures available.</p>
            <div class="table-wrapper" id="fixture-table" hidden>
                <table class="data-table"><thead><tr><th>GW</th><th>Opponent</th><th>Venue</th><th>Kick-off (UTC)</th></tr></thead><tbody id="fixture-rows"></tbody></table>
            </div>
        </section>
    </div>
</div>
<noscript>JavaScript is required to retrieve player information.</noscript>
<?php renderPageEnd(); ?>

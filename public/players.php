<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Views/layout.php';
requireAuthenticatedPage();
$config = require __DIR__ . '/../config/app.php';
renderPageStart('Player Explorer', 'players', ['/assets/js/players.js']);
?>
<h1>Player Explorer</h1>
<p class="muted">Browse, filter and sort players from the active season.</p>
<?php if ($config['active_season'] === 'DEMO'): ?>
    <p class="notice">Development mode: synthetic demonstration data.</p>
<?php endif; ?>
<section>
    <form id="player-filters" class="filter-grid">
        <label>Player name
            <input type="search" name="name" maxlength="100" placeholder="Search by name">
        </label>
        <label>Club
            <select name="club" id="club-filter"><option value="">All clubs</option></select>
        </label>
        <label>Position
            <select name="position">
                <option value="">All positions</option>
                <option value="GK">Goalkeeper</option>
                <option value="DEF">Defender</option>
                <option value="MID">Midfielder</option>
                <option value="FWD">Forward</option>
            </select>
        </label>
        <label>Minimum price (£m)
            <input type="number" name="min_price" min="0" max="999.9" step="0.1" placeholder="Any">
        </label>
        <label>Maximum price (£m)
            <input type="number" name="max_price" min="0" max="999.9" step="0.1" placeholder="Any">
        </label>
        <label>Sort by
            <select name="sort">
                <option value="points">Total points</option>
                <option value="minutes">Minutes</option>
                <option value="goals">Goals</option>
                <option value="assists">Assists</option>
                <option value="clean_sheets">Clean sheets</option>
                <option value="bonus">Bonus points</option>
                <option value="price">Price</option>
                <option value="name">Name</option>
            </select>
        </label>
        <label>Order
            <select name="direction">
                <option value="desc">Descending</option>
                <option value="asc">Ascending</option>
            </select>
        </label>
        <div class="filter-actions">
            <button type="submit">Apply filters</button>
            <button type="button" class="secondary-button" id="reset-filters">Reset</button>
        </div>
    </form>
</section>
<section>
    <h2>Players</h2>
    <p id="players-status" role="status" class="muted">Loading players...</p>
    <div id="players-table" class="table-wrapper" hidden>
        <table class="data-table">
            <thead><tr>
                <th scope="col">Player</th><th scope="col">Club</th>
                <th scope="col">Position</th><th scope="col">Price</th>
                <th scope="col">Points</th><th scope="col">Minutes</th>
                <th scope="col">Goals</th><th scope="col">Assists</th>
                <th scope="col">Clean sheets</th><th scope="col">Bonus</th>
            </tr></thead>
            <tbody id="player-rows"></tbody>
        </table>
    </div>
    <div class="pagination" id="player-pagination" hidden>
        <button type="button" id="previous-page">Previous</button>
        <span id="page-info"></span>
        <button type="button" id="next-page">Next</button>
    </div>
    <noscript>JavaScript is required to retrieve player records.</noscript>
</section>
<?php renderPageEnd(); ?>

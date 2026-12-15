<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Views/layout.php';
requireAuthenticatedPage();
$config = require __DIR__ . '/../config/app.php';
renderPageStart('Squad Builder', 'squads', ['/assets/js/squads.js']);
?>
<h1>Squad Builder</h1>
<p>Create, edit and save hypothetical squads. Prices use the latest stored player data.</p>
<?php if ($config['active_season'] === 'DEMO'): ?>
    <p class="notice">Development mode: synthetic demonstration data.</p>
<?php endif; ?>
<p id="squad-message" role="status">Loading squads...</p>
<div id="squad-editor" data-token="<?= escapeHtml(AuthSession::csrfToken()) ?>" hidden>
    <section>
        <h2>My squads</h2>
        <div class="squad-toolbar">
            <label>Saved squad <select id="saved-squads"></select></label>
            <button type="button" id="new-squad" class="secondary-button">New squad</button>
            <button type="button" id="delete-squad" class="secondary-button">Delete selected squad</button>
        </div>
        <ul id="saved-summary" class="squad-summary"></ul>
    </section>
    <section>
        <h2>Squad details</h2>
        <form id="squad-form">
            <div class="filter-grid">
                <label>Squad name <input id="squad-name" maxlength="100" required></label>
                <label>Budget (£m) <input id="squad-budget" type="number" min="0.1" max="999.9" step="0.1" required></label>
            </div>
            <div class="stats-grid squad-stats">
                <div><span>Players selected</span><strong id="squad-count">0 / 15</strong></div>
                <div><span>Current cost</span><strong id="squad-cost">£0.0m</strong></div>
                <div><span>Remaining budget</span><strong id="squad-remaining">£100.0m</strong></div>
            </div>
            <p id="squad-state" role="status"></p>
            <ul id="squad-errors" class="error-message"></ul>
            <div id="squad-positions" class="squad-positions"></div>
            <div class="squad-picker">
                <h3 id="picker-title">Add player</h3>
                <div class="filter-grid">
                    <label>Position <select id="picker-position">
                        <option value="">All positions</option>
                        <option value="GK">Goalkeeper</option><option value="DEF">Defender</option>
                        <option value="MID">Midfielder</option><option value="FWD">Forward</option>
                    </select></label>
                    <label>Search name <input id="picker-search" type="search" placeholder="Player name"></label>
                    <label>Player <select id="picker-player"></select></label>
                </div>
                <div class="filter-actions">
                    <button id="add-player" type="button">Add player</button>
                    <button id="cancel-replace" type="button" class="secondary-button" hidden>Cancel replacement</button>
                </div>
            </div>
            <div class="filter-actions">
                <button id="save-squad" type="submit">Save squad</button>
                <span class="muted">Incomplete squads may be saved if all limits are respected.</span>
            </div>
        </form>
    </section>
</div>
<?php renderPageEnd(); ?>

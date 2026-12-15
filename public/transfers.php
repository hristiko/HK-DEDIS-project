<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Views/layout.php';
requireAuthenticatedPage();
renderPageStart('Transfer Assistant', 'transfers', ['/assets/js/transfers.js']);
?>
<h1>Transfer Assistant</h1>
<p>Select a saved hypothetical squad and a player to replace. Recommendations use current stored prices and historical statistics, not predictions.</p>
<p><a href="/squads.php">Manage squads in Squad Builder</a></p>
<section>
    <form id="transfer-form">
        <div class="filter-grid">
            <label>Saved squad <select id="transfer-squad" required><option value="">Select a squad</option></select></label>
            <label>Player to replace <select id="transfer-player" required><option value="">Select a player</option></select></label>
        </div>
        <button id="transfer-submit" type="submit" disabled>Find recommendations</button>
    </form>
    <p id="transfer-message" role="status">Loading squads...</p>
</section>
<section id="transfer-results" hidden>
    <h2>Recommended replacements</h2>
    <p id="transfer-count"></p>
    <div class="feature-grid" id="transfer-cards"></div>
    <p class="muted">The same player can win more than one criterion. Recent metrics require five known gameweeks; confirmed blanks in the fixed demo roster count as zero. Unknown values are excluded. Recommendations do not change your squad.</p>
</section>
<?php renderPageEnd(); ?>

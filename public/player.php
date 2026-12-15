<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Views/layout.php';
requireAuthenticatedPage();
$config = require __DIR__ . '/../config/app.php';
renderPageStart('Player profile', 'players', ['/assets/js/player.js']);
?>
<p><a href="/players.php">&larr; Back to Player Explorer</a></p>
<?php if ($config['active_season'] === 'DEMO'): ?>
    <p class="notice">Development mode: synthetic demonstration data.</p>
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
    <section>
        <h2>Gameweek history and upcoming fixtures</h2>
        <p class="muted">Gameweek records, fixtures and performance charts will be added in Version 0.2.</p>
    </section>
</div>
<noscript>JavaScript is required to retrieve player information.</noscript>
<?php renderPageEnd(); ?>

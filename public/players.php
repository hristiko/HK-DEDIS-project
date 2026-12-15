<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Views/layout.php';
requireAuthenticatedPage();
renderPageStart('Player Explorer', 'players');
?>
<h1>Player Explorer</h1>
<section>
    <p>Player search, filtering and sorting are in development.</p>
    <a href="/">Return to dashboard</a>
</section>
<?php renderPageEnd(); ?>

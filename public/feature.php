<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Views/layout.php';
requireAuthenticatedPage();

$features = [
    'transfers' => 'Transfer Assistant'
];
$view = $_GET['view'] ?? '';
if ($view === 'transfers') {
    header('Location: /transfers.php');
    exit;
}
if ($view === 'comparison') {
    header('Location: /comparison.php');
    exit;
}
if ($view === 'squads') {
    header('Location: /squads.php');
    exit;
}
if (!is_string($view) || !isset($features[$view])) {
    http_response_code(404);
    renderPageStart('Page not found');
    echo '<h1>Page not found</h1><p><a href="/">Return to dashboard</a></p>';
    renderPageEnd();
    exit;
}
renderPageStart($features[$view], $view);
?>
<h1><?= escapeHtml($features[$view]) ?></h1>
<section>
    <p>This feature is in development.</p>
    <a href="/">Return to dashboard</a>
</section>
<?php renderPageEnd(); ?>

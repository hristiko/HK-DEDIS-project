<?php

$liveSeason = '2026/27';
$demo = getenv('FPL_MODE') === 'demo';

return [
    'name' => 'FPL Insight',
    'active_season' => $demo ? 'DEMO' : $liveSeason,
    'allow_live_squad_import' => getenv('FPL_LIVE_AUTHORIZED') === '1',
    'live_season' => $liveSeason
];

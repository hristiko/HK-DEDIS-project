
<?php

header('Content-Type: application/json');

$response = [
    'status' => 'ok',
    'message' => 'PHP backend is running'
];

echo json_encode($response);

<?php declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    respond(405, [
        'status' => 'error',
        'message' => 'Method not allowed.'
    ]);
}

try {
    require_once __DIR__ . '/../../src/bootstrap.php';

    AuthSession::start();

    $input = json_decode(
        file_get_contents('php://input'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($input)) {
        respond(400, [
            'status' => 'error',
            'message' => 'Invalid request.'
        ]);
    }

    $action = $input['action'] ?? '';
    $token = $input['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !AuthSession::verifyCsrfToken($token)
    ) {
        respond(403, [
            'status' => 'error',
            'message' => 'Invalid request token. Reload the page.'
        ]);
    }

    if ($action === 'logout') {
        AuthSession::logout();

        respond(200, [
            'status' => 'ok',
            'message' => 'Logout successful.'
        ]);
    }

    if (!in_array($action, ['register', 'login'], true)) {
        respond(400, [
            'status' => 'error',
            'message' => 'Invalid authentication action.'
        ]);
    }

    if (AuthSession::isAuthenticated()) {
        respond(409, [
            'status' => 'error',
            'message' => 'You are already logged in.'
        ]);
    }

    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';

    if (!is_string($email) || !is_string($password)) {
        respond(400, [
            'status' => 'error',
            'message' => 'Invalid credentials format.'
        ]);
    }

    $pdo = createDatabaseConnection();

    $repository = new UserRepository($pdo);
    $service = new AuthService($repository);

    if ($action === 'register') {
        $created = $service->register($email, $password);

        if (!$created) {
            respond(409, [
                'status' => 'error',
                'message' => 'Email address is already registered.'
            ]);
        }

        respond(201, [
            'status' => 'ok',
            'message' => 'Registration successful.'
        ]);
    }

    if ($action === 'login') {
        $user = $service->authenticate($email, $password);

        if ($user === null) {
            respond(401, [
                'status' => 'error',
                'message' => 'Invalid email or password.'
            ]);
        }

        AuthSession::login($user);

        respond(200, [
            'status' => 'ok',
            'message' => 'Login successful.',
            'user' => $user
        ]);
    }

} catch (InvalidArgumentException $exception) {
    respond(422, [
        'status' => 'error',
        'message' => $exception->getMessage()
    ]);

} catch (JsonException $exception) {
    respond(400, [
        'status' => 'error',
        'message' => 'Invalid JSON request.'
    ]);

} catch (Throwable $exception) {
    error_log($exception->getMessage());

    respond(500, [
        'status' => 'error',
        'message' => 'Authentication operation failed.'
    ]);
}

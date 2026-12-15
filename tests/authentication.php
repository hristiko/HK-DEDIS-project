<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

// Run on the local development database. The temporary users are rolled back.
$pdo = null;
$messages = [];
$exitCode = 0;

function check(bool $condition, string $message): void
{
    global $messages;
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $messages[] = "OK: $message";
}

try {
    $pdo = createDatabaseConnection();
    $repository = new UserRepository($pdo);
    $service = new AuthService($repository);
    $pdo->beginTransaction();

    $suffix = bin2hex(random_bytes(8));
    $email = "auth-$suffix@example.test";
    $secondEmail = "auth-second-$suffix@example.test";
    $password = 'LocalExamplePassword123!';

    check($service->register($email, $password), 'Register account');
    check($service->register($secondEmail, $password), 'Register second account');
    check(!$service->register($email, $password), 'Duplicate email rejected');

    $first = $repository->findByEmail($email);
    $second = $repository->findByEmail($secondEmail);
    check($first !== null && $second !== null, 'Accounts stored');
    check($first['password_hash'] !== $password, 'Password is not stored in plaintext');
    check($first['password_hash'] !== $second['password_hash'], 'Separate salted hashes');

    $user = $service->authenticate(strtoupper($email), $password);
    check($user !== null && $user['id'] === (int) $first['id'], 'Correct credentials accepted');
    check(!array_key_exists('password_hash', $user), 'Hash is not returned on login');
    check($service->authenticate($email, 'incorrect-password') === null, 'Incorrect password rejected');
    check($service->authenticate("unknown-$suffix@example.test", $password) === null, 'Unknown account rejected');

    foreach ([['not-an-email', $password], [$email, 'short']] as [$invalidEmail, $invalidPassword]) {
        $rejected = false;
        try {
            $service->register($invalidEmail, $invalidPassword);
        } catch (InvalidArgumentException $exception) {
            $rejected = true;
        }
        check($rejected, 'Invalid registration rejected');
    }

    // No output has been sent yet, so PHP can start and regenerate the session.
    AuthSession::start();
    check(!AuthSession::isAuthenticated(), 'New session is anonymous');
    $oldId = session_id();
    $oldToken = AuthSession::csrfToken();
    check(AuthSession::verifyCsrfToken($oldToken), 'Session token accepted');
    check(!AuthSession::verifyCsrfToken('incorrect'), 'Incorrect token rejected');
    AuthSession::login($user);
    check(session_id() !== $oldId, 'Session ID changed after login');
    check(AuthSession::user() === $user, 'Authenticated identity stored');
    check(!AuthSession::verifyCsrfToken($oldToken), 'Old token invalidated');
    AuthSession::logout();
    check(!AuthSession::isAuthenticated(), 'Logout clears authentication');
    $messages[] = 'Authentication checks passed.';
} catch (Throwable $exception) {
    $messages[] = 'Failed: ' . $exception->getMessage();
    $exitCode = 1;
} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        session_destroy();
    }
    if ($pdo !== null && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo implode(PHP_EOL, $messages) . PHP_EOL;
exit($exitCode);

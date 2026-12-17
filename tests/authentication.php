<?php
declare(strict_types=1);

use App\Services\AuthService;

require_once __DIR__ . '/bootstrap.php';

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
    $pdo = table('Users')->getConnection();
    $repository = table('Users');
    $service = new AuthService($repository);
    $pdo->begin();

    $suffix = bin2hex(random_bytes(8));
    $email = "auth-$suffix@example.test";
    $secondEmail = "auth-second-$suffix@example.test";
    $password = 'LocalExamplePassword123!';

    check($service->register($email, $password), 'Register account');
    check($service->register($secondEmail, $password), 'Register second account');
    check(!$service->register($email, $password), 'Duplicate email rejected');

    $first = $repository->lookupEmail($email);
    $second = $repository->lookupEmail($secondEmail);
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

    $messages[] = 'Authentication checks passed.';
} catch (Throwable $exception) {
    $messages[] = 'Failed: ' . $exception->getMessage();
    $exitCode = 1;
} finally {
    if ($pdo !== null && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo implode(PHP_EOL, $messages) . PHP_EOL;
exit($exitCode);

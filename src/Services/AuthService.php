<?php
declare(strict_types=1);
namespace App\Services;

use App\Model\Table\UsersTable;
use InvalidArgumentException;
use RuntimeException;
class AuthService
{
    private UsersTable $repository;

    public function __construct(UsersTable $repository)
    {
        $this->repository = $repository;
    }

    public function register(
        string $email,
        string $password
    ): bool {
        $email = strtolower(trim($email));

        if (
            strlen($email) > 254 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            throw new InvalidArgumentException(
                'Please enter a valid email address.'
            );
        }

        if (
            strlen($password) < 12 ||
            strlen($password) > 72 ||
            strpos($password, "\0") !== false
        ) {
            throw new InvalidArgumentException(
                'Password must be between 12 and 72 bytes.'
            );
        }

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        if ($passwordHash === false) {
            throw new RuntimeException(
                'Password hashing failed.'
            );
        }

        return $this->repository->createAccount(
            $email,
            $passwordHash
        );
    }

    public function authenticate(
        string $email,
        string $password
    ): ?array {
        $email = strtolower(trim($email));

        if (
            $password === '' ||
            strlen($password) > 72 ||
            strpos($password, "\0") !== false
        ) {
            return null;
        }

        $user = $this->repository->lookupEmail($email);

        if ($user === null) {
            return null;
        }

        if (!password_verify(
            $password,
            $user['password_hash']
        )) {
            return null;
        }

        return [
            'id' => (int) $user['id'],
            'email' => $user['email']
        ];
    }
}

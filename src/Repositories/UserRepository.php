<?php declare(strict_types=1);

class UserRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, email, password_hash
             FROM users
             WHERE email = :email'
        );

        $statement->execute([
            'email' => $email
        ]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    public function create(
        string $email,
        string $passwordHash
    ): bool {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash)
             VALUES (:email, :password_hash)'
        );

        try {
            return $statement->execute([
                'email' => $email,
                'password_hash' => $passwordHash
            ]);

        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return false;
            }

            throw $exception;
        }
    }
}
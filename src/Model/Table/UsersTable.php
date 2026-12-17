<?php
declare(strict_types=1);
namespace App\Model\Table;

use Cake\ORM\Table;
class UsersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->hasMany('Squads');
    }

    public function lookupEmail(string $email): ?array
    {
        return $this->find()->select(['id', 'email', 'password_hash'])
            ->where(['email' => $email])->disableHydration()->first();
    }

    public function createAccount(string $email, string $hash): bool
    {
        if ($this->exists(['email' => $email])) return false;
        $user = $this->newEmptyEntity();
        $user->email = $email;
        $user->password_hash = $hash;
        try {
            $this->saveOrFail($user);
        } catch (\Cake\Database\Exception\QueryException $error) {
            if ($this->exists(['email' => $email])) return false;
            throw $error;
        }
        return true;
    }
}

<?php
declare(strict_types=1);
namespace App\Model\Table;

use Cake\ORM\Table;
class SquadPlayersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setPrimaryKey(['squad_id', 'player_id']);
    }
}

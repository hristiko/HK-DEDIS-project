<?php
declare(strict_types=1);
namespace App\Model\Table;

use Cake\ORM\Table;
class PlayerPriceHistoryTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setPrimaryKey(['player_id', 'observed_on']);
    }
}

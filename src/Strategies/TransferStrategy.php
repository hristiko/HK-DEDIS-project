<?php
declare(strict_types=1);
namespace App\Strategies;



interface TransferStrategy
{
    public function key(): string;
    public function score(array $player): ?float;
}


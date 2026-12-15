<?php
declare(strict_types=1);

interface TransferStrategy
{
    public function key(): string;
    public function score(array $player): ?float;
}

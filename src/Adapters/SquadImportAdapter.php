<?php
declare(strict_types=1);
namespace App\Adapters;



interface SquadImportAdapter
{
    public function retrieve(int $managerId): array;
}


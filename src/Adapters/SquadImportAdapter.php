<?php
declare(strict_types=1);

interface SquadImportAdapter
{
    public function retrieve(int $managerId): array;
}

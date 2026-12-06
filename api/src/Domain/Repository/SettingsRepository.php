<?php
declare(strict_types=1);
namespace app\src\Domain\Repository;

interface SettingsRepository {
    public function get(): array;
}

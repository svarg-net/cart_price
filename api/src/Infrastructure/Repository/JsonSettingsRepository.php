<?php
declare(strict_types=1);

namespace app\src\Infrastructure\Repository;


use app\src\Domain\Repository\SettingsRepository;

final class JsonSettingsRepository implements SettingsRepository
{
    private array $settings;

    public function __construct(string $jsonFile)
    {
        $this->settings = json_decode(file_get_contents($jsonFile), true, 512, JSON_THROW_ON_ERROR);
    }

    public function get(): array
    {
        return $this->settings;
    }
}

<?php
declare(strict_types=1);

namespace app\src\Infrastructure\Repository;

use app\src\Domain\Entity\Category;
use app\src\Domain\Repository\CategoryRepository;
use DateTimeImmutable;
use DateTimeZone;

final class JsonCategoryRepository implements CategoryRepository
{
    /** @var array<int, Category> */
    private array $categories = [];

    public function __construct(string $jsonFile)
    {
        $tz = new DateTimeZone('Europe/Moscow');
        $data = json_decode(file_get_contents($jsonFile), true, 512, JSON_THROW_ON_ERROR);

        foreach ($data as $row) {
            $this->categories[$row['id']] = new Category(
                id: $row['id'],
                parentId: $row['parent_id'],
                isHidden: (bool) $row['is_hidden'],
                discountPercent: isset($row['discount_percent']) ? (float) $row['discount_percent'] : null,
                discountFrom: !empty($row['discount_from']) ? new DateTimeImmutable($row['discount_from'], $tz) : null,
                discountTo: !empty($row['discount_to']) ? new DateTimeImmutable($row['discount_to'], $tz) : null,
            );
        }
    }

    public function find(int $id): ?Category
    {
        return $this->categories[$id] ?? null;
    }

    public function all(): array
    {
        return $this->categories;
    }
}

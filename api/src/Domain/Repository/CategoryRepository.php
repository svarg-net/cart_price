<?php
declare(strict_types=1);
namespace app\src\Domain\Repository;


use app\src\Domain\Entity\Category;

interface CategoryRepository {
    public function find(int $id): ?Category;
    public function all(): array;
}

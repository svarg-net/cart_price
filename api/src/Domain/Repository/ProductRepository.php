<?php
declare(strict_types=1);

namespace app\src\Domain\Repository;


use app\src\Domain\Entity\Product;

interface ProductRepository
{
    public function find(int $id): ?Product;

    public function all(): array;
}

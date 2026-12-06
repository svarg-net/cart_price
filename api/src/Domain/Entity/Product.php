<?php
declare(strict_types=1);
namespace app\src\Domain\Entity;


use app\src\Domain\ValueObject\Money;

final readonly class Product {
    public function __construct(
        public int $id,
        public string $name,
        public Money $price,
        public array $categoryIds,
        public int $legalEntityId,
    ) {}
}

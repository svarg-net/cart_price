<?php
declare(strict_types=1);
namespace app\src\Domain\Entity;

final readonly class Category {
    public function __construct(
        public int $id,
        public ?int $parentId,
        public bool $isHidden,
        public ?float $discountPercent,
    ) {}
}

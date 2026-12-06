<?php
declare(strict_types=1);

namespace app\src\Domain\Entity;

use DateTimeImmutable;

final readonly class Category
{
    public function __construct(
        public int $id,
        public ?int $parentId,
        public bool $isHidden,
        public ?float $discountPercent = null,
        public ?DateTimeImmutable $discountFrom = null,
        public ?DateTimeImmutable $discountTo = null,
    ) {}

    public function hasActiveDiscount(DateTimeImmutable $at): bool
    {
        if ($this->isHidden || $this->discountPercent === null || $this->discountPercent <= 0) {
            return false;
        }

        if ($this->discountFrom !== null && $at < $this->discountFrom) {
            return false;
        }

        if ($this->discountTo !== null && $at > $this->discountTo) {
            return false;
        }

        return true;
    }
}

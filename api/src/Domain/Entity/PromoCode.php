<?php
declare(strict_types=1);

namespace app\src\Domain\Entity;

use app\src\Domain\ValueObject\Money;
use app\src\Domain\ValueObject\Percent;
use DateTimeImmutable;

final readonly class PromoCode
{
    public function __construct(
        public string $code,
        public Percent $discountPercent,
        public ?DateTimeImmutable $validFrom = null,
        public ?DateTimeImmutable $validTo = null,
        public ?Money $minOrderAmount = null,
    ) {}

    public function isValidAt(DateTimeImmutable $at): bool
    {
        if ($this->validFrom !== null && $at < $this->validFrom) {
            return false;
        }
        if ($this->validTo !== null && $at > $this->validTo) {
            return false;
        }
        return true;
    }

    public function satisfiesMinAmount(Money $cartSubtotal): bool
    {
        if ($this->minOrderAmount === null) {
            return true;
        }
        return $cartSubtotal->rubles >= $this->minOrderAmount->rubles;
    }
}

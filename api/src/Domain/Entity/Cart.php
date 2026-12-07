<?php
declare(strict_types=1);

namespace app\src\Domain\Entity;

final readonly class Cart
{
    /** @param CartItem[] $items */
    public function __construct(
        public array   $items,
        public bool    $isRegistered = false,
        public ?string $promoCode = null,
    )
    {
    }
}

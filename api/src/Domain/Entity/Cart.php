<?php
declare(strict_types=1);

namespace app\src\Domain\Entity;

use app\src\Domain\Enum\DeliveryType;

final readonly class Cart
{
    /** @param CartItem[] $items */
    public function __construct(
        public array        $items,
        public bool         $isRegistered = false,
        public ?string      $promoCode = null,
        public DeliveryType $deliveryType = DeliveryType::Standard,
    )
    {
    }
}

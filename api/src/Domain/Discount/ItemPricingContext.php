<?php
declare(strict_types=1);

namespace app\src\Domain\Discount;

use app\src\Domain\Entity\Cart;
use app\src\Domain\Entity\CartItem;
use app\src\Domain\Entity\PromoCode;
use app\src\Domain\ValueObject\Money;
use app\src\Domain\ValueObject\Percent;
use DateTimeImmutable;

final class ItemPricingContext
{
    public Money $currentUnitPrice;

    /** @var string[] */
    public array $appliedDiscounts = [];

    public function __construct(
        public readonly CartItem $item,
        public readonly Cart $cart,
        public readonly DateTimeImmutable $at,
        public readonly ?PromoCode $promoCode = null,
    ) {
        $this->currentUnitPrice = $item->product->price;
    }

    public function applyPercentDiscount(Percent $percent, string $label): void
    {
        if ($percent->value <= 0) {
            return;
        }

        $this->currentUnitPrice = $this->currentUnitPrice->applyDiscount($percent);
        $this->appliedDiscounts[] = $label;
    }
}

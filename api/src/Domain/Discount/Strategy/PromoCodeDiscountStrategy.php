<?php
declare(strict_types=1);

namespace app\src\Domain\Discount\Strategy;

use app\src\Domain\Discount\DiscountStrategyInterface;
use app\src\Domain\Discount\ItemPricingContext;

final readonly class PromoCodeDiscountStrategy implements DiscountStrategyInterface
{
    public function apply(ItemPricingContext $context): void
    {
        if ($context->promoCode === null) {
            return;
        }

        $percent = $context->promoCode->discountPercent;
        $context->applyPercentDiscount($percent, "promo:{$percent->value}%");
    }
}

<?php
declare(strict_types=1);

namespace app\src\Domain\Discount\Strategy;

use app\src\Domain\Discount\DiscountStrategyInterface;
use app\src\Domain\Discount\ItemPricingContext;
use app\src\Domain\ValueObject\Percent;

final readonly class RegisteredCustomerDiscountStrategy implements DiscountStrategyInterface
{
    public function __construct(
        private Percent $discountPercent = new Percent(5.0),
    ) {}

    public function apply(ItemPricingContext $context): void
    {
        if (!$context->cart->isRegistered) {
            return;
        }

        $context->applyPercentDiscount($this->discountPercent, "registered:{$this->discountPercent->value}%");
    }
}

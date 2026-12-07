<?php
declare(strict_types=1);

namespace app\src\Domain\Discount;

interface DiscountStrategyInterface
{
    public function apply(ItemPricingContext $context): void;
}

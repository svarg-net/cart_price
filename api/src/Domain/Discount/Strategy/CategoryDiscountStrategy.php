<?php
declare(strict_types=1);

namespace app\src\Domain\Discount\Strategy;

use app\src\Domain\Discount\DiscountStrategyInterface;
use app\src\Domain\Discount\ItemPricingContext;
use app\src\Domain\Service\CategoryDiscountResolver;

final readonly class CategoryDiscountStrategy implements DiscountStrategyInterface
{
    public function __construct(
        private CategoryDiscountResolver $resolver,
    ) {}

    public function apply(ItemPricingContext $context): void
    {
        $discount = $this->resolver->resolveForProduct($context->item->product, $context->at);
        $context->applyPercentDiscount($discount, "category:{$discount->value}%");
    }
}

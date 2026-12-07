<?php
declare(strict_types=1);

namespace app\src\Domain\Discount;

final readonly class DiscountPipeline
{
    /** @param iterable<DiscountStrategyInterface> $strategies */
    public function __construct(
        private iterable $strategies,
    ) {}

    public function process(ItemPricingContext $context): ItemPricingContext
    {
        foreach ($this->strategies as $strategy) {
            $strategy->apply($context);
        }

        return $context;
    }
}

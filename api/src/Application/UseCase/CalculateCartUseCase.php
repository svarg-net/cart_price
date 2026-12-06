<?php
declare(strict_types=1);

namespace app\src\Application\UseCase;

use app\src\Application\DTO\CartCalculationResult;
use app\src\Domain\Entity\Cart;
use app\src\Domain\Service\CategoryDiscountResolver;
use app\src\Domain\ValueObject\Percent;
use DateTimeImmutable;
use DateTimeZone;

final readonly class CalculateCartUseCase
{
    private const REGISTERED_DISCOUNT_PERCENT = 5.0;

    public function __construct(
        private CategoryDiscountResolver $categoryDiscountResolver,
    ) {}

    public function execute(Cart $cart, ?DateTimeImmutable $now = null): CartCalculationResult
    {
        $now ??= new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow'));
        $registeredDiscount = new Percent(self::REGISTERED_DISCOUNT_PERCENT);

        $lines = [];
        $subtotal = 0;

        foreach ($cart->items as $item) {
            $product = $item->product;
            $basePrice = $product->price;
            $unitPrice = $basePrice;
            $appliedDiscounts = [];

            // 1. Скидка по категориям (максимальная из активных)
            $categoryDiscount = $this->categoryDiscountResolver->resolveForProduct($product, $now);
            if ($categoryDiscount->value > 0) {
                $unitPrice = $unitPrice->applyDiscount($categoryDiscount);
                $appliedDiscounts[] = "category:{$categoryDiscount->value}%";
            }

            // 2. Скидка зарегистрированного покупателя (5% каскадом)
            if ($cart->isRegistered) {
                $unitPrice = $unitPrice->applyDiscount($registeredDiscount);
                $appliedDiscounts[] = 'registered:5%';
            }

            $lineTotal = $unitPrice->multiply($item->quantity);

            $lines[] = [
                'product_id'        => $product->id,
                'name'              => $product->name,
                'quantity'          => $item->quantity,
                'base_price'        => $basePrice->rubles,
                'final_unit_price'  => $unitPrice->rubles,
                'total'             => $lineTotal->rubles,
                'applied_discounts' => $appliedDiscounts,
            ];

            $subtotal += $lineTotal->rubles;
        }

        return new CartCalculationResult(lines: $lines, subtotal: $subtotal);
    }
}

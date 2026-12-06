<?php
declare(strict_types=1);
namespace app\src\Application\UseCase;


use app\src\Application\DTO\CartCalculationResult;
use app\src\Domain\Entity\Cart;
use app\src\Domain\Repository\CategoryRepository;
use app\src\Domain\Repository\ProductRepository;
use app\src\Domain\Repository\SettingsRepository;

final class CalculateCartUseCase {
    public function __construct(
        private ProductRepository $products,
        private CategoryRepository $categories,
        private SettingsRepository $settings,
    ) {}

    public function execute(Cart $cart): CartCalculationResult {
        $lines = [];
        $subtotal = 0;

        foreach ($cart->items as $item) {
            $product = $item->product;
            $price = $product->price;

            // Для незарегистрированного пользователя — базовая цена
            // (скидки добавим на следующих этапах)

            $lineTotal = $price->multiply($item->quantity);

            $lines[] = [
                'product_id' => $product->id,
                'name'       => $product->name,
                'quantity'   => $item->quantity,
                'base_price' => $price->rubles,
                'total'      => $lineTotal->rubles,
            ];

            $subtotal += $lineTotal->rubles;
        }

        return new CartCalculationResult(lines: $lines, subtotal: $subtotal);
    }
}

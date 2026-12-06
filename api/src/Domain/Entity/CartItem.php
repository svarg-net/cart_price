<?php
declare(strict_types=1);
namespace app\src\Domain\Entity;

final readonly class CartItem {
    public function __construct(
        public Product $product,
        public int $quantity,
    ) {}
}

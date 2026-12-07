<?php
declare(strict_types=1);

namespace app\src\Application\DTO;

final readonly class CartCalculationResult
{
    public function __construct(
        public array  $lines,
        public int    $subtotal,
        public array  $delivery,
        public int    $total,
        public array  $payments,
        public ?array $promo = null,
        public bool   $hasGift = false,
    )
    {
    }
}

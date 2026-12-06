<?php
declare(strict_types=1);
namespace app\src\Domain\ValueObject;

final readonly class Percent {
    public function __construct(public float $value) {
        if ($value < 0 || $value > 100) {
            throw new \InvalidArgumentException("Percent $value out of range [0, 100]");
        }
    }

    public function asMultiplier(): float {
        return 1 - $this->value / 100;
    }
}

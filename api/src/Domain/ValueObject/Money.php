<?php
declare(strict_types=1);
namespace app\src\Domain\ValueObject;

final readonly class Money {
    public function __construct(public int $rubles) {
        if ($rubles < 0) {
            throw new \InvalidArgumentException('Money cannot be negative');
        }
    }

    public static function fromFloat(float $value): self {
        return new self((int) round($value, 0, PHP_ROUND_HALF_UP));
    }

    public function multiply(float $factor): self {
        return self::fromFloat($this->rubles * $factor);
    }

    public function add(self $other): self {
        return new self($this->rubles + $other->rubles);
    }

    public function applyDiscount(Percent $percent): self
    {
        return $this->multiply($percent->asMultiplier());
    }

}

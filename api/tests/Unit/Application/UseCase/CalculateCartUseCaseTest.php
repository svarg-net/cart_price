<?php
declare(strict_types=1);

namespace tests\Unit\Application\UseCase;

use app\src\Application\UseCase\CalculateCartUseCase;
use app\src\Domain\Entity\Cart;
use app\src\Domain\Entity\CartItem;
use app\src\Domain\Entity\Category;
use app\src\Domain\Entity\Product;
use app\src\Domain\Repository\CategoryRepository;
use app\src\Domain\Service\CategoryDiscountResolver;
use app\src\Domain\ValueObject\Money;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class CalculateCartUseCaseTest extends TestCase
{
    public function testCalculatesCategoryAndRegisteredDiscounts(): void
    {
        $tz = new DateTimeZone('Europe/Moscow');
        $now = new DateTimeImmutable('2026-06-15 12:00:00', $tz);

        $repo = new class([
            1 => new Category(1, null, false, 10.0),
        ]) implements CategoryRepository {
            public function __construct(private array $items) {}
            public function find(int $id): ?Category { return $this->items[$id] ?? null; }
            public function all(): array { return $this->items; }
        };

        $useCase = new CalculateCartUseCase(new CategoryDiscountResolver($repo));
        $product = new Product(1, 'Whey Protein', new Money(3000), [1], 1);

        // 1. Незарегистрированный: 3000 - 10% = 2700 * 2 = 5400
        $guestCart = new Cart([new CartItem($product, 2)], isRegistered: false);
        $guestResult = $useCase->execute($guestCart, $now);
        self::assertSame(5400, $guestResult->subtotal);

        // 2. Зарегистрированный: 3000 - 10% = 2700 -> -5% = 2565 * 2 = 5130
        $regCart = new Cart([new CartItem($product, 2)], isRegistered: true);
        $regResult = $useCase->execute($regCart, $now);
        self::assertSame(5130, $regResult->subtotal);
        self::assertSame(['category:10%', 'registered:5%'], $regResult->lines[0]['applied_discounts']);
    }
}

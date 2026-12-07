<?php
declare(strict_types=1);

namespace tests\Unit\Application\UseCase;

use app\src\Application\UseCase\CalculateCartUseCase;
use app\src\Domain\Entity\Cart;
use app\src\Domain\Entity\CartItem;
use app\src\Domain\Entity\Category;
use app\src\Domain\Entity\Product;
use app\src\Domain\Entity\PromoCode;
use app\src\Domain\Repository\CategoryRepository;
use app\src\Domain\Repository\PromoCodeRepository;
use app\src\Domain\Service\CategoryDiscountResolver;
use app\src\Domain\ValueObject\Money;
use app\src\Domain\ValueObject\Percent;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class CalculateCartUseCaseTest extends TestCase
{
    private DateTimeZone $tz;
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->tz = new DateTimeZone('Europe/Moscow');
        $this->now = new DateTimeImmutable('2026-12-07 12:00:00', $this->tz);
    }

    public function testCalculatesCategoryAndRegisteredDiscounts(): void
    {
        $useCase = $this->createUseCase(
            categories: [1 => new Category(1, null, false, 10.0)],
            promos: [],
        );
        $product = new Product(1, 'Whey Protein', new Money(3000), [1], 1);

        // Незарегистрированный: 3000 - 10% = 2700 * 2 = 5400
        $guestResult = $useCase->execute(new Cart([new CartItem($product, 2)], isRegistered: false), $this->now);
        self::assertSame(5400, $guestResult->subtotal);

        // Зарегистрированный: 3000 - 10% = 2700 -> -5% = 2565 * 2 = 5130
        $regResult = $useCase->execute(new Cart([new CartItem($product, 2)], isRegistered: true), $this->now);
        self::assertSame(5130, $regResult->subtotal);
        self::assertSame(['category:10%', 'registered:5%'], $regResult->lines[0]['applied_discounts']);
    }

    public function testAppliesValidPromoCodeAndRejectsInvalidOnes(): void
    {
        $useCase = $this->createUseCase(
            categories: [],
            promos: [
                'WELCOME10' => new PromoCode('WELCOME10', new Percent(10.0)),
                'POWER15'   => new PromoCode('POWER15', new Percent(15.0), minOrderAmount: new Money(4000)),
                'EXPIRED'   => new PromoCode(
                    'EXPIRED',
                    new Percent(25.0),
                    validTo: new DateTimeImmutable('2026-11-30 23:59:59', $this->tz),
                ),
            ],
        );

        $product = new Product(1, 'BCAA', new Money(2000), [], 1);

        // 1. Активный промокод без порога (с учётом регистронезависимости и пробелов): 2000 - 10% = 1800
        $res1 = $useCase->execute(new Cart([new CartItem($product, 1)], promoCode: ' welcome10 '), $this->now);
        self::assertSame(1800, $res1->subtotal);
        self::assertTrue($res1->promo['applied']);
        self::assertSame(['promo:10%'], $res1->lines[0]['applied_discounts']);

        // 2. Промокод с порогом 4000 ₽ при корзине на 3800 ₽ (2000 * 2 - 5% рег. скидка = 3800 ₽) -> не применяется
        $res2 = $useCase->execute(
            new Cart([new CartItem($product, 2)], isRegistered: true, promoCode: 'POWER15'),
            $this->now,
        );
        self::assertSame(3800, $res2->subtotal);
        self::assertFalse($res2->promo['applied']);

        // 3. Тот же промокод, но сумма >= 4000 ₽ (без рег. скидки сумма 4000 ₽) -> применяется: 2000 - 15% = 1700 * 2 = 3400
        $res3 = $useCase->execute(
            new Cart([new CartItem($product, 2)], isRegistered: false, promoCode: 'POWER15'),
            $this->now,
        );
        self::assertSame(3400, $res3->subtotal);
        self::assertTrue($res3->promo['applied']);

        // 4. Просроченный промокод -> не применяется
        $res4 = $useCase->execute(new Cart([new CartItem($product, 1)], promoCode: 'EXPIRED'), $this->now);
        self::assertSame(2000, $res4->subtotal);
        self::assertFalse($res4->promo['applied']);
    }

    private function createUseCase(array $categories, array $promos): CalculateCartUseCase
    {
        $catRepo = new class($categories) implements CategoryRepository {
            public function __construct(private array $items) {}
            public function find(int $id): ?Category { return $this->items[$id] ?? null; }
            public function all(): array { return $this->items; }
        };

        $promoRepo = new class($promos) implements PromoCodeRepository {
            public function __construct(private array $items) {}
            public function findByCode(string $code): ?PromoCode { return $this->items[mb_strtoupper(trim($code))] ?? null; }
        };

        return new CalculateCartUseCase(new CategoryDiscountResolver($catRepo), $promoRepo);
    }
}

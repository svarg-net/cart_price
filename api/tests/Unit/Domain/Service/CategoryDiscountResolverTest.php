<?php
declare(strict_types=1);

namespace tests\unit\Domain\Service;

use app\src\Domain\Entity\Category;
use app\src\Domain\Entity\Product;
use app\src\Domain\Repository\CategoryRepository;
use app\src\Domain\Service\CategoryDiscountResolver;
use app\src\Domain\ValueObject\Money;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class CategoryDiscountResolverTest extends TestCase
{
    private DateTimeZone $tz;

    protected function setUp(): void
    {
        $this->tz = new DateTimeZone('Europe/Moscow');
    }

    public function testInheritsDiscountFromParentAndPicksMax(): void
    {
        $repo = $this->createRepo([
            new Category(1, null, false, 10.0, new DateTimeImmutable('2026-01-01 00:00:00', $this->tz), new DateTimeImmutable('2026-12-31 23:59:59', $this->tz)),
            new Category(2, 1, false, null), // наследует 10% от 1
            new Category(3, null, true, 50.0), // скрыта -> 0%
            new Category(4, 3, false, null), // родитель скрыт -> 0%
            new Category(5, null, false, 20.0), // бессрочная 20%
        ]);

        $resolver = new CategoryDiscountResolver($repo);
        $now = new DateTimeImmutable('2026-06-15 12:00:00', $this->tz);

        // Наследование от родителя
        $protein = new Product(1, 'Whey', new Money(3000), [2], 1);
        self::assertSame(10.0, $resolver->resolveForProduct($protein, $now)->value);

        // Скрытый родитель блокирует скидку
        $tshirt = new Product(2, 'T-Shirt', new Money(1200), [4], 2);
        self::assertSame(0.0, $resolver->resolveForProduct($tshirt, $now)->value);

        // Несколько категорий: берётся максимум (20%), а не сумма (30%)
        $bcaa = new Product(3, 'BCAA', new Money(1500), [2, 5], 1);
        self::assertSame(20.0, $resolver->resolveForProduct($bcaa, $now)->value);

        // Вне дат акции -> 0%
        $outOfDate = new DateTimeImmutable('2027-01-01 00:00:00', $this->tz);
        self::assertSame(0.0, $resolver->resolveForProduct($protein, $outOfDate)->value);
    }

    /** @param Category[] $categories */
    private function createRepo(array $categories): CategoryRepository
    {
        $indexed = [];
        foreach ($categories as $cat) {
            $indexed[$cat->id] = $cat;
        }

        return new class($indexed) implements CategoryRepository {
            public function __construct(private array $items) {}
            public function find(int $id): ?Category { return $this->items[$id] ?? null; }
            public function all(): array { return $this->items; }
        };
    }
}

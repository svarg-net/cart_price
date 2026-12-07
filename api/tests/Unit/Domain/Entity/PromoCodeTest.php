<?php
declare(strict_types=1);

namespace tests\Unit\Domain\Entity;

use app\src\Domain\Entity\PromoCode;
use app\src\Domain\ValueObject\Money;
use app\src\Domain\ValueObject\Percent;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class PromoCodeTest extends TestCase
{
    private DateTimeZone $tz;

    protected function setUp(): void
    {
        $this->tz = new DateTimeZone('Europe/Moscow');
    }

    public function testValidatesDateRangeInclusive(): void
    {
        $promo = new PromoCode(
            code: 'NEWYEAR',
            discountPercent: new Percent(15.0),
            validFrom: new DateTimeImmutable('2026-12-01 00:00:00', $this->tz),
            validTo: new DateTimeImmutable('2026-12-31 23:59:59', $this->tz),
        );

        self::assertFalse($promo->isValidAt(new DateTimeImmutable('2026-11-30 23:59:59', $this->tz)));
        self::assertTrue($promo->isValidAt(new DateTimeImmutable('2026-12-01 00:00:00', $this->tz)));
        self::assertTrue($promo->isValidAt(new DateTimeImmutable('2026-12-31 23:59:59', $this->tz)));
        self::assertFalse($promo->isValidAt(new DateTimeImmutable('2027-01-01 00:00:00', $this->tz)));
    }

    public function testValidatesMinOrderAmount(): void
    {
        $promo = new PromoCode(
            code: 'BIGORDER',
            discountPercent: new Percent(20.0),
            minOrderAmount: new Money(5000),
        );

        self::assertFalse($promo->satisfiesMinAmount(new Money(4999)));
        self::assertTrue($promo->satisfiesMinAmount(new Money(5000)));
        self::assertTrue($promo->satisfiesMinAmount(new Money(7500)));
    }
}

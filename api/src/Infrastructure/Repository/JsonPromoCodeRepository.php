<?php
declare(strict_types=1);

namespace app\src\Infrastructure\Repository;

use app\src\Domain\Entity\PromoCode;
use app\src\Domain\Repository\PromoCodeRepository;
use app\src\Domain\ValueObject\Money;
use app\src\Domain\ValueObject\Percent;
use DateTimeImmutable;
use DateTimeZone;

final class JsonPromoCodeRepository implements PromoCodeRepository
{
    /** @var array<string, PromoCode> */
    private array $promoCodes = [];

    public function __construct(string $jsonFile)
    {
        $tz = new DateTimeZone('Europe/Moscow');
        $data = json_decode(file_get_contents($jsonFile), true, 512, JSON_THROW_ON_ERROR);

        foreach ($data as $row) {
            $normalizedCode = mb_strtoupper(trim($row['code']));
            $this->promoCodes[$normalizedCode] = new PromoCode(
                code: $normalizedCode,
                discountPercent: new Percent((float) $row['discount_percent']),
                validFrom: !empty($row['valid_from']) ? new DateTimeImmutable($row['valid_from'], $tz) : null,
                validTo: !empty($row['valid_to']) ? new DateTimeImmutable($row['valid_to'], $tz) : null,
                minOrderAmount: isset($row['min_order_amount']) ? new Money((int) $row['min_order_amount']) : null,
            );
        }
    }

    public function findByCode(string $code): ?PromoCode
    {
        $normalized = mb_strtoupper(trim($code));
        return $this->promoCodes[$normalized] ?? null;
    }
}

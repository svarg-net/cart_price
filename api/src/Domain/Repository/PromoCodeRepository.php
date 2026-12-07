<?php
declare(strict_types=1);

namespace app\src\Domain\Repository;

use app\src\Domain\Entity\PromoCode;

interface PromoCodeRepository
{
    public function findByCode(string $code): ?PromoCode;
}

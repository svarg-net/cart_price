<?php
declare(strict_types=1);

namespace app\src\Domain\Enum;

enum DeliveryType: string
{
    case Standard = 'standard';
    case Express = 'express';
}

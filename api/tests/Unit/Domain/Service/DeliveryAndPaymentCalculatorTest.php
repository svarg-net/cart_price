<?php
declare(strict_types=1);

namespace tests\Unit\Domain\Service;

use app\src\Domain\Enum\DeliveryType;
use app\src\Domain\Service\DeliveryAndPaymentCalculator;
use app\src\Domain\ValueObject\Money;
use app\src\Domain\ValueObject\StoreSettings;
use PHPUnit\Framework\TestCase;

final class DeliveryAndPaymentCalculatorTest extends TestCase
{
    private StoreSettings $settings;
    private DeliveryAndPaymentCalculator $calculator;

    protected function setUp(): void
    {
        $this->settings = StoreSettings::fromArray([
            'delivery' => [
                'standard_cost' => 300,
                'express_cost' => 700,
                'free_delivery_threshold' => 5000,
            ],
            'gift' => [
                'threshold' => 8000,
                'product_id' => 4,
            ],
            'legal_entities' => [
                1 => 'ООО «СпортПит»',
                2 => 'ИП Иванов А.А. (Мерч)',
            ],
        ]);
        $this->calculator = new DeliveryAndPaymentCalculator();
    }

    public function testCalculatesStandardAndExpressDelivery(): void
    {
        // Обычная доставка < 5000 -> 300
        self::assertSame(300, $this->calculator->calculateDeliveryCost(new Money(4999), DeliveryType::Standard, $this->settings)->rubles);

        // Обычная доставка >= 5000 -> 0 (бесплатно)
        self::assertSame(0, $this->calculator->calculateDeliveryCost(new Money(5000), DeliveryType::Standard, $this->settings)->rubles);

        // Экспресс-доставка >= 5000 -> 700 (бесплатной не бывает)
        self::assertSame(700, $this->calculator->calculateDeliveryCost(new Money(15000), DeliveryType::Express, $this->settings)->rubles);
    }

    public function testSplitsPaymentsBetweenTwoLegalEntities(): void
    {
        $lines = [
            ['legal_entity_id' => 1, 'total' => 3000],
            ['legal_entity_id' => 2, 'total' => 1200],
        ];

        $payments = $this->calculator->splitPayments($lines, new Money(300), $this->settings);

        self::assertCount(2, $payments);

        // Первый платёж: ООО «СпортПит» (товары 3000 + доставка 300 = 3300)
        self::assertSame(1, $payments[0]['legal_entity_id']);
        self::assertSame(3000, $payments[0]['items_amount']);
        self::assertSame(300, $payments[0]['delivery_amount']);
        self::assertSame(3300, $payments[0]['total_amount']);

        // Второй платёж: ИП Иванов (товары 1200 + доставка 0 = 1200)
        self::assertSame(2, $payments[1]['legal_entity_id']);
        self::assertSame(1200, $payments[1]['items_amount']);
        self::assertSame(0, $payments[1]['delivery_amount']);
        self::assertSame(1200, $payments[1]['total_amount']);
    }
}

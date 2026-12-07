<?php
declare(strict_types=1);

namespace app\src\Domain\Service;

use app\src\Domain\Enum\DeliveryType;
use app\src\Domain\ValueObject\Money;
use app\src\Domain\ValueObject\StoreSettings;

final readonly class DeliveryAndPaymentCalculator
{
    public function calculateDeliveryCost(Money $itemsSubtotal, DeliveryType $type, StoreSettings $settings): Money
    {
        if ($type === DeliveryType::Express) {
            return $settings->expressDeliveryCost;
        }

        if ($itemsSubtotal->rubles >= $settings->freeDeliveryThreshold->rubles) {
            return new Money(0);
        }

        return $settings->standardDeliveryCost;
    }

    /**
     * @param array $lines
     * @return array
     */
    public function splitPayments(array $lines, Money $deliveryCost, StoreSettings $settings): array
    {
        /** @var array<int, int> $groupedItems */
        $groupedItems = [];
        foreach ($lines as $line) {
            $entityId = $line['legal_entity_id'];
            $groupedItems[$entityId] = ($groupedItems[$entityId] ?? 0) + $line['total'];
        }

        ksort($groupedItems);

        // Определяем, к какому юрлицу отнести стоимость доставки (приоритет основному юрлицу с наименьшим ID)
        $deliveryEntityId = array_key_first($groupedItems);

        $payments = [];
        foreach ($groupedItems as $entityId => $itemsAmount) {
            $deliveryForEntity = ($entityId === $deliveryEntityId) ? $deliveryCost->rubles : 0;
            $payments[] = [
                'legal_entity_id' => $entityId,
                'legal_entity_name' => $settings->getLegalEntityName($entityId),
                'items_amount' => $itemsAmount,
                'delivery_amount' => $deliveryForEntity,
                'total_amount' => $itemsAmount + $deliveryForEntity,
            ];
        }

        return $payments;
    }
}

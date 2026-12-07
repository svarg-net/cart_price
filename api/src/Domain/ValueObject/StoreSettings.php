<?php
declare(strict_types=1);

namespace app\src\Domain\ValueObject;

final readonly class StoreSettings
{
    /** @param array<int, string> $legalEntities */
    public function __construct(
        public Money $standardDeliveryCost,
        public Money $expressDeliveryCost,
        public Money $freeDeliveryThreshold,
        public Money $giftThreshold,
        public ?int  $giftProductId,
        public array $legalEntities = [],
    )
    {
    }

    public static function fromArray(array $data): self
    {
        $legalEntities = [];
        foreach (($data['legal_entities'] ?? []) as $id => $name) {
            $legalEntities[(int) $id] = (string) $name;
        }

        return new self(
            standardDeliveryCost: new Money((int) ($data['delivery']['standard_cost'] ?? 300)),
            expressDeliveryCost: new Money((int) ($data['delivery']['express_cost'] ?? 700)),
            freeDeliveryThreshold: new Money((int) ($data['delivery']['free_delivery_threshold'] ?? 5000)),
            giftThreshold: new Money((int) ($data['gift']['threshold'] ?? 8000)),
            giftProductId: isset($data['gift']['product_id']) ? (int) $data['gift']['product_id'] : null,
            legalEntities: $legalEntities,
        );
    }

    public function getLegalEntityName(int $id): string
    {
        return $this->legalEntities[$id] ?? "Юрлицо #{$id}";
    }
}

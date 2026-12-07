<?php
declare(strict_types=1);

namespace app\src\Application\UseCase;

use app\src\Application\DTO\CartCalculationResult;
use app\src\Domain\Discount\DiscountPipeline;
use app\src\Domain\Discount\ItemPricingContext;
use app\src\Domain\Entity\Cart;
use app\src\Domain\Entity\PromoCode;
use app\src\Domain\Enum\DeliveryType;
use app\src\Domain\Repository\ProductRepository;
use app\src\Domain\Repository\PromoCodeRepository;
use app\src\Domain\Repository\SettingsRepository;
use app\src\Domain\Service\DeliveryAndPaymentCalculator;
use app\src\Domain\ValueObject\Money;
use app\src\Domain\ValueObject\StoreSettings;
use DateTimeImmutable;
use DateTimeZone;

final readonly class CalculateCartUseCase
{
    public function __construct(
        private DiscountPipeline $discountPipeline,
        private PromoCodeRepository $promoCodes,
        private ProductRepository $products,
        private SettingsRepository $settingsRepository,
        private DeliveryAndPaymentCalculator $deliveryAndPaymentCalculator,
    ) {}

    public function execute(Cart $cart, ?DateTimeImmutable $now = null): CartCalculationResult
    {
        $now ??= new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow'));
        $storeSettings = StoreSettings::fromArray($this->settingsRepository->get());

        // Шаг 1: расчёт промежуточной суммы без промокода (для проверки порога минимальной суммы промокода)
        $prePromoSubtotal = $this->calculateItemsSubtotal($cart, $now, promoCode: null);

        // Шаг 2: валидация промокода
        [$appliedPromo, $promoInfo] = $this->resolvePromoCode($cart->promoCode, $prePromoSubtotal, $now);

        // Шаг 3: финальный расчёт позиций через цепочку скидок (категория -> регистрация -> промокод)
        $lines = [];
        $subtotal = 0;

        foreach ($cart->items as $item) {
            $context = $this->discountPipeline->process(
                new ItemPricingContext($item, $cart, $now, $appliedPromo)
            );

            $product = $item->product;
            $lineTotal = $context->currentUnitPrice->multiply($item->quantity);

            $lines[] = [
                'product_id'        => $product->id,
                'name'              => $product->name,
                'legal_entity_id'   => $product->legalEntityId,
                'legal_entity_name' => $storeSettings->getLegalEntityName($product->legalEntityId),
                'quantity'          => $item->quantity,
                'base_price'        => $product->price->rubles,
                'final_unit_price'  => $context->currentUnitPrice->rubles,
                'total'             => $lineTotal->rubles,
                'applied_discounts' => $context->appliedDiscounts,
                'is_gift'           => false,
            ];

            $subtotal += $lineTotal->rubles;
        }

        // Шаг 4: проверка порога подарка
        $hasGift = false;
        if ($subtotal >= $storeSettings->giftThreshold->rubles && $storeSettings->giftProductId !== null) {
            $giftProduct = $this->products->find($storeSettings->giftProductId);
            if ($giftProduct !== null) {
                $hasGift = true;
                $lines[] = [
                    'product_id'        => $giftProduct->id,
                    'name'              => $giftProduct->name . ' (Подарок)',
                    'legal_entity_id'   => $giftProduct->legalEntityId,
                    'legal_entity_name' => $storeSettings->getLegalEntityName($giftProduct->legalEntityId),
                    'quantity'          => 1,
                    'base_price'        => 0,
                    'final_unit_price'  => 0,
                    'total'             => 0,
                    'applied_discounts' => [],
                    'is_gift'           => true,
                ];
            }
        }

        // Шаг 5: доставка и разделение оплаты по юрлицам
        $deliveryCost = $this->deliveryAndPaymentCalculator->calculateDeliveryCost(
            new Money($subtotal),
            $cart->deliveryType,
            $storeSettings,
        );

        $total = $subtotal + $deliveryCost->rubles;
        $payments = $this->deliveryAndPaymentCalculator->splitPayments($lines, $deliveryCost, $storeSettings);

        return new CartCalculationResult(
            lines: $lines,
            subtotal: $subtotal,
            delivery: [
                'type'      => $cart->deliveryType->value,
                'cost'      => $deliveryCost->rubles,
                'free_from' => $cart->deliveryType === DeliveryType::Standard
                    ? $storeSettings->freeDeliveryThreshold->rubles
                    : null,
            ],
            total: $total,
            payments: $payments,
            promo: $promoInfo,
            hasGift: $hasGift,
        );
    }

    private function calculateItemsSubtotal(Cart $cart, DateTimeImmutable $now, ?PromoCode $promoCode): int
    {
        $sum = 0;
        foreach ($cart->items as $item) {
            $context = $this->discountPipeline->process(
                new ItemPricingContext($item, $cart, $now, $promoCode)
            );
            $sum += $context->currentUnitPrice->multiply($item->quantity)->rubles;
        }
        return $sum;
    }

    /**
     * @return array{0: ?PromoCode, 1: ?array}
     */
    private function resolvePromoCode(?string $rawCode, int $prePromoSubtotal, DateTimeImmutable $now): array
    {
        if ($rawCode === null || trim($rawCode) === '') {
            return [null, null];
        }

        $normalizedCode = mb_strtoupper(trim($rawCode));
        $promo = $this->promoCodes->findByCode($normalizedCode);

        if ($promo === null) {
            return [null, ['code' => $normalizedCode, 'applied' => false, 'message' => 'Промокод не найден']];
        }

        if (!$promo->isValidAt($now)) {
            return [null, ['code' => $normalizedCode, 'applied' => false, 'message' => 'Срок действия промокода истёк или ещё не начался']];
        }

        if (!$promo->satisfiesMinAmount(new Money($prePromoSubtotal))) {
            return [
                null,
                [
                    'code' => $normalizedCode,
                    'applied' => false,
                    'message' => "Минимальная сумма заказа для промокода — {$promo->minOrderAmount->rubles} ₽",
                ],
            ];
        }

        return [
            $promo,
            [
                'code' => $normalizedCode,
                'applied' => true,
                'message' => "Промокод применён (скидка {$promo->discountPercent->value}%)",
            ],
        ];
    }
}

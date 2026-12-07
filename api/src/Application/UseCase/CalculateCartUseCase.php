<?php
declare(strict_types=1);

namespace app\src\Application\UseCase;

use app\src\Application\DTO\CartCalculationResult;
use app\src\Domain\Entity\Cart;
use app\src\Domain\Repository\ProductRepository;
use app\src\Domain\Repository\PromoCodeRepository;
use app\src\Domain\Repository\SettingsRepository;
use app\src\Domain\Service\CategoryDiscountResolver;
use app\src\Domain\Service\DeliveryAndPaymentCalculator;
use app\src\Domain\ValueObject\Money;
use app\src\Domain\ValueObject\Percent;
use app\src\Domain\ValueObject\StoreSettings;
use DateTimeImmutable;
use DateTimeZone;

final readonly class CalculateCartUseCase
{
    private const REGISTERED_DISCOUNT_PERCENT = 5.0;

    public function __construct(
        private CategoryDiscountResolver $categoryDiscountResolver,
        private PromoCodeRepository $promoCodes,
        private ProductRepository $products,
        private SettingsRepository $settingsRepository,
        private DeliveryAndPaymentCalculator $deliveryAndPaymentCalculator,
    ) {}

    public function execute(Cart $cart, ?DateTimeImmutable $now = null): CartCalculationResult
    {
        $now ??= new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow'));
        $registeredDiscount = new Percent(self::REGISTERED_DISCOUNT_PERCENT);
        $storeSettings = StoreSettings::fromArray($this->settingsRepository->get());

        $prePromoItems = [];
        $prePromoSubtotal = 0;

        foreach ($cart->items as $item) {
            $product = $item->product;
            $unitPrice = $product->price;
            $discounts = [];

            $categoryDiscount = $this->categoryDiscountResolver->resolveForProduct($product, $now);
            if ($categoryDiscount->value > 0) {
                $unitPrice = $unitPrice->applyDiscount($categoryDiscount);
                $discounts[] = "category:{$categoryDiscount->value}%";
            }

            if ($cart->isRegistered) {
                $unitPrice = $unitPrice->applyDiscount($registeredDiscount);
                $discounts[] = 'registered:5%';
            }

            $prePromoItems[] = [
                'item' => $item,
                'unitPrice' => $unitPrice,
                'discounts' => $discounts,
            ];
            $prePromoSubtotal += $unitPrice->multiply($item->quantity)->rubles;
        }

        $appliedPromo = null;
        $promoInfo = null;

        if ($cart->promoCode !== null && trim($cart->promoCode) !== '') {
            $normalizedCode = mb_strtoupper(trim($cart->promoCode));
            $promo = $this->promoCodes->findByCode($normalizedCode);

            if ($promo === null) {
                $promoInfo = ['code' => $normalizedCode, 'applied' => false, 'message' => 'Промокод не найден'];
            } elseif (!$promo->isValidAt($now)) {
                $promoInfo = ['code' => $normalizedCode, 'applied' => false, 'message' => 'Срок действия промокода истёк или ещё не начался'];
            } elseif (!$promo->satisfiesMinAmount(new Money($prePromoSubtotal))) {
                $promoInfo = [
                    'code' => $normalizedCode,
                    'applied' => false,
                    'message' => "Минимальная сумма заказа для промокода — {$promo->minOrderAmount->rubles} ₽",
                ];
            } else {
                $appliedPromo = $promo;
                $promoInfo = [
                    'code' => $normalizedCode,
                    'applied' => true,
                    'message' => "Промокод применён (скидка {$promo->discountPercent->value}%)",
                ];
            }
        }

        $lines = [];
        $subtotal = 0;

        foreach ($prePromoItems as $row) {
            $item = $row['item'];
            $product = $item->product;
            /** @var Money $unitPrice */
            $unitPrice = $row['unitPrice'];
            $discounts = $row['discounts'];

            if ($appliedPromo !== null) {
                $unitPrice = $unitPrice->applyDiscount($appliedPromo->discountPercent);
                $discounts[] = "promo:{$appliedPromo->discountPercent->value}%";
            }

            $lineTotal = $unitPrice->multiply($item->quantity);

            $lines[] = [
                'product_id'        => $product->id,
                'name'              => $product->name,
                'legal_entity_id'   => $product->legalEntityId,
                'legal_entity_name' => $storeSettings->getLegalEntityName($product->legalEntityId),
                'quantity'          => $item->quantity,
                'base_price'        => $product->price->rubles,
                'final_unit_price'  => $unitPrice->rubles,
                'total'             => $lineTotal->rubles,
                'applied_discounts' => $discounts,
                'is_gift'           => false,
            ];

            $subtotal += $lineTotal->rubles;
        }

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

        $subtotalMoney = new Money($subtotal);
        $deliveryCost = $this->deliveryAndPaymentCalculator->calculateDeliveryCost(
            $subtotalMoney,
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
                'free_from' => $cart->deliveryType === \app\src\Domain\Enum\DeliveryType::Standard
                    ? $storeSettings->freeDeliveryThreshold->rubles
                    : null,
            ],
            total: $total,
            payments: $payments,
            promo: $promoInfo,
            hasGift: $hasGift,
        );
    }
}

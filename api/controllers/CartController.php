<?php

namespace app\controllers;

use app\src\Application\UseCase\CalculateCartUseCase;
use app\src\Domain\Entity\Cart;
use app\src\Domain\Entity\CartItem;
use app\src\Domain\Enum\DeliveryType;
use app\src\Domain\Repository\ProductRepository;
use Yii;
use yii\rest\Controller;
use yii\web\BadRequestHttpException;
use yii\web\Response;

class CartController extends Controller
{
    public function __construct(
        $id,
        $module,
        private CalculateCartUseCase $useCase,
        private ProductRepository $products,
        array $config = [],
    )
    {
        parent::__construct($id, $module, $config);
    }

    public function behaviors(): array
    {
        $behaviors = parent::behaviors();

        unset($behaviors['authenticator']);

        $behaviors['contentNegotiator'] = [
            'class' => \yii\filters\ContentNegotiator::class,
            'formats' => [
                'application/json' => Response::FORMAT_JSON,
            ],
        ];

        return $behaviors;
    }

    public function actionCalculate(): array
    {
        $input = Yii::$app->request->bodyParams;

        if (empty($input['items']) || !is_array($input['items'])) {
            throw new BadRequestHttpException('Items required');
        }

        $items = [];
        foreach ($input['items'] as $row) {
            $product = $this->products->find((int) ($row['product_id'] ?? 0));
            if ($product === null) {
                throw new BadRequestHttpException("Product {$row['product_id']} not found");
            }
            $items[] = new CartItem($product, max(1, (int) ($row['quantity'] ?? 1)));
        }

        $deliveryTypeRaw = (string) ($input['delivery_type'] ?? 'standard');
        $deliveryType = DeliveryType::tryFrom($deliveryTypeRaw);
        if ($deliveryType === null) {
            throw new BadRequestHttpException('Invalid delivery_type. Allowed values: standard, express.');
        }

        $cart = new Cart(
            items: $items,
            isRegistered: (bool) ($input['is_registered'] ?? false),
            promoCode: isset($input['promo_code']) ? (string) $input['promo_code'] : null,
            deliveryType: $deliveryType,
        );

        $result = $this->useCase->execute($cart);

        return [
            'success' => true,
            'data' => [
                'lines'    => $result->lines,
                'promo'    => $result->promo,
                'has_gift' => $result->hasGift,
                'subtotal' => $result->subtotal,
                'delivery' => $result->delivery,
                'total'    => $result->total,
                'payments' => $result->payments,
            ],
        ];
    }

    public function afterAction($action, $result)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        return parent::afterAction($action, $result);
    }
}

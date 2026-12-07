<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'basic',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => 'qJSzw3fOBSsN88EmZx16KF9mahG7PylM',
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'user' => [
            'identityClass' => \app\models\User::class,
            'enableAutoLogin' => true,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => \yii\mail\MailerInterface::class,
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'POST api/cart/calculate' => 'cart/calculate',
            ],
        ],
    ],
    'params' => $params,
];

$config['container'] = [
    'singletons' => [
        \yii\mail\MailerInterface::class => [
            'class' => \yii\symfonymailer\Mailer::class,
            // send all mails to a file by default.
            'useFileTransport' => true,
            'viewPath' => '@app/mail',
        ],
    ],
    'definitions' => [
        // Infrastructure
        app\src\Infrastructure\Repository\JsonProductRepository::class => [
            'class' => app\src\Infrastructure\Repository\JsonProductRepository::class,
            '__construct()' => [dirname(__DIR__) . '/data/products.json'],
        ],
        app\src\Infrastructure\Repository\JsonCategoryRepository::class => [
            '__construct()' => [dirname(__DIR__) . '/data/categories.json'],
        ],
        app\src\Infrastructure\Repository\JsonSettingsRepository::class => [
            '__construct()' => [dirname(__DIR__) . '/data/settings.json'],
        ],
        app\src\Infrastructure\Repository\JsonPromoCodeRepository::class => [
            '__construct()' => [dirname(__DIR__) . '/data/promo_codes.json'],
        ],

        // Domain interfaces → Infrastructure
        app\src\Domain\Repository\ProductRepository::class => [
            'class' => app\src\Infrastructure\Repository\JsonProductRepository::class,
        ],
        app\src\Domain\Repository\CategoryRepository::class => [
            'class' => app\src\Infrastructure\Repository\JsonCategoryRepository::class,
        ],
        app\src\Domain\Repository\SettingsRepository::class => [
            'class' => app\src\Infrastructure\Repository\JsonSettingsRepository::class,
        ],
        app\src\Domain\Repository\PromoCodeRepository::class => app\src\Infrastructure\Repository\JsonPromoCodeRepository::class,

        // Application UseCase
        app\src\Application\UseCase\CalculateCartUseCase::class => [
            'class' => app\src\Application\UseCase\CalculateCartUseCase::class,
        ],

        app\src\Domain\Discount\DiscountPipeline::class => static function (\yii\di\Container $container) {
            return new app\src\Domain\Discount\DiscountPipeline([
                $container->get(app\src\Domain\Discount\Strategy\CategoryDiscountStrategy::class),
                $container->get(app\src\Domain\Discount\Strategy\RegisteredCustomerDiscountStrategy::class),
                $container->get(app\src\Domain\Discount\Strategy\PromoCodeDiscountStrategy::class),
            ]);
        },
    ],
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => \yii\gii\Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;

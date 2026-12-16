<?php
$params = array_merge(
    require(__DIR__ . '/../../common/config/params.php'),
    require(__DIR__ . '/../../common/config/params-local.php'),
    require(__DIR__ . '/params.php'),
    require(__DIR__ . '/params-local.php')
);

return [
    'id' => 'app-frontend',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'frontend\controllers',
    'components' => [
        'assetManager' => [
            'bundles' => [
                // Бандл сайта всегда раньше jQuery фреймворка. Иначе на страницах с формами в контенте
                // (карточка товара) порядок меняется: dev-бандл падает, а Inputmask остаётся старым.
                \yii\web\JqueryAsset::class => ['depends' => [\frontend\assets\AppAsset::class]],
            ],
        ],
        'request' => [
            'csrfParam' => '_csrf-frontend',
        ],
        'user' => [
            'identityClass' => 'dektrium\user\models\User',
            'enableAutoLogin' => true,
            'identityCookie' => ['name' => '_identity-frontend', 'httpOnly' => true],
        ],
        'session' => [
            // this is the name of the session cookie used for login on the frontend
            'name' => 'advanced-frontend',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'errorHandler' => [
            'class' => \common\components\WebErrorHandler::class,
            'errorAction' => 'site/error',
        ],

        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                '<action:contacts|review|service|maintenance|delivery|partners|search|zakaz>' => 'site/<action>',
                'blog/<slug:[A-Za-z0-9-_.]+>' => 'blog/view',
                [
                    'pattern' => '<action:google-feed>',
                    'route' => 'site/<action>',
                    'suffix' => '.xml',
                ],
                [
                    'pattern' => '<action:yml-feed>',
                    'route' => 'site/<action>',
                    'suffix' => '.xml',
                ],
                [
                    'pattern' => '<action:sitemap>',
                    'route' => 'site/<action>',
                    'suffix' => '.xml',
                ],
                [
                    'class' => 'app\components\CatalogUrlRule'
                ],
            ],
        ],

    ],
    'params' => $params,
];

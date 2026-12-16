<?php

namespace frontend\controllers;

use app\components\SendToBitrix;
use app\components\SpamFilter;
use frontend\models\ContactForm;
use Yii;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\Response;

/**
 * Приём заявок с форм сайта: шапка, подвал, контакты, заказ товара.
 * Обычный веб-контроллер, а не REST: нужна проверка CSRF-токена.
 */
class AjaxFeedbackController extends Controller
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['index' => ['post']],
            ],
        ];
    }

    public function beforeAction($action)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        if (SpamFilter::isSpam()) {
            throw new BadRequestHttpException('Не удалось отправить заявку, попробуйте ещё раз.');
        }

        $form = new ContactForm();
        $form->load(Yii::$app->request->post());

        if (!$form->validate()) {
            Yii::$app->response->statusCode = 422;

            return ['success' => false, 'errors' => $form->getFirstErrors()];
        }

        // Сначала письмо: сбой CRM не должен мешать заявке дойти до менеджеров.
        $sent = $form->sendEmail();

        (new SendToBitrix())->send([
            'name' => $form->name,
            'phone' => $form->phone,
            'email' => $form->email,
            'comments' => trim($form->model . "\n" . $form->mess),
        ]);

        if (!$sent) {
            Yii::$app->response->statusCode = 500;

            return ['success' => false, 'message' => 'Не удалось отправить заявку'];
        }

        return [
            'success' => true,
            'message' => 'ok',
            // цель Яндекс.Метрики, её читает JS формы
            'post' => ['target' => $form->target],
        ];
    }
}

<?php

namespace frontend\models;

use Yii;
use yii\base\Model;

/**
 * Заявка с форм сайта. Поля приходят без префикса: phone, name, mess...
 */
class ContactForm extends Model
{
    public $name;
    public $phone;
    public $email;
    public $mess;
    /** @var string товар, по которому оставлена заявка */
    public $model;
    public $utm;
    /** @var string цель Яндекс.Метрики */
    public $target;

    public function formName()
    {
        return '';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['name', 'phone', 'email', 'mess', 'model', 'utm', 'target'], 'trim'],
            ['phone', 'required'],
            ['phone', 'string', 'max' => 50],
            ['phone', 'match', 'pattern' => '/(\D*\d){10,}/', 'message' => 'Введите номер телефона полностью'],
            ['email', 'email'],
            [['name', 'model', 'utm'], 'string', 'max' => 255],
            ['mess', 'string', 'max' => 5000],
            ['target', 'match', 'pattern' => '/^\w{1,50}$/'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'name' => 'Имя',
            'phone' => 'Телефон',
            'email' => 'Эл. почта',
            'mess' => 'Сообщение',
        ];
    }

    /**
     * Отправляет заявку менеджерам.
     *
     * @return bool
     */
    public function sendEmail()
    {
        $params = Yii::$app->params;

        try {
            $message = Yii::$app->mailer->compose(
                ['html' => 'feedback-html', 'text' => 'feedback-text'],
                [
                    'requestType' => 'feedback',
                    'post' => [
                        'name' => $this->name,
                        'phone' => $this->phone,
                        'email' => $this->email,
                        'message' => $this->mess,
                        'model' => $this->model,
                        'utm' => $this->utm,
                    ],
                ]
            )
                ->setTo($params['leadEmails'])
                ->setFrom([$params['robotEmail'] => '12psb.ru'])
                ->setSubject($params['leadSubject']);

            if ($this->email) {
                $message->setReplyTo($this->email);
            }

            $sent = $message->send();
        } catch (\Throwable $e) {
            Yii::error('Заявка не отправлена: ' . $e->getMessage(), __METHOD__);

            return false;
        }

        if (!$sent) {
            Yii::error('Заявка не отправлена: почтовый сервер не принял письмо', __METHOD__);
        }

        return $sent;
    }
}

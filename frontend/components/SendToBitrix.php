<?php

namespace app\components;

use Yii;
use yii\helpers\ArrayHelper;
use yii\httpclient\Client;

/**
 * Создаёт лид в Битрикс24. Никогда не бросает исключений: сбой CRM не должен ломать приём заявки.
 *
 * Адрес вебхука задаётся на сервере, в frontend/config/params-local.php:
 * 'bitrix24' => ['webhook' => 'https://.../rest/<user>/<token>/']
 */
class SendToBitrix
{
    public $client;
    protected $logger;

    public function __construct()
    {
        $this->client = new Client();
        $this->logger = new DbLogger('B24');
    }

    /**
     * @param array $b24data name, phone, email, comments; phone и email можно передать и в формате Битрикса
     * @return bool создан ли лид
     */
    public function send($b24data)
    {
        try {
            $leadData = $this->buildLead($b24data);
            $this->logger->debug('request', ['requestData' => $leadData]);

            $webhook = ArrayHelper::getValue(Yii::$app->params, 'bitrix24.webhook');
            if (!YII_ENV_PROD || !$webhook) {
                return false;
            }

            $response = $this->client
                ->post($webhook . 'crm.lead.add', $leadData, [], ['timeout' => 5])
                ->send();

            if (!$response->getIsOk()) {
                $this->logger->error('post error', ['status' => $response->getStatusCode()]);

                return false;
            }

            $this->logger->debug('send to bitrix ok', ['result' => $response->getContent()]);

            return true;
        } catch (\Throwable $e) {
            // Только текст: стек вызовов (getTrace) содержит всё приложение и съедает память.
            Yii::error('Битрикс24: ' . $e->getMessage(), __METHOD__);

            return false;
        }
    }

    protected function buildLead(array $b24data): array
    {
        $sessionUtm = Helper::getSessionAndCookieUtm('array');
        $utm = $this->parseSourcebuster((string)ArrayHelper::getValue($sessionUtm, 'sbjs_current', ''));
        $name = ArrayHelper::getValue($b24data, 'name') ?: 'Не заполнено';
        $phone = $this->contactValue($b24data, 'phone');

        return [
            'fields' => [
                'TITLE' => '12psb.ru. ' . $name . ', ' . $this->getFormName($b24data) . ', ' . $phone,
                'NAME' => $name,
                'LAST_NAME' => '',
                'STATUS_ID' => 'NEW',
                'OPENED' => 'Y',
                'ASSIGNED_BY_ID' => 18, // Соболевский
                'SOURCE_ID' => 'WEBFORM',
                'SOURCE_DESCRIPTION' => Yii::$app->request->referrer ?: Yii::$app->request->absoluteUrl,
                'COMMENTS' => ArrayHelper::getValue($b24data, 'comments'),
                'PHONE' => [['VALUE' => $phone, 'VALUE_TYPE' => 'WORK']],
                'EMAIL' => [['VALUE' => $this->contactValue($b24data, 'email'), 'VALUE_TYPE' => 'WORK']],
                'UTM_SOURCE' => ArrayHelper::getValue($utm, 'src'),
                'UTM_MEDIUM' => ArrayHelper::getValue($utm, 'mdm'),
                'UTM_CAMPAIGN' => ArrayHelper::getValue($utm, 'cmp'),
                'UTM_CONTENT' => ArrayHelper::getValue($utm, 'cnt'),
                'UTM_TERM' => ArrayHelper::getValue($utm, 'trm'),
                // CID Яндекс.Метрики
                'UF_CRM_T_YMCLIENTID' => ArrayHelper::getValue($sessionUtm, '_ym_uid'),
            ],
            'params' => ['REGISTER_SONET_EVENT' => 'Y'],
        ];
    }

    /** Телефон или почта: строкой либо в формате Битрикса [['VALUE' => ...]] */
    private function contactValue(array $b24data, string $key)
    {
        $value = ArrayHelper::getValue($b24data, $key);

        return is_array($value) ? ArrayHelper::getValue($value, [0, 'VALUE']) : $value;
    }

    /** Разбирает cookie sbjs_current вида src=google|||mdm=cpc|||cmp=(none) */
    private function parseSourcebuster(string $cookie): array
    {
        $result = [];
        foreach (explode('|||', str_replace(['(', ')'], '', $cookie)) as $pair) {
            $parts = explode('=', $pair, 2);
            if (count($parts) === 2) {
                $result[$parts[0]] = $parts[1];
            }
        }

        return $result;
    }

    protected function getFormName(array $b24data): string
    {
        foreach (['from', 'to', 'weight', 'volume'] as $key) {
            if (ArrayHelper::getValue($b24data, $key)) {
                return 'CaclulatorForm';
            }
        }

        return 'ContactForm';
    }
}

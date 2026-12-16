<?php

namespace app\components;

use Yii;

/**
 * Отсекает ботов, которые шлют формы скриптом: скачали страницу и тут же сделали POST.
 *
 * 1. Формы сайта отправляет JavaScript (заголовок X-Requested-With), бот обычно шлёт их напрямую.
 * 2. Человек не успевает заполнить форму за пару секунд после первого захода на сайт.
 *
 * Отклонённое пишется в system_log (module = SPAM), чтобы можно было найти ошибочно отсечённую заявку.
 */
class SpamFilter
{
    const MIN_SECONDS = 3;
    const SESSION_KEY = 'first_seen';

    /** Запоминает время первого захода, вызывается при выводе страницы */
    public static function touch()
    {
        $session = Yii::$app->session;
        if (!$session->has(self::SESSION_KEY)) {
            $session->set(self::SESSION_KEY, time());
        }
    }

    public static function isSpam(): bool
    {
        $reason = self::reason();
        if ($reason === null) {
            return false;
        }

        $request = Yii::$app->request;
        $post = $request->post();
        unset($post[$request->csrfParam]);

        (new DbLogger('SPAM'))->debug('rejected', [
            'reason' => $reason,
            'ip' => $request->userIP,
            'url' => $request->url,
            'post' => $post,
        ]);

        return true;
    }

    private static function reason()
    {
        if (!Yii::$app->request->isAjax) {
            return 'not ajax';
        }

        // Нет отметки, если страница долго была открыта и сессия истекла: это не повод отказывать
        $firstSeen = Yii::$app->session->get(self::SESSION_KEY);
        if ($firstSeen !== null && time() - $firstSeen < self::MIN_SECONDS) {
            return 'too fast';
        }

        return null;
    }
}

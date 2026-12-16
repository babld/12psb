<?php
/**
 * @var array $post
 * @var string $requestType
 */
$labels = [
    'name' => 'Имя',
    'phone' => 'Телефон',
    'email' => 'Эл. почта',
    'model' => 'Товар',
    'message' => 'Сообщение',
    'utm' => 'UTM метка',
];

$what = $requestType == 'feedback' ? 'была оставлена заявка' : 'был оставлен отзыв';
echo 'Здравствуйте. На вашем сайте ' . Yii::$app->name . " $what:\n\n";

foreach ($labels as $key => $label) {
    if (!empty($post[$key])) {
        echo "$label: {$post[$key]}\n";
    }
}

<?php
/**
 * @var array $post
 * @var string $requestType
 */
use yii\helpers\Html;

$labels = [
    'name' => 'Имя',
    'phone' => 'Телефон',
    'email' => 'Эл. почта',
    'model' => 'Товар',
    'message' => 'Сообщение',
    'utm' => 'UTM метка',
];
?>
<h1>Здравствуйте. На вашем сайте <?= Yii::$app->name ?> <?= $requestType == 'feedback' ? 'была оставлена заявка' : 'был оставлен отзыв' ?>:</h1>

<?php foreach ($labels as $key => $label): ?>
    <?php if (!empty($post[$key])): ?>
        <p><?= $label ?>: <?= nl2br(Html::encode($post[$key])) ?></p>
    <?php endif ?>
<?php endforeach ?>

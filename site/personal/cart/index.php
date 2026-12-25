<?php
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php';
$APPLICATION->SetTitle('Корзина');
$session = \Bitrix\Main\Application::getInstance()->getSession();
$message = $session->get('SM_BASKET_MESSAGE');
$session->remove('SM_BASKET_MESSAGE');
?>
<div class="wrap sm23-shop">
<h1>Корзина</h1>
<p class="stage-note">Учебный магазин. Оформление заказа не предполагает реальной оплаты или доставки.</p>
<?php if (is_array($message)): ?>
<p role="status" class="sm23-message<?= ($message['type']??'')==='error'?' sm23-message--error':'' ?>"><?= htmlspecialchars((string)($message['text']??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></p>
<?php endif; ?>
<?php
$APPLICATION->IncludeComponent('bitrix:sale.basket.basket', 'bootstrap_v4', [
    'PATH_TO_ORDER' => '/personal/order/make/',
    'COLUMNS_LIST_EXT' => ['PREVIEW_PICTURE','PROPS','DELETE','SUM'],
    'HIDE_COUPON' => 'Y',
    'QUANTITY_FLOAT' => 'N',
    'EMPTY_BASKET_HINT_PATH' => '/catalog/',
    'SHOW_RESTORE' => 'Y',
    'USE_GIFTS' => 'N',
    'USE_ENHANCED_ECOMMERCE' => 'N',
    'SET_TITLE' => 'N',
    'TEMPLATE_THEME' => 'red',
], false);
?>
<p><a href="/catalog/" class="btn outline">Продолжить покупки</a></p>
</div>
<?php require $_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php'; ?>

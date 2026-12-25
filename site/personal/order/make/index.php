<?php
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php';
$APPLICATION->SetTitle('Оформление заказа');
?>
<div class="wrap sm23-shop">
<h1>Оформление заказа</h1>
<p class="stage-note">Это демонстрационный заказ. Не вводите платёжные данные и не оплачивайте его.</p>
<?php
// This training site must not initiate an external payment handler.
$demoReady = false;
if (\Bitrix\Main\Loader::includeModule('sale')) {
    try {
        $manager = \Bitrix\Sale\PaySystem\Manager::class;
        $systems = $manager::getList([
            'select' => ['ID', 'ACTION_FILE'],
            'filter' => ['=ACTIVE' => 'Y'],
        ]);
        $inner = (int)$manager::getInnerPaySystemId();
        $cash = false;
        $unsafe = false;
        while ($system = $systems->fetch()) {
            if ((int)$system['ID'] === $inner) continue;
            $handler = (string)$system['ACTION_FILE'];
            if (in_array($handler, ['cash', '/bitrix/modules/sale/payment/cash'], true)) $cash = true;
            else $unsafe = true;
        }
        $demoReady = $cash && !$unsafe;
    } catch (\Throwable $e) {
        AddMessage2Log('Checkout setup check failed: '.get_class($e), 'sportmatrix.shop');
    }
}
if (!$demoReady): ?>
<p role="alert" class="sm23-message sm23-message--error">Демонстрационное оформление временно недоступно. Требуется настройка способов оплаты магазина.</p>
<p><a href="/personal/cart/" class="btn outline">Вернуться в корзину</a></p>
<?php else:
$APPLICATION->IncludeComponent('bitrix:sale.order.ajax', '', [
    'PATH_TO_BASKET' => '/personal/cart/',
    'PATH_TO_PERSONAL' => '/personal/',
    'PATH_TO_PAYMENT' => '/personal/order/payment/',
    'PATH_TO_AUTH' => '/personal/login/',
    'ALLOW_AUTO_REGISTER' => 'N',
    'ALLOW_APPEND_ORDER' => 'N',
    'ALLOW_NEW_PROFILE' => 'Y',
    'ONLY_FULL_PAY_FROM_ACCOUNT' => 'N',
    'ALLOW_PAY_FROM_ACCOUNT' => 'N',
    'DELIVERY_NO_AJAX' => 'N',
    'SHOW_NOT_CALCULATED_DELIVERIES' => 'N',
    'SHOW_COUPONS' => 'N',
    'SHOW_COUPONS_BASKET' => 'N',
    'SHOW_COUPONS_DELIVERY' => 'N',
    'SHOW_COUPONS_PAY_SYSTEM' => 'N',
    'SET_TITLE' => 'N',
    'TEMPLATE_THEME' => 'red',
], false);
endif;
?>
</div>
<?php require $_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php'; ?>

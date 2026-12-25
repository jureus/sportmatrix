<?php
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php';
$APPLICATION->SetTitle('Личный кабинет');
?>
<div class="wrap sm23-shop">
<h1>Личный кабинет</h1><p><a class="btn outline" href="/personal/favorites/">Избранное</a></p>
<?php if (!$USER->IsAuthorized()): ?>
<p>Войдите или зарегистрируйтесь, чтобы просматривать свои заказы.</p>
<div class="sm23-nav"><a class="btn" href="/personal/login/">Войти</a><a class="btn outline" href="/personal/register/">Регистрация</a></div>
<?php else:
    // Non-SEF keeps all account routes in this same physical page.
    $APPLICATION->IncludeComponent('bitrix:sale.personal.section', 'bootstrap_v4', [
        'SEF_MODE' => 'N',
        'PATH_TO_BASKET' => '/personal/cart/',
        'PATH_TO_PAYMENT' => '/personal/order/payment/',
        'PATH_TO_CATALOG' => '/catalog/',
        'SHOW_ORDER_PAGE' => 'Y',
        'SHOW_PROFILE_PAGE' => 'Y',
        'SHOW_PRIVATE_PAGE' => 'Y',
        'SHOW_ACCOUNT_PAGE' => 'N',
        'SHOW_SUBSCRIBE_PAGE' => 'N',
        'SHOW_BASKET_PAGE' => 'Y',
        'SHOW_CONTACT_PAGE' => 'N',
        'ALLOW_INNER' => 'N',
        'ORDER_HISTORIC_STATUSES' => ['F'],
        'ORDERS_PER_PAGE' => 20,
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => 3600,
        'SET_TITLE' => 'N',
    ], false);
    ?>
    <form method="post" action="/personal/logout/"><?= bitrix_sessid_post() ?><button type="submit" class="btn outline">Выйти</button></form>
<?php endif; ?>
</div>
<?php require $_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php'; ?>

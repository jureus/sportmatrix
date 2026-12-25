<?php
define('NO_KEEP_STATISTIC', true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use SportMatrix\Shop\BasketService;

header('Cache-Control: no-store');
$request = Application::getInstance()->getContext()->getRequest();
if (!$request->isPost()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Method Not Allowed');
}
if (!check_bitrix_sessid()) {
    http_response_code(403);
    exit('Сессия истекла. Вернитесь на карточку товара и обновите страницу.');
}
$session = Application::getInstance()->getSession();
try {
    if (!Loader::includeModule('sportmatrix.shop')) throw new \RuntimeException('SportMatrix module unavailable');
    BasketService::add(
        BasketService::positiveInt($request->getPost('parent_id')),
        BasketService::positiveInt($request->getPost('product_id')),
        BasketService::positiveInt($request->getPost('quantity'), 999)
    );
    $session->set('SM_BASKET_MESSAGE', ['type'=>'success', 'text'=>'Товар добавлен в корзину.']);
} catch (\DomainException $e) {
    $session->set('SM_BASKET_MESSAGE', ['type'=>'error', 'text'=>$e->getMessage()]);
} catch (\Throwable $e) {
    // Do not display exception internals, SQL or server paths.
    $session->set('SM_BASKET_MESSAGE', ['type'=>'error', 'text'=>'Не удалось добавить товар. Повторите попытку позднее.']);
    AddMessage2Log('Basket add failed: '.get_class($e), 'sportmatrix.shop');
}
LocalRedirect('/personal/cart/', false, '303 See Other');

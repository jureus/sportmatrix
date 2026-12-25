<?php
define('NO_KEEP_STATISTIC',true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use SportMatrix\Shop\BasketService;
use SportMatrix\Shop\FavoriteService;
header('Cache-Control: no-store');
$request=Application::getInstance()->getContext()->getRequest();
if (!$request->isPost()) {http_response_code(405);header('Allow: POST');exit('Method Not Allowed');}
if (!check_bitrix_sessid()) {http_response_code(403);exit('Сессия истекла. Обновите страницу.');}
$session=Application::getInstance()->getSession();
$userId=$USER->IsAuthorized()?(int)$USER->GetID():0;
try {
    if (!Loader::includeModule('sportmatrix.shop')) throw new \RuntimeException('Module unavailable');
    $operation=$request->getPost('operation');
    if ($operation==='merge') {
        if ($userId<1) throw new \DomainException('Войдите в личный кабинет.');
        FavoriteService::mergeGuest($userId,$session);
        $text='Гостевое избранное объединено с личным списком.';
    } elseif (in_array($operation,['add','remove'],true)) {
        FavoriteService::set($userId,$session,BasketService::positiveInt($request->getPost('product_id')),$operation==='add');
        $text=$operation==='add'?'Товар в избранном.':'Товар удалён.';
    } else throw new \DomainException('Неизвестное действие.');
    $message=['type'=>'success','text'=>$text];
} catch (\DomainException $e) {
    $message=['type'=>'error','text'=>$e->getMessage()];
} catch (\Throwable $e) {
    $message=['type'=>'error','text'=>'Не удалось изменить избранное. Попробуйте позже.'];
    AddMessage2Log('Favorite operation failed: '.get_class($e),'sportmatrix.shop');
}
$session->set('SM24_FAVORITE_MESSAGE',$message);
LocalRedirect('/personal/favorites/',false,'303 See Other');

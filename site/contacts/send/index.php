<?php
define('NO_KEEP_STATISTIC',true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use SportMatrix\Shop\FeedbackService;
header('Cache-Control: no-store');
$request=Application::getInstance()->getContext()->getRequest();
if (!$request->isPost()) {http_response_code(405);header('Allow: POST');exit('Method Not Allowed');}
if (!check_bitrix_sessid()) {http_response_code(403);exit('Сессия истекла. Обновите страницу.');}
$session=Application::getInstance()->getSession();
$userId=$USER->IsAuthorized()?(int)$USER->GetID():0;
try {
    if (!Loader::includeModule('sportmatrix.shop')) throw new \RuntimeException('Module unavailable');
    $input=[];
    foreach (['name','email','message','consent','website'] as $key) $input[$key]=$request->getPost($key);
    $id=FeedbackService::submit($input,$userId,$session);
    $message=['type'=>'success','text'=>'Учебное обращение сохранено. Номер: '.$id.'. Письмо не отправлено.'];
} catch (\DomainException $e) {
    $message=['type'=>'error','text'=>$e->getMessage()];
} catch (\Throwable $e) {
    $message=['type'=>'error','text'=>'Не удалось сохранить обращение. Попробуйте позже.'];
    AddMessage2Log('Feedback save failed: '.get_class($e),'sportmatrix.shop');
}
$session->set('SM24_FEEDBACK_MESSAGE',$message);
LocalRedirect('/contacts/',false,'303 See Other');

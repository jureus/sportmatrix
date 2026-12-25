<?php
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
header('Cache-Control: no-store');
if (!\Bitrix\Main\Application::getInstance()->getContext()->getRequest()->isPost()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Method Not Allowed');
}
if (!check_bitrix_sessid()) {
    http_response_code(403);
    exit('Сессия истекла. Обновите страницу личного кабинета.');
}
$USER->Logout();
LocalRedirect('/personal/', false, '303 See Other');

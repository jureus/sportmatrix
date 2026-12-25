<?php
// Public read-only search endpoint. No session/user data in response.
define('NO_KEEP_STATISTIC',true);define('NO_AGENT_CHECK',true);define('DisableEventsCheck',true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
if (!\Bitrix\Main\Loader::includeModule('sportmatrix.shop')) {
    http_response_code(503);
    header('Content-Type: application/json; charset=UTF-8');
    echo '[]';
    exit;
}
use SportMatrix\Shop\Catalog;
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
$q=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,100):'';$out=[];
if(mb_strlen($q)>=2){foreach(Catalog::items(0,'',$q,6) as $p)$out[]=['name'=>$p['NAME'],'brand'=>$p['BRAND'],'image'=>$p['IMAGE'],'url'=>Catalog::productUrl($p),'price'=>Catalog::price($p['PRICE'],$p['FROM'])];}
echo json_encode($out,JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_UNICODE);exit;

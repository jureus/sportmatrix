<?php
require __DIR__.'/service-stubs.php';
define('B_PROLOG_INCLUDED',true);
require __DIR__.'/../site/local/modules/sportmatrix.shop/lib/productcard.php';
require __DIR__.'/../site/local/modules/sportmatrix.shop/lib/formtoken.php';
function bitrix_sessid_post(){return '<input type="hidden" name="sessid" id="sessid" value="test-token">';}
function check($ok,$label){if(!$ok)throw new \RuntimeException('FAIL: '.$label);echo "OK: $label\n";}
function card(array $item,bool $favorite):string{
    ob_start();\SportMatrix\Shop\ProductCard::render($item,$favorite);return ob_get_clean();
}
function detail(array $p):string{
    $arResult=['PRODUCT'=>$p,'FILTER'=>[],'CURRENT'=>null,'SECTIONS'=>[],
        'CRUMBS'=>[['Каталог','/catalog/']],'MODE'=>'detail','TITLE'=>$p['NAME'],'RELATED'=>[]];
    ob_start();require __DIR__.'/../site/local/components/sportmatrix/catalog/templates/.default/template.php';return ob_get_clean();
}
$p=['ID'=>10,'OFFERS'=>[],'PRICE'=>100.0,'AVAILABLE'=>true,'QUANTITY'=>4,'FROM'=>false,'CATEGORY'=>'Тест',
    'NAME'=>'<Product>','IMAGE'=>'','BRAND'=>'Test','PREVIEW_TEXT'=>'test','DETAIL_TEXT'=>'test','SECTION'=>'Протеин','CODE'=>'simple'];
$html=card($p,true);
check(str_contains($html,'method="post"')&&str_contains($html,'action="/personal/favorites/action/"'),'favorite form in card');
check(str_contains($html,'name="product_id" value="10"')&&str_contains($html,'name="operation" value="add"'),'favorite uses parent product ID');
check(str_contains($html,'name="sessid"')&&!str_contains($html,'id="sessid"'),'CSRF field without duplicated DOM ID');
check(str_contains($html,'&lt;Product&gt;')&&!str_contains($html,'<Product>'),'product name escaped');
$html=card($p,false);
check(!str_contains($html,'/personal/favorites/action/'),'favorites page hides redundant add form');
$html=detail($p);
check(str_contains($html,'/personal/cart/add/')&&str_contains($html,'/personal/favorites/action/'),'detail has separate basket/favorites forms');
check(substr_count($html,'name="sessid"')===2&&!str_contains($html,'id="sessid"'),'two separate CSRF fields no duplicate IDs');
check(str_contains($html,'name="product_id" value="10"'),'correct product ID retained');
echo "TEMPLATE TESTS OK\n";

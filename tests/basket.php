<?php
require __DIR__."/basket-stubs.php";
use SportMatrix\Shop\BasketService as S;
use Bitrix\Sale\Basket as B;
use Bitrix\Sale\Item;
use Bitrix\Catalog\Product\Basket as P;
    define('B_PROLOG_INCLUDED', true);define('SITE_ID','s1');
    require __DIR__.'/../site/local/modules/sportmatrix.shop/lib/basketservice.php';
    function check($ok,$label){if(!$ok)throw new \RuntimeException('FAIL: '.$label);echo "OK: $label\n";}
    function failure(callable $fn,string $class,string $label){
        try {$fn();} catch (\Throwable $e) {check(get_class($e)===$class,$label);return;}
        throw new \RuntimeException('Unexpected success: '.$label);
    }
    foreach (['0','-1','1.2','1e2',[],null,true,'01','2147483648'] as $x) failure(fn()=>S::positiveInt($x),\DomainException::class,'invalid positiveInt '.json_encode($x));
    check(S::positiveInt('123')===123,'valid integer');
    failure(fn()=>S::positiveInt('1000',999),\DomainException::class,'quantity cap');
    S::add(10,10,2);
    check(end(P::$calls)===[['PRODUCT_ID'=>10,'QUANTITY'=>2],['SITE_ID'=>'s1']],'simple ID and quantity only');
    check(end(B::$loads)===[7,'s1'],'FUSER and current site');
    S::add(20,21,3);
    check(end(P::$calls)[0]['PRODUCT_ID']===21,'selected SKU added, not parent');
    $count=count(P::$calls);
    foreach ([[20,20,1],[10,21,1],[20,10,1],[30,30,1],[20,22,1],[40,40,1],[99,99,1],[20,21,0],[20,21,6]] as $args)
        failure(fn()=>S::add(...$args),\DomainException::class,'invalid selection '.implode(',',$args));
    check(count(P::$calls)===$count,'invalid selection never contacts provider');
    B::$items=[new Item(21,3),new Item(21,9,'Y')];
    failure(fn()=>S::add(20,21,3),\DomainException::class,'existing quantity included');
    S::add(20,21,2);
    check(end(P::$calls)[0]['QUANTITY']===2,'available remaining quantity; delayed items excluded');
    $saves=B::$saves;
    P::$allow=false;
    failure(fn()=>S::add(10,10,1),\DomainException::class,'provider rejects');
    check(B::$saves===$saves,'provider rejection not saved');
    P::$allow=true;B::$saveOk=false;
    failure(fn()=>S::add(10,10,1),\RuntimeException::class,'save failure reported');
    \Bitrix\Main\Loader::$fail=true;
    failure(fn()=>S::add(10,10,1),\RuntimeException::class,'required module missing');
    echo "BASKET SERVICE TESTS OK\n";
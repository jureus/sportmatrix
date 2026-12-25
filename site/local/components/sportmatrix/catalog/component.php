<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
if (!\Bitrix\Main\Loader::includeModule('sportmatrix.shop')) {
    ShowError('Модуль магазина не подключён.');
    return;
}
use SportMatrix\Shop\Catalog;
use SportMatrix\Shop\Filters;
global $APPLICATION;
$path=(string)parse_url($_SERVER['REQUEST_URI']??'/catalog/',PHP_URL_PATH);
$id=(int)Filters::text($_GET,'id',10);$section=Filters::text($_GET,'section');$invalid=false;
if(preg_match('#^/catalog/product/([1-9][0-9]*)(?:/[a-z0-9_-]+)?/?$#D',$path,$m)){$id=(int)$m[1];$section='';}
elseif(preg_match('#^/catalog/section/([a-z0-9_-]+)/?$#D',$path,$m)){$section=$m[1];$id=0;}
elseif(!in_array($path,['/catalog/','/catalog','/catalog/index.php'],true))$invalid=true;
$sections=Catalog::sections();$current=null;foreach($sections as $s)if($section!==''&&$s['CODE']===$section){$current=$s;break;}
$arResult=['SECTIONS'=>$sections,'CURRENT'=>$current,'FILTER'=>Filters::read($_GET),'MODE'=>'list','CRUMBS'=>[['Главная','/'],['Каталог','/catalog/']]];
if($invalid||(!$id&&$section!==''&&!$current))$arResult['MODE']='404';
elseif($id>0){$p=Catalog::items($id,'','',1)[0]??null;if(!$p)$arResult['MODE']='404';else{$arResult['MODE']='detail';$arResult['PRODUCT']=$p;$current=$sections[(int)$p['IBLOCK_SECTION_ID']]??null;$arResult['CURRENT']=$current;$related=Catalog::items(0,$current['CODE']??'','',0);$arResult['RELATED']=array_slice(array_values(array_filter($related,static fn($r)=>(int)$r['ID']!==$id)),0,4);}}
else{$f=$arResult['FILTER'];$pool=Catalog::items(0,$section,$f['q'],0);$arResult['OPTIONS']=Filters::options($pool);$items=array_values(array_filter($pool,static fn($p)=>Filters::match($p,$f)));Filters::sort($items,$f['sort']);$arResult['COUNT']=count($items);$arResult['PAGES']=max(1,(int)ceil(count($items)/12));$arResult['PAGE']=min($f['page'],$arResult['PAGES']);$arResult['ITEMS']=array_slice($items,($arResult['PAGE']-1)*12,12);}
$chain=[];$seen=[];while($current&&!isset($seen[$current['ID']])){$seen[$current['ID']]=true;$chain[]=[$current['NAME'],Catalog::sectionUrl($current['CODE'])];$current=$sections[(int)$current['IBLOCK_SECTION_ID']]??null;}$arResult['CRUMBS']=array_merge($arResult['CRUMBS'],array_reverse($chain));
$arResult['TITLE']=match($arResult['MODE']){'404'=>'Страница не найдена','detail'=>$arResult['PRODUCT']['NAME'],default=>$arResult['CURRENT']['NAME']??'Каталог спортивного питания'};
if($arResult['MODE']==='404'){\CHTTP::SetStatus('404 Not Found');define('ERROR_404','Y');}
$APPLICATION->SetTitle($arResult['TITLE']);$this->IncludeComponentTemplate();

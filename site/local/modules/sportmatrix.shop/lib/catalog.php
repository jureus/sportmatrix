<?php
namespace SportMatrix\Shop;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
final class Catalog {
 public static function esc($v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
 public static function block(string $code): int {
  static $ids=[];
  if(isset($ids[$code]))return $ids[$code];
  if(!\Bitrix\Main\Loader::includeModule('iblock'))return 0;
  $r=\CIBlock::GetList([],['CODE'=>$code,'ACTIVE'=>'Y','SITE_ID'=>SITE_ID,'MIN_PERMISSION'=>'R'])->Fetch();
  return $ids[$code]=(int)($r['ID']??0);
 }
 public static function sections(): array {
  if(!$ib=self::block('sm_products'))return [];
  static $out=null;if($out!==null)return $out;
  $rs=\CIBlockSection::GetList(['LEFT_MARGIN'=>'ASC'],['IBLOCK_ID'=>$ib,'GLOBAL_ACTIVE'=>'Y','CHECK_PERMISSIONS'=>'Y'],false,['ID','NAME','CODE','DEPTH_LEVEL','IBLOCK_SECTION_ID']);$out=[];
  while($r=$rs->Fetch())$out[(int)$r['ID']]=$r;return $out;
 }
 public static function items(int $id=0,string $section='',string $query='',int $limit=60,array $ids=[]): array {
  if(!\Bitrix\Main\Loader::includeModule('catalog')||!($ib=self::block('sm_products')))return [];
  $sections=self::sections();$filter=['IBLOCK_ID'=>$ib,'ACTIVE'=>'Y','ACTIVE_DATE'=>'Y','CHECK_PERMISSIONS'=>'Y','MIN_PERMISSION'=>'R'];
  if($id>0)$filter['ID']=$id;elseif($ids)$filter['ID']=$ids;
  if($section!==''){$sid=0;foreach($sections as $s)if($s['CODE']===$section){$sid=(int)$s['ID'];break;}if(!$sid)return [];$filter['SECTION_ID']=$sid;$filter['INCLUDE_SUBSECTIONS']='Y';}
  $brandNames=[];if($b=self::block('sm_brands')){$rs=\CIBlockElement::GetList([],['IBLOCK_ID'=>$b,'ACTIVE'=>'Y','CHECK_PERMISSIONS'=>'Y'],false,false,['ID','NAME']);while($r=$rs->Fetch())$brandNames[(int)$r['ID']]=$r['NAME'];}
  $rs=\CIBlockElement::GetList(['SORT'=>'ASC','ID'=>'ASC'],$filter,false,false,['ID','NAME','CODE','IBLOCK_ID','IBLOCK_SECTION_ID','PREVIEW_PICTURE','DETAIL_PICTURE','PREVIEW_TEXT','DETAIL_TEXT','SHOW_COUNTER','PROPERTY_BRAND','PROPERTY_COUNTRY','PROPERTY_FORM','PROPERTY_GOAL','PROPERTY_PACKAGE','PROPERTY_SOURCE_URL']);
  $items=[];$priceIds=[];$offerBlock=self::block('sm_offers');
  while($r=$rs->Fetch()){
   $r['BRAND_ID']=(int)($r['PROPERTY_BRAND_VALUE']??0);
   $r['BRAND']=$brandNames[(int)($r['PROPERTY_BRAND_VALUE']??0)]??'';
   if($query!==''&&mb_stripos($r['NAME'].' '.$r['BRAND'],$query)===false)continue;
   $r['SECTION']=$sections[(int)$r['IBLOCK_SECTION_ID']]['NAME']??'';$r['CATEGORY']=$r['SECTION'];
   $s=$sections[(int)$r['IBLOCK_SECTION_ID']]??null;while($s){if($s['CODE']==='protein'){$r['CATEGORY']='Протеин';break;}$s=$sections[(int)$s['IBLOCK_SECTION_ID']]??null;}
   $r['IMAGE']=\CFile::GetPath((int)($r['PREVIEW_PICTURE']?:$r['DETAIL_PICTURE']))?:'';$r['OFFERS']=[];
   $priceIds[]=(int)$r['ID'];$items[]=$r;if($limit>0&&count($items)>=$limit)break;
  }
  if($offerBlock&&$priceIds){$parents=$priceIds;$byParent=[];
   foreach(array_chunk($parents,200) as $chunk){$os=\CIBlockElement::GetList(['SORT'=>'ASC','ID'=>'ASC'],['IBLOCK_ID'=>$offerBlock,'ACTIVE'=>'Y','ACTIVE_DATE'=>'Y','CHECK_PERMISSIONS'=>'Y','PROPERTY_CML2_LINK'=>$chunk],false,false,['ID','NAME','IBLOCK_ID','PROPERTY_CML2_LINK','PROPERTY_FLAVOR','PROPERTY_PACKAGE']);while($o=$os->Fetch()){$byParent[(int)$o['PROPERTY_CML2_LINK_VALUE']][]=$o;$priceIds[]=(int)$o['ID'];}}
   foreach($items as &$r)$r['OFFERS']=$byParent[(int)$r['ID']]??[];unset($r);
  }
  $base=\CCatalogGroup::GetBaseGroup();$prices=[];$stock=[];
  if($priceIds){$res=\Bitrix\Catalog\ProductTable::getList(['select'=>['ID','AVAILABLE','QUANTITY'],'filter'=>['@ID'=>$priceIds]]);while($p=$res->fetch())$stock[(int)$p['ID']]=$p;
   // Respect price-type access permissions for the current visitor.
   $allowed=false;global $USER;$groups=is_object($USER)?array_map('intval',$USER->GetUserGroupArray()):[2];if(is_object($USER)&&$USER->IsAdmin())$allowed=true;
   if($base){$gr=(new \CCatalogGroup)->GetGroupsList(['CATALOG_GROUP_ID'=>(int)$base['ID'],'BUY'=>'N']);while($g=$gr->Fetch())if(in_array((int)$g['GROUP_ID'],$groups,true))$allowed=true;}
   if($base&&$allowed){$res=\Bitrix\Catalog\PriceTable::getList(['select'=>['PRODUCT_ID','PRICE','CURRENCY'],'filter'=>['@PRODUCT_ID'=>$priceIds,'=CATALOG_GROUP_ID'=>(int)$base['ID'],'=CURRENCY'=>'RUB']]);while($p=$res->fetch())$prices[(int)$p['PRODUCT_ID']]=(float)$p['PRICE'];}
  }
  foreach($items as &$r){$id=(int)$r['ID'];$r['PRICE']=$prices[$id]??null;$r['QUANTITY']=(float)($stock[$id]['QUANTITY']??0);$r['AVAILABLE']=($stock[$id]['AVAILABLE']??'N')==='Y';$r['FROM']=false;
   if($r['OFFERS']){$vals=[];$r['AVAILABLE']=false;foreach($r['OFFERS'] as &$o){$oid=(int)$o['ID'];$o['PRICE']=$prices[$oid]??null;$o['QUANTITY']=(float)($stock[$oid]['QUANTITY']??0);$o['AVAILABLE']=($stock[$oid]['AVAILABLE']??'N')==='Y';if($o['PRICE']!==null)$vals[]=$o['PRICE'];if($o['AVAILABLE'])$r['AVAILABLE']=true;}unset($o);$r['PRICE']=$vals?min($vals):null;$r['FROM']=count(array_unique($vals))>1;}
  }unset($r);return $items;
 }
 public static function itemsByIds(array $ids): array {
  $ids=array_values(array_unique(array_filter($ids,static fn($id)=>is_int($id)&&$id>0)));
  return $ids?self::items(0,'','',0,$ids):[];
 }
 public static function sectionUrl(string $code): string { return preg_match('/^[a-z0-9_-]+$/D',$code)?'/catalog/section/'.$code.'/':'/catalog/?'.http_build_query(['section'=>$code]); }
 public static function productUrl(array $p): string { $code=(string)($p['CODE']??''); return '/catalog/product/'.(int)$p['ID'].'/'.(preg_match('/^[a-z0-9_-]+$/D',$code)?$code.'/':''); }
 public static function price(?float $price,bool $from=false): string {return $price===null?'Цена уточняется':($from?'от ':'').number_format($price,($price==floor($price)?0:2),',',' ').' ₽';}
 /** @deprecated Use ProductCard::render() in the presentation layer. */
 public static function card(array $p): void { ProductCard::render($p); }
}

<?php
namespace SportMatrix\Shop;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
final class Filters {
 public static function text(array $data,string $key,int $limit=100): string {return is_string($data[$key]??null)?mb_substr(trim($data[$key]),0,$limit):'';}
 public static function number(array $data,string $key): ?float { $v=self::text($data,$key,20);return preg_match('/^\d{1,9}(?:[.,]\d{1,2})?$/D',$v)?(float)str_replace(',','.',$v):null; }
 public static function read(array $data): array {
  $out=['q'=>self::text($data,'q'),'brand'=>[],'form'=>self::text($data,'form'),'country'=>self::text($data,'country'),'goal'=>self::text($data,'goal'),'min'=>self::number($data,'min'),'max'=>self::number($data,'max'),'stock'=>self::text($data,'stock')==='1','sort'=>self::text($data,'sort'),'page'=>max(1,(int)self::text($data,'page',9))];
  foreach(array_slice((array)($data['brand']??[]),0,50) as $b)if(is_scalar($b)&&ctype_digit((string)$b)&&(int)$b>0)$out['brand'][]=(int)$b;
  $out['brand']=array_unique($out['brand']);if(!in_array($out['sort'],['popular','price_asc','price_desc','name','default'],true))$out['sort']='default';
  if($out['min']!==null&&$out['max']!==null&&$out['min']>$out['max'])[$out['min'],$out['max']]=[$out['max'],$out['min']];return $out;
 }
 public static function match(array $p,array $f): bool {
  if($f['brand']&&!in_array($p['BRAND_ID'],$f['brand'],true))return false;
  foreach(['form','country','goal'] as $k)if($f[$k]!==''&&($p['PROPERTY_'.strtoupper($k).'_VALUE']??'')!==$f[$k])return false;
  foreach($p['OFFERS']?:[$p] as $o){if($f['stock']&&!$o['AVAILABLE'])continue;$price=$o['PRICE'];if($f['min']!==null&&($price===null||$price<$f['min']))continue;if($f['max']!==null&&($price===null||$price>$f['max']))continue;return true;}return false;
 }
 public static function sort(array &$items,string $sort): void {
  if($sort==='default')return;
  usort($items,static function($a,$b)use($sort){$cmp=match($sort){'popular'=>(int)$b['SHOW_COUNTER']<=>(int)$a['SHOW_COUNTER'],'name'=>strnatcasecmp(mb_strtolower($a['NAME']),mb_strtolower($b['NAME'])),'price_asc','price_desc'=>($a['PRICE']===null||$b['PRICE']===null)?(($a['PRICE']===null)<=>($b['PRICE']===null)):($sort==='price_asc'?$a['PRICE']<=>$b['PRICE']:$b['PRICE']<=>$a['PRICE']),default=>0};return $cmp?:((int)$a['ID']<=>(int)$b['ID']);});
 }
 public static function options(array $items): array { $out=['brand'=>[],'form'=>[],'country'=>[],'goal'=>[]];foreach($items as $p){if($p['BRAND_ID']&&$p['BRAND'])$out['brand'][$p['BRAND_ID']]=$p['BRAND'];foreach(['form','country','goal'] as $k){$v=$p['PROPERTY_'.strtoupper($k).'_VALUE']??'';if(is_string($v)&&$v!=='')$out[$k][$v]=$v;}}foreach($out as &$v)natcasesort($v);return $out;}
 public static function url(string $base,array $f,int $page=1): string { $q=['q'=>$f['q'],'brand'=>$f['brand'],'form'=>$f['form'],'country'=>$f['country'],'goal'=>$f['goal'],'min'=>$f['min'],'max'=>$f['max'],'stock'=>$f['stock']?'1':'','sort'=>$f['sort']==='default'?'':$f['sort'],'page'=>$page>1?$page:''];$q=array_filter($q,static fn($v)=>$v!==null&&$v!==''&&$v!==[]);return $base.($q?(str_contains($base,'?')?'&':'?').http_build_query($q):'');}
}

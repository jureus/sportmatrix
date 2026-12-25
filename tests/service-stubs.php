<?php
/** Test doubles only. Do not copy to website. */
namespace SportMatrix\Shop {
    final class Catalog {
        public static function items(int $id,string $s='',string $q='',int $limit=1): array {
            return $id>0&&$id<=150?[['ID'=>$id]]:[];
        }
        public static function itemsByIds(array $ids):array {
            return array_values(array_filter(array_map(static fn($id)=>self::items($id)[0]??null,$ids)));
        }
        public static function esc($value):string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
        public static function productUrl($p):string{return '/catalog/product/'.(int)$p['ID'].'/';}
        public static function price($p,$f=false):string{return $p.' ₽';}
    }
    class TestResult {
        public function __construct(private bool $ok,private int $id=1){}
        public function isSuccess():bool{return $this->ok;}
        public function getId():int{return $this->id;}
    }
    class Cursor {
        public function __construct(private array $rows){}
        public function fetch(){return array_shift($this->rows)??false;}
    }
    final class FavoriteTable {
        public static array $rows=[];
        public static bool $fail=false;
        public static function getList(array $params):Cursor {
            $uid=$params['filter']['=USER_ID'];$rows=array_values(array_filter(self::$rows,static fn($r)=>$r['USER_ID']===$uid));
            return new Cursor(array_slice($rows,0,$params['limit']));
        }
        private static function k($key):string{return $key['USER_ID'].':'.$key['PRODUCT_ID'];}
        public static function getByPrimary($key):Cursor{return new Cursor(isset(self::$rows[self::k($key)])?[self::$rows[self::k($key)]]:[]);}
        public static function add($fields):TestResult{
            if(self::$fail)return new TestResult(false);
            self::$rows[self::k($fields)]=$fields;return new TestResult(true);
        }
        public static function delete($key):TestResult{
            unset(self::$rows[self::k($key)]);return new TestResult(true);
        }
    }
    final class FeedbackTable {
        public static array $rows=[];
        public static bool $fail=false;
        public static int $reads=0;
        public static function add($fields):TestResult{
            if(self::$fail)return new TestResult(false);
            self::$rows[]=$fields+['ID'=>1];return new TestResult(true,1);
        }
        public static function getList($params):Cursor{self::$reads++;return new Cursor(self::$rows);}
    }
}
namespace Bitrix\Main\Type {class DateTime {public function __toString():string{return '2026-12-25 00:00:00';}}}
namespace {
    class MockSession {
        public array $values=[];
        public function set($k,$v):void{$this->values[$k]=$v;}
        public function get($k){return $this->values[$k]??null;}
        public function remove($k):void{unset($this->values[$k]);}
    }
}

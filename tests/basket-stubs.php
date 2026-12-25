<?php
/**
 * Test double only; tests own service policy and provider/save call boundary.
 * Does not simulate Bitrix storage, request dispatch, discounts, restrictions or SQL.
 */
namespace Bitrix\Main {
    class Loader { public static bool $fail = false; public static function includeModule($id): bool { return !self::$fail; } }
}
namespace Bitrix\Catalog {
    class ProductTable {
        const TYPE_PRODUCT=1;
        const TYPE_SKU=3;
        const TYPE_OFFER=4;
        public static array $types=[10=>1,20=>3,21=>4,22=>4,30=>3,31=>4,40=>1];
        public static function getById(int $id): object {
            return new class($id) {
                public function __construct(private int $id) {}
                public function fetch(): array|false {
                    $type = ProductTable::$types[$this->id] ?? null;
                    return $type===null?false:['TYPE'=>$type];
                }
            };
        }
    }
}
namespace Bitrix\Sale {
    class Result {
        public function __construct(private bool $ok) {}
        public function isSuccess(): bool { return $this->ok; }
    }
    class Item {
        public function __construct(private int $id, public float $quantity, private string $delay='N') {}
        public function getProductId(): int { return $this->id; }
        public function getQuantity(): float { return $this->quantity; }
        public function getField($name): string { return $this->delay; }
    }
    class Fuser {
        public static int $id=7;
        public static function getId(): int { return self::$id; }
    }
    class Basket extends \ArrayObject {
        public static array $items=[];
        public static array $loads=[];
        public static bool $saveOk=true;
        public static int $saves=0;
        public static function loadItemsForFUser($id,$site): self {
            self::$loads[]=[$id,$site];return new self(self::$items);
        }
        public function save(): Result { self::$saves++; return new Result(self::$saveOk); }
    }
}
namespace Bitrix\Catalog\Product {
    class Basket {
        public static bool $allow=true; public static array $calls=[];
        public static function addProductToBasket($basket,array $product,array $context): \Bitrix\Sale\Result {
            self::$calls[]=[$product,$context];return new \Bitrix\Sale\Result(self::$allow);
        }
    }
}
namespace SportMatrix\Shop {
    class Catalog {
        public static function items($id,$section,$query,$limit): array {
            $simple = ['ID'=>10, 'OFFERS'=>[], 'PRICE'=>100.0, 'AVAILABLE'=>true, 'QUANTITY'=>4];
            $offer = ['ID'=>21, 'PRICE'=>999.0, 'AVAILABLE'=>true, 'QUANTITY'=>5];
            $off = ['ID'=>22, 'PRICE'=>null, 'AVAILABLE'=>false, 'QUANTITY'=>0];
            $sku = ['ID'=>20, 'OFFERS'=>[$offer,$off], 'PRICE'=>999, 'AVAILABLE'=>true, 'QUANTITY'=>0];
            $inactive = ['ID'=>30, 'OFFERS'=>[], 'PRICE'=>100.0, 'AVAILABLE'=>true, 'QUANTITY'=>10];
            $unpriced = ['ID'=>40, 'OFFERS'=>[], 'PRICE'=>null, 'AVAILABLE'=>true, 'QUANTITY'=>8];
            return match ($id) {10=>[$simple],20=>[$sku],30=>[$inactive],40=>[$unpriced],default=>[]};
        }
    }
}

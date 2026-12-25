<?php
namespace SportMatrix\Shop;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\IntegerField;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
final class FavoriteTable extends DataManager
{
    public static function getTableName(): string {return 'sm_shop_favorite';}
    public static function getMap(): array
    {
        return [
            (new IntegerField('USER_ID'))->configurePrimary()->configureRequired(),
            (new IntegerField('PRODUCT_ID'))->configurePrimary()->configureRequired(),
        ];
    }
}

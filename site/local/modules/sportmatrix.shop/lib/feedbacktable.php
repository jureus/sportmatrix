<?php
namespace SportMatrix\Shop;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;
use Bitrix\Main\ORM\Fields\DatetimeField;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
final class FeedbackTable extends DataManager
{
    public static function getTableName(): string {return 'sm_shop_feedback';}
    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))->configurePrimary()->configureAutocomplete(),
            (new IntegerField('USER_ID'))->configureRequired(),
            (new StringField('NAME'))->configureSize(80)->configureRequired(),
            (new StringField('EMAIL'))->configureSize(254)->configureRequired(),
            (new TextField('MESSAGE'))->configureRequired(),
            (new DatetimeField('CREATED_AT'))->configureRequired(),
        ];
    }
}

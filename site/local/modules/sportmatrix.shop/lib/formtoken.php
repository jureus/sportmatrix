<?php
namespace SportMatrix\Shop;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
final class FormToken
{
    /** Keep Bitrix token name/value; repeated forms should not duplicate DOM IDs. */
    public static function field(): string
    {
        return str_replace(' id="sessid"','',\bitrix_sessid_post());
    }
}

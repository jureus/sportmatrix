<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;

Loader::registerAutoLoadClasses('sportmatrix.shop', [
    'SportMatrix\\Shop\\Catalog' => 'lib/catalog.php',
    'SportMatrix\\Shop\\Filters' => 'lib/filters.php',
    'SportMatrix\\Shop\\ProductCard' => 'lib/productcard.php',
    'SportMatrix\\Shop\\BasketService' => 'lib/basketservice.php',
    'SportMatrix\\Shop\\FavoriteService' => 'lib/favoriteservice.php',
    'SportMatrix\\Shop\\FeedbackService' => 'lib/feedbackservice.php',
    'SportMatrix\\Shop\\FavoriteTable' => 'lib/favoritetable.php',
    'SportMatrix\\Shop\\FeedbackTable' => 'lib/feedbacktable.php',
    'SportMatrix\\Shop\\Schema' => 'lib/schema.php',
    'SportMatrix\\Shop\\FormToken' => 'lib/formtoken.php',
]);

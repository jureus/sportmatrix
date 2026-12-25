<?php
namespace SportMatrix\Shop;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

/** Presentation adapter. Data access belongs to Catalog. */
final class ProductCard
{
    public static function render(array $p,bool $showFavorite=true): void
    {
        require __DIR__.'/../views/product-card.php';
    }
}

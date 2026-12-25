<?php
namespace SportMatrix\Shop;

use Bitrix\Catalog\Product\Basket as CatalogBasket;
use Bitrix\Catalog\ProductTable;
use Bitrix\Main\Loader;
use Bitrix\Sale\Basket;
use Bitrix\Sale\Fuser;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

/**
 * Adds only a sellable item of the requested SportMatrix product.
 * Pricing and the final eligibility check remain with the catalog provider.
 */
final class BasketService
{
    public static function positiveInt($value, int $max = 2147483647): int
    {
        if ((!is_string($value) && !is_int($value))
            || !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$value)
            || (int)$value > $max) {
            throw new \DomainException('Некорректное значение товара или количества.');
        }
        return (int)$value;
    }

    public static function add(int $parentId, int $productId, int $quantity): void
    {
        if ($parentId < 1 || $productId < 1 || $quantity < 1 || $quantity > 999) {
            throw new \DomainException('Некорректное значение товара или количества.');
        }
        foreach (['iblock', 'catalog', 'sale'] as $module) {
            if (!Loader::includeModule($module)) throw new \RuntimeException('Module unavailable: '.$module);
        }

        // Catalog::items checks active dates, IBlock, element read permissions, and visible RUB prices.
        $parent = Catalog::items($parentId, '', '', 1)[0] ?? null;
        if (!$parent || (int)$parent['ID'] !== $parentId) {
            throw new \DomainException('Товар не найден.');
        }
        $row = null;
        $expectedType = ProductTable::TYPE_PRODUCT;
        if ($parent['OFFERS']) {
            $expectedType = ProductTable::TYPE_OFFER;
            foreach ($parent['OFFERS'] as $offer) {
                if ((int)$offer['ID'] === $productId) {
                    $row = $offer;
                    break;
                }
            }
        } elseif ($parentId === $productId) {
            $row = $parent;
        }
        // An SKU parent whose offers are all inactive must never become a simple item.
        $catalogRow = ProductTable::getById($productId)->fetch();
        if (!$row || !$catalogRow || (int)$catalogRow['TYPE'] !== $expectedType) {
            throw new \DomainException('Выберите доступный вариант этого товара.');
        }
        if (!$row['AVAILABLE'] || $row['PRICE'] === null) {
            throw new \DomainException('Товар недоступен для покупки.');
        }

        $basket = Basket::loadItemsForFUser(Fuser::getId(), SITE_ID);
        $currentQuantity = 0.0;
        foreach ($basket as $item) {
            if ((int)$item->getProductId() === $productId && $item->getField('DELAY') !== 'Y') {
                $currentQuantity += (float)$item->getQuantity();
            }
        }
        $stock = max(0, (int)floor((float)$row['QUANTITY']));
        if ($currentQuantity + $quantity > $stock) {
            throw new \DomainException('Недостаточно товара на складе с учётом уже добавленного количества.');
        }

        // Do not accept client price, discount, stock, user or site ID.
        $result = CatalogBasket::addProductToBasket(
            $basket,
            ['PRODUCT_ID' => $productId, 'QUANTITY' => $quantity],
            ['SITE_ID' => SITE_ID]
        );
        if (!$result->isSuccess()) {
            throw new \DomainException('Каталог не разрешил добавить товар. Проверьте цену, остаток и доступность.');
        }
        if (!$basket->save()->isSuccess()) {
            throw new \RuntimeException('Basket save failed.');
        }
    }
}

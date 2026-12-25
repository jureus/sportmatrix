<?php
namespace SportMatrix\Shop;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
final class FavoriteService
{
    private const LIMIT=100;
    private const GUEST_KEY='SM24_FAVORITES_GUEST';

    public static function guestIds($session): array
    {
        $ids=$session->get(self::GUEST_KEY);
        if (!is_array($ids)) return [];
        $out=[];
        foreach ($ids as $id) {
            if (is_int($id) && $id>0) $out[$id]=$id;
            if (count($out)>=self::LIMIT) break;
        }
        return array_values($out);
    }

    private static function userIds(int $userId): array
    {
        $out=[];
        $rs=FavoriteTable::getList([
            'select'=>['PRODUCT_ID'],'filter'=>['=USER_ID'=>$userId],
            'order'=>['PRODUCT_ID'=>'ASC'],'limit'=>self::LIMIT,
        ]);
        while ($row=$rs->fetch()) $out[]=(int)$row['PRODUCT_ID'];
        return $out;
    }

    private static function insert(int $userId,int $productId): void
    {
        $key=['USER_ID'=>$userId,'PRODUCT_ID'=>$productId];
        if (FavoriteTable::getByPrimary($key)->fetch()) return;
        try {
            $result=FavoriteTable::add($key);
            if ($result->isSuccess()) return;
        } catch (\Throwable $e) {
            // A concurrent duplicate is idempotent. Do not mask other failures.
            if (FavoriteTable::getByPrimary($key)->fetch()) return;
            throw $e;
        }
        if (!FavoriteTable::getByPrimary($key)->fetch()) throw new \RuntimeException('Favorite save failed');
    }

    /** Merge a guest list into the current account; any failed merge leaves guest items in session. */
    public static function mergeGuest(int $userId,$session): void
    {
        if ($userId<1) return;
        $guest=self::guestIds($session);
        if (!$guest) return;
        $existing=self::userIds($userId);
        $valid=[];
        foreach (Catalog::itemsByIds($guest) as $p) $valid[(int)$p['ID']]=true;
        foreach ($guest as $id) {
            if (!isset($valid[$id]) || in_array($id,$existing,true)) continue;
            if (count($existing)>=self::LIMIT) throw new \DomainException('В избранном уже 100 товаров. Удалите лишние позиции.');
            self::insert($userId,$id);$existing[]=$id;
        }
        $session->remove(self::GUEST_KEY);
    }

    /** Read path does not mutate DB. Guest items remain separate until explicit POST merge. */
    public static function ids(int $userId,$session): array
    {
        return $userId>0?self::userIds($userId):self::guestIds($session);
    }

    public static function set(int $userId,$session,int $productId,bool $add): void
    {
        if ($productId<1) throw new \DomainException('Некорректный товар.');
        if ($add && !Catalog::items($productId,'','',1)) throw new \DomainException('Товар не найден.');
        $ids=self::ids($userId,$session);
        if ($add && !in_array($productId,$ids,true) && count($ids)>=self::LIMIT)
            throw new \DomainException('В избранном уже 100 товаров.');
        if ($userId>0) {
            if ($add) self::insert($userId,$productId);
            else {
                $key=['USER_ID'=>$userId,'PRODUCT_ID'=>$productId];
                if (FavoriteTable::getByPrimary($key)->fetch() && !FavoriteTable::delete($key)->isSuccess())
                    throw new \RuntimeException('Favorite remove failed');
            }
        } else {
            if ($add && !in_array($productId,$ids,true)) $ids[]=$productId;
            elseif (!$add) $ids=array_values(array_diff($ids,[$productId]));
            $session->set(self::GUEST_KEY,$ids);
        }
    }
}

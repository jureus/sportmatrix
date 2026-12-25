<?php
namespace SportMatrix\Shop;
use Bitrix\Main\Application;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
/** Additive, idempotent install. Existing rows are never removed. MySQL/MariaDB only. */
final class Schema
{
    public static function ensure(): void
    {
        $conn=Application::getConnection();
        if ($conn->getType()!=='mysql') throw new \RuntimeException('SportMatrix v2.4 schema requires MySQL/MariaDB');
        $tables=[
            [FavoriteTable::class,['USER_ID','PRODUCT_ID'],['USER_ID','PRODUCT_ID']],
            [FeedbackTable::class,['ID','USER_ID','NAME','EMAIL','MESSAGE','CREATED_AT'],['ID']],
        ];
        // Verify all already-existing tables before creating any new ones.
        foreach ($tables as [$class,$columns,$primary]) {
            $name=$class::getTableName();
            if ($conn->isTableExists($name)) self::verify($conn,$name,$columns,$primary);
        }
        foreach ($tables as [$class,$columns,$primary]) {
            $name=$class::getTableName();
            if (!$conn->isTableExists($name)) {
                $class::getEntity()->createDbTable();
                echo 'SCHEMA CREATED '.$name.PHP_EOL;
            }
            self::verify($conn,$name,$columns,$primary);
            echo 'SCHEMA OK '.$name.PHP_EOL;
        }
    }

    private static function verify($conn,string $name,array $columns,array $primary): void
    {
        if (!$conn->isTableExists($name)) throw new \RuntimeException('Missing table: '.$name);
        $actual=array_map('strtoupper',array_keys($conn->getTableFields($name)));
        sort($actual);sort($columns);
        if ($actual!==$columns || strtoupper((string)$conn->getIndexName($name,$primary,true))!=='PRIMARY') {
            throw new \RuntimeException('Schema collision: '.$name.' (columns or primary key differ)');
        }
    }
}

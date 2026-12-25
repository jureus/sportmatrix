<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;
use Bitrix\Main\ModuleManager;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class sportmatrix_shop extends CModule
{
    public $MODULE_ID = 'sportmatrix.shop';

    public function __construct()
    {
        require __DIR__.'/version.php';
        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = Loc::getMessage('SM_SHOP_NAME') ?: 'SportMatrix Shop';
        $this->MODULE_DESCRIPTION = Loc::getMessage('SM_SHOP_DESCRIPTION') ?: 'SportMatrix application services';
        $this->PARTNER_NAME = 'SportMatrix';
        $this->PARTNER_URI = 'https://sportmatrix.ru/';
    }

    public function DoInstall()
    {
        if (PHP_VERSION_ID < 80100) {
            throw new RuntimeException('PHP 8.1+ required');
        }
        foreach (['iblock', 'catalog', 'currency', 'sale'] as $id) {
            if (!Loader::includeModule($id)) {
                throw new RuntimeException('Required Bitrix module unavailable: '.$id);
            }
        }
        if (!ModuleManager::isModuleInstalled($this->MODULE_ID)) {
            ModuleManager::registerModule($this->MODULE_ID);
        }
        if (!ModuleManager::isModuleInstalled($this->MODULE_ID)) {
            throw new RuntimeException('Module registration failed');
        }
    }

    public function DoUninstall()
    {
        // Never remove catalog data or public files here. Public entry points
        // are restored separately by the deployment rollback procedure.
        if (ModuleManager::isModuleInstalled($this->MODULE_ID)) {
            ModuleManager::unRegisterModule($this->MODULE_ID);
        }
    }
}

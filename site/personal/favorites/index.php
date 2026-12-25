<?php
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php';
use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use SportMatrix\Shop\Catalog;
use SportMatrix\Shop\ProductCard;
use SportMatrix\Shop\FavoriteService;
$APPLICATION->SetTitle('Избранное');
$session=Application::getInstance()->getSession();
$message=$session->get('SM24_FAVORITE_MESSAGE');$session->remove('SM24_FAVORITE_MESSAGE');
$userId=$USER->IsAuthorized()?(int)$USER->GetID():0;
$items=[];$ids=[];$guest=[];$error=false;
try {
    if (!Loader::includeModule('sportmatrix.shop')) throw new \RuntimeException('Module unavailable');
    $ids=FavoriteService::ids($userId,$session);
    foreach (Catalog::itemsByIds($ids) as $item) $items[(int)$item['ID']]=$item;
    if ($userId>0) $guest=FavoriteService::guestIds($session);
} catch (\Throwable $exception) {
    $error=true;
    AddMessage2Log('Favorite list failed: '.get_class($exception),'sportmatrix.shop');
}
$esc=static fn($x)=>htmlspecialchars((string)$x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<div class="wrap sm23-shop"><h1>Избранное</h1>
<?php if (is_array($message)): ?><p role="status" class="sm23-message<?= ($message['type']??'')==='error'?' sm23-message--error':'' ?>"><?= $esc($message['text']??'') ?></p><?php endif ?>
<?php if ($error): ?><p role="alert" class="sm23-message sm23-message--error">Не удалось загрузить список.</p>
<?php else: ?>
<?php if (!$userId): ?><p>Гостевой список хранится в текущей сессии. Войдите в аккаунт, чтобы сохранить избранное и перенести его в личный список.</p><p><a href="/personal/login/" class="btn outline">Войти</a></p><?php endif ?>
<?php if ($guest): ?><form method="post" action="/personal/favorites/action/" class="sm24-favorite-inline"><?= \SportMatrix\Shop\FormToken::field() ?><input type="hidden" name="operation" value="merge"><button type="submit" class="btn">Перенести гостевой список (<?= count($guest) ?>)</button></form><?php endif ?>
<?php if (!$ids): ?><p>Список пока пуст.</p><?php else: ?><div class="products sm24-favorite-grid">
<?php foreach($ids as $id): ?><div class="sm24-favorite-row"><?php if(isset($items[$id])) ProductCard::render($items[$id],false);else echo '<p>Товар больше недоступен.</p>'; ?>
<form action="/personal/favorites/action/" method="post" class="sm24-favorite-remove"><?= \SportMatrix\Shop\FormToken::field() ?><input type="hidden" name="operation" value="remove"><input type="hidden" name="product_id" value="<?= (int)$id ?>"><button class="btn outline" type="submit">Удалить из избранного</button></form></div><?php endforeach ?>
</div><?php endif ?>
<?php endif ?><p><a class="btn outline" href="/catalog/">В каталог</a></p></div>
<?php require $_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php'; ?>

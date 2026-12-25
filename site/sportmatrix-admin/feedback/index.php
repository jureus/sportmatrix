<?php
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
use Bitrix\Main\Loader;
use SportMatrix\Shop\FeedbackTable;
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if (!$USER->IsAuthorized() || !$USER->IsAdmin()) {http_response_code(403);exit('Доступ запрещён.');}
$esc=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$page=filter_var($_GET['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000]])?:1;
$rows=[];$error=false;
try {
    if (!Loader::includeModule('sportmatrix.shop')) throw new \RuntimeException('Module unavailable');
    $rs=FeedbackTable::getList(['select'=>['ID','USER_ID','NAME','EMAIL','MESSAGE','CREATED_AT'],'order'=>['ID'=>'DESC'],'limit'=>51,'offset'=>($page-1)*50]);
    while ($row=$rs->fetch()) $rows[]=$row;
} catch (\Throwable $e) {$error=true;AddMessage2Log('Feedback list failed: '.get_class($e),'sportmatrix.shop');}
$next=count($rows)>50;if($next)array_pop($rows);
?>
<!doctype html><html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Учебные обращения SportMatrix</title><style>body{font:16px/1.5 system-ui,sans-serif;margin:24px;color:#202020}main{max-width:1000px}article{border:1px solid #ccc;margin:16px 0;padding:16px;border-radius:4px;overflow-wrap:anywhere}nav{display:flex;gap:20px}</style></head><body><main>
<h1>Учебные обращения SportMatrix</h1><p>Доступно только администраторам. Тестовые записи не отправляются по email.</p>
<nav><a href="/bitrix/admin/">Администрирование</a><a href="/contacts/">Форма обратной связи</a></nav>
<?php if($error): ?><p>Не удалось загрузить обращения.</p><?php elseif(!$rows): ?><p>Обращений нет.</p><?php else: foreach($rows as $row): ?>
<article><h2>№ <?= (int)$row['ID'] ?></h2><p><?= $esc($row['CREATED_AT']) ?> · Пользователь: <?= (int)$row['USER_ID']?:'гость' ?></p><p><?= $esc($row['NAME']) ?> · <?= $esc($row['EMAIL']) ?></p><p><?= nl2br($esc($row['MESSAGE'])) ?></p></article>
<?php endforeach;endif ?>
<nav><?php if($page>1): ?><a href="?page=<?= $page-1 ?>">Предыдущая</a><?php endif ?><?php if($next): ?><a href="?page=<?= $page+1 ?>">Следующая</a><?php endif ?></nav></main></body></html>

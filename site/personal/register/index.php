<?php
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php';
$APPLICATION->SetTitle('Регистрация');
?>
<div class="wrap sm23-shop">
<h1>Регистрация</h1>
<p>Для тестирования используйте отдельную учебную учётную запись.</p>
<?php if ($USER->IsAuthorized()): ?>
<p>Вы уже авторизованы. <a href="/personal/">Перейти в личный кабинет</a></p>
<?php else:
    $APPLICATION->IncludeComponent('bitrix:main.register', '', [
        'SHOW_FIELDS' => ['NAME','LAST_NAME','EMAIL'],
        'REQUIRED_FIELDS' => ['EMAIL'],
        'AUTH' => 'Y',
        'USE_BACKURL' => 'N',
        'SUCCESS_PAGE' => '/personal/',
        'SET_TITLE' => 'N',
    ], false);
    ?>
    <p><a href="/personal/login/">Уже есть учётная запись? Войти</a></p>
<?php endif; ?>
</div>
<?php require $_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php'; ?>

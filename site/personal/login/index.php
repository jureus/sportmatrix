<?php
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php';
$APPLICATION->SetTitle('Вход');
?>
<div class="wrap sm23-shop">
<h1>Вход в личный кабинет</h1>
<?php if ($USER->IsAuthorized()): ?>
<p>Вы уже авторизованы. <a href="/personal/">Перейти в личный кабинет</a></p>
<?php else:
    $APPLICATION->IncludeComponent('bitrix:system.auth.form', '', [
        'REGISTER_URL' => '/personal/register/',
        'FORGOT_PASSWORD_URL' => '/personal/password/',
        'PROFILE_URL' => '/personal/',
        'SHOW_ERRORS' => 'Y',
    ], false);
    ?>
    <p><a href="/personal/register/">Зарегистрироваться</a></p>
<?php endif; ?>
</div>
<?php require $_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php'; ?>

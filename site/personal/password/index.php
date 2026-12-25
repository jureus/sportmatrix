<?php
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php';
$APPLICATION->SetTitle('Восстановление пароля');
?>
<div class="wrap sm23-shop">
<h1>Восстановление пароля</h1>
<?php $APPLICATION->IncludeComponent('bitrix:system.auth.forgotpasswd', '', ['AUTH_URL'=>'/personal/login/'], false); ?>
<p><a href="/personal/login/">Войти</a></p>
</div>
<?php require $_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php'; ?>

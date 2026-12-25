<?php
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php';
$APPLICATION->SetTitle('Контакты и обратная связь');
$session=\Bitrix\Main\Application::getInstance()->getSession();
$message=$session->get('SM24_FEEDBACK_MESSAGE');$session->remove('SM24_FEEDBACK_MESSAGE');
?>
<div class="wrap sm23-shop sm24-info"><h1>Контакты и обратная связь</h1>
<p>SportMatrix — учебный проект интернет-магазина спортивного питания. Реальных торговых точек, телефона и службы доставки у этого демонстрационного стенда нет.</p>
<h2>Написать тестовое обращение</h2>
<p>Форма сохраняет запись в учебной базе данных. Сообщение не отправляется по электронной почте и не предназначено для реальной консультации.</p>
<?php if(is_array($message)): ?><p role="status" class="sm23-message<?= ($message['type']??'')==='error'?' sm23-message--error':'' ?>"><?= htmlspecialchars((string)($message['text']??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></p><?php endif ?>
<form class="sm24-form" method="post" action="/contacts/send/">
<?= bitrix_sessid_post() ?>
<label>Имя (тестовое)<input type="text" name="name" maxlength="80" required autocomplete="off"></label>
<label>Тестовый email<input type="email" name="email" maxlength="254" required autocomplete="off" placeholder="student@example.test"></label>
<label>Сообщение<textarea name="message" minlength="10" maxlength="2000" rows="6" required></textarea></label>
<div class="sm24-trap" aria-hidden="true"><label>Оставьте пустым<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<label class="sm24-consent"><input type="checkbox" name="consent" value="Y" required>Подтверждаю, что ввожу только тестовые данные, и ознакомился с <a href="/privacy/">условиями учебной формы</a>.</label>
<button type="submit" class="btn">Сохранить обращение</button>
</form>
</div>
<?php require $_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php'; ?>

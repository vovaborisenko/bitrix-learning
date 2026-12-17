<?php

use Academy\Events\MasterclassTable;
use Academy\Events\ParticipantTable;
use Academy\Events\RegistrationService;
use Academy\Events\RegistrationTable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Bitrix\Main\Text\HtmlFilter;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Проверка заявок');

Loader::requireModule('academy.events');

$service = new RegistrationService();
$result = $service->register(
    3,
    (int)CurrentUser::get()->getId(),
    'anna@example.com',
    ['Анна Fred', 'Ret Grient', 'Greg Tom']
);

?>
<?php if ($result->isSuccess()): ?>
    <p>Заявка принята, номер <?= (int)$result->getId() ?></p>
<?php else: ?>
    <ul>
        <?php foreach ($result->getErrorMessages() as $message): ?>
            <li><?= HtmlFilter::encode($message) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';

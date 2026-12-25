<?php

use Academy\Events\Agent\ReminderAgent;
use Academy\Events\MasterclassTable;
use Academy\Events\ParticipantTable;
use Academy\Events\RegistrationService;
use Academy\Events\RegistrationTable;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Iblock\Elements\ElementEventsTable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Bitrix\Main\Text\HtmlFilter;
use Bitrix\Main\UserTable;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Проверка заявок');

Loader::requireModule('academy.events');

// $event = ElementEventsTable::query()
//     ->setSelect(['ID', 'VENUE'])
//     ->where('ID', 3)
//     ->fetchObject();

// $venueCode = (string)$event?->get('VENUE')?->getValue();
// $block = HighloadBlockTable::getList(['filter' => ['=NAME' => 'AcademyEventsVenue']])->fetch();
// $venueClass = HighloadBlockTable::compileEntity($block)->getDataClass();
// $venue = $venueClass::query()
//     ->setSelect(['UF_NAME'])
//     ->where('UF_XML_ID', $venueCode)
//     ->fetch();
// print_r($venue);
// die();

// $service = new RegistrationService();
// $result = $service->register(
//     3,
//     (int)CurrentUser::get()->getId(),
//     'anna@example.com',
//     ['Анна Fred', 'Ret Grient', 'Greg Tom']
// );

// ReminderAgent::run();

$registration = RegistrationTable::getByPrimary(2)->fetchObject();
$registration->setUfManagerNote('<img src=x onerror=alert(1)>');
$registration->save();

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

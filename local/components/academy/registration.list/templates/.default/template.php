<?php

use Academy\Events\RegistrationTable;
use Bitrix\Main\Text\HtmlFilter;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * @var array $arResult
 * @var CMain $APPLICATION
 */
?>
<?php if (!$arResult['IS_AUTHORIZED']): ?>
    <p>Войдите, чтобы увидеть заявки</p>
<?php elseif ($arResult['IS_FOBBIDEN']): ?>
    <p>Недостаточно прав</p>
<?php elseif (!count($arResult['REGISTRATIONS'])): ?>
    <p>Заявок пока нет</p>
<?php else: ?>
    <ul>
        <?php foreach ($arResult['STATS'] as $stat): ?>
            <li><?= HtmlFilter::encode($stat['STATUS']) ?>: <?= (int)$stat['CNT'] ?></li>
        <?php endforeach; ?>
    </ul>
    <?php foreach ($arResult['REGISTRATIONS'] as $registration):
        $status = $registration->getStatus();
        $venueCode = $registration->getEvent()?->get('VENUE')?->getValue();
        $venue = $arResult['VENUES'][$venueCode];
    ?>
        <div data-id="<?= (int)$registration->getId() ?>" class="academy-registration">
            <p>
                Заявка № <?= (int)$registration->getId() ?>
                <span class="events-status events-status--<?= HtmlFilter::encode(strtolower($status)) ?>"><?= HtmlFilter::encode($status) ?></span>
            </p>
            <p><?= HtmlFilter::encode($registration->getEvent()?->getName()) ?></p>

            <?php if ($venue): ?>
                <p><?= HtmlFilter::encode($venue['NAME']) . ', ' . HtmlFilter::encode($venue['CAPACITY']) . ' мест' ?></p>
            <?php else: ?>
                <p>Место проведения скоро появится</p>
            <?php endif; ?>

            <ul>
                <?php foreach ($registration->getParticipants() as $participant): ?>
                    <li><?= HtmlFilter::encode($participant->getName()) ?></li>
                <?php endforeach; ?>
            </ul>
            <p>
                <?php foreach ($registration->getMasterclasses() as $masterclass): ?>
                    <?= HtmlFilter::encode($masterclass->getTitle()) ?><br>
                <?php endforeach; ?>
            </p>
            <?php if ($status !== RegistrationTable::STATUS_CANCELLED): ?>
                <button type="button" class="js-registration-cancel-button">Отменить</button>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php
    $APPLICATION->IncludeComponent('bitrix:main.pagenavigation', '', [
        'NAV_OBJECT' => $arResult['NAVIGATION'],
        'SEF_MODE' => 'N',
    ]);
    ?>
<?php endif; ?>
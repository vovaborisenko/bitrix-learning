<?php

use Bitrix\Main\Text\HtmlFilter;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

/**
 * @var array $arResult
 * @var CMain $APPLICATION
 */
?>
<?php if (!$arResult['AUTHORIZED']): ?>
    <p>Войдите, чтобы увидеть заявки</p>
<?php else: ?>
    <?php foreach ($arResult['REGISTRATIONS'] as $registration): ?>
        <div class="academy-registration">
            <p>
                Заявка № <?= (int)$registration->getId() ?>
                <span class="events-status events-status--<?= HtmlFilter::encode(strtolower($registration->getStatus())) ?>"><?= HtmlFilter::encode($registration->getStatus()) ?></span>
            </p>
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
        </div>
    <?php endforeach; ?>
    <?php
    $APPLICATION->IncludeComponent('bitrix:main.pagenavigation', '', [
        'NAV_OBJECT' => $arResult['NAVIGATION'],
        'SEF_MODE' => 'N',
    ]);
    ?>
<?php endif; ?>
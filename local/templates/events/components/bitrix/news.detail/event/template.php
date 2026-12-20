<?php

use Bitrix\Main\Text\HtmlFilter;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * @var array $arResult
 */

$props = $arResult['DISPLAY_PROPERTIES'];
$templateData = [
    'BROWSER_TITLE' => $arResult['EVENT_DATE_TEXT'] !== ''
        ? $arResult['NAME'] . ' — ' . HtmlFilter::encode($arResult['EVENT_DATE_TEXT'])
        : $arResult['NAME'],
];
?>
<article class="event-card">
    <dl class="event-card__facts">
        <?php if ($arResult['EVENT_DATE_TEXT'] !== ''): ?>
            <dt>Дата и время</dt>
            <dd><?= HtmlFilter::encode($arResult['EVENT_DATE_TEXT']) ?></dd>
        <?php endif; ?>
        <?php foreach (['FORMAT', 'SEATS_LIMIT'] as $code): ?>
            <?php if (isset($props[$code])): ?>
                <dt><?= $props[$code]['NAME'] ?></dt>
                <dd><?= $props[$code]['DISPLAY_VALUE'] ?></dd>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($arResult['HOST']): ?>
            <dt>Ведущий</dt>
            <dd><a href="<?= HtmlFilter::encode($arResult['HOST']['URL']) ?>"><?=
                                                                                HtmlFilter::encode($arResult['HOST']['NAME'])
                                                                                ?></a></dd>
        <?php endif; ?>
    </dl>
    <div class="event-card__text"><?= $arResult['DETAIL_TEXT'] ?></div>
    <p><a href="<?= $arResult['LIST_PAGE_URL'] ?>">Вся афиша</a></p>
</article>
<form data-event-id="<?= $arResult['ID'] ?>" class="event-registration js-registration-form">
    <h2 class="event-registration__title">Записаться</h2>
    <p class="event-registration__message js-registration-message"></p>
    <label for="participants" class="event-registration__label">Участники, по одному на строку</label>
    <textarea name="participants" id="participants" class="event-registration__names"></textarea>
    <button class="event-registration__submit js-registration-submit">Записаться</button>
</form>
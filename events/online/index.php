<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Онлайн-мероприятия');
$APPLICATION->SetPageProperty('title', 'Афиша онлайн-мероприятий — ближайшие события');
$APPLICATION->SetPageProperty('description', 'Расписание ближайших онлайн-мероприятий и запись участников');
?>
<p class="events-lead"><a href="/events/">Вся афиша</a></p>
<?php
$GLOBALS['onlineFilter'] = ['PROPERTY_FORMAT_VALUE' => 'Онлайн'];
$APPLICATION->IncludeComponent(
    'bitrix:news.list',
    'afisha',
    [
        'IBLOCK_TYPE' => 'events',
        'IBLOCK_ID' => '1',
        'NEWS_COUNT' => '12',
        'SORT_BY1' => 'PROPERTY_EVENT_DATE',
        'SORT_ORDER1' => 'ASC',
        'PROPERTY_CODE' => ['FORMAT', 'EVENT_DATE', 'SEATS_LIMIT'],
        'DETAIL_URL' => '/events/detail.php?CODE=#ELEMENT_CODE#',
        'SET_TITLE' => 'N',
        'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
        'DISPLAY_BOTTOM_PAGER' => 'Y',
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => '3600',
        'CACHE_GROUPS' => 'Y',
        'FILTER_NAME' => 'onlineFilter',
        'CACHE_FILTER' => 'Y',
    ]
);
?>
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
?>
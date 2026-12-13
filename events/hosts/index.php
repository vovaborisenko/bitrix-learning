<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Наши ведущие');
?>
<p class="events-lead">Кто ведет мероприятия и к кому обращаться с вопросами по программе.</p>
<?php
$APPLICATION->IncludeComponent(
    'academy:event.host',
    '',
    [
        'USER_ID' => 1,
        'SHOW_POSITION' => 'Y',
        'CACHE_TIME' => 3600,
    ]
);
$APPLICATION->IncludeComponent(
    'academy:event.host',
    'compact',
    [
        'USER_ID' => 2,
        'CACHE_TIME' => 3600,
    ]
);
?>
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
?>
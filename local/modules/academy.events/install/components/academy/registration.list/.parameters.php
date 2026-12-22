<?php

use Bitrix\Main\Localization\Loc;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'GROUPS' => [
        'SETTINGS' => [
            'NAME' => 'Settings',
        ],
    ],
    'PARAMETERS' => [
        'MODE' => [
            'PARENT' => 'SETTINGS',
            'NAME' => 'Режим показа заявок',
            'TYPE' => 'LIST',
            'DEFAULT' => 'my',
            'VALUES' => [
                'all' => 'Все заявки',
                'my' => 'Заявки текущего пользователя',
            ],
            'REFRESH' => 'Y',
        ],
    ],
];

<?php
use Bitrix\Main\ObjectException;
use Bitrix\Main\UserTable;
use Bitrix\Main\Type\DateTime;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

/**
 * @var array $arResult
 */

$arResult['EVENT_DATE_TEXT'] = '';

$rawDate = (string)($arResult['PROPERTIES']['EVENT_DATE']['~VALUE'] ?? '');
if ($rawDate !== '')
{
    try
    {
        $date = DateTime::createFromUserTime($rawDate);
        $arResult['EVENT_DATE_TEXT'] = FormatDate('j F Y, H:i', $date->getTimestamp());
    }
    catch (ObjectException $e)
    {
        // дата в неожиданном формате — не выводим ее
    }
}

$arResult['HOST'] = null;

$hostId = (int)($arResult['PROPERTIES']['HOST']['VALUE'] ?? 0);
if ($hostId !== 0)
{
    try
    {
        $arResult['HOST'] = getHost($hostId);;
    }
    catch (ObjectException $e)
    {
        // ошибка в получении юзера — не выводим
    }
}

function getHost(int $userId): ?array
{
    $user = UserTable::query()
        ->setSelect(['NAME', 'LAST_NAME'])
        ->where('ID', $userId)
        ->where('ACTIVE', 'Y')
        ->fetch()
    ;

    if (!$user)
    {
        return null;
    }

    return [
        'NAME' => trim($user['NAME'] . ' ' . $user['LAST_NAME']),
        'URL' => '/events/hosts/#host-' . $userId,
    ];
}
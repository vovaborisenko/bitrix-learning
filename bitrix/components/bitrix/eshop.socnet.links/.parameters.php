<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Application;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
	die();
}

$region = Application::getInstance()->getLicense()->getRegion();
$isBitrixSiteManagementOnly =
	!Loader::includeModule('bitrix24')
	&& !Loader::includeModule('intranet')
;
$isAllowCisSocnet =
	$isBitrixSiteManagementOnly
	|| in_array($region, ['ru', 'by', 'az', 'am', 'kz', 'kg', 'md', 'tj', 'uz'], true)
;
$isAllowWestSocnet =
	!$isBitrixSiteManagementOnly
	&& $region !== 'ru'
;

$parameters = [];

if ($isAllowCisSocnet)
{
	$parameters['VKONTAKTE'] = [
		'NAME' => GetMessage('SOCSERV_VKONTAKTE'),
		'TYPE' => 'STRING',
		'DEFAULT' => '',
		'PARENT' => 'BASE',
	];
	$parameters['MAX'] = [
		'NAME' => GetMessage('SOCSERV_MAX'),
		'TYPE' => 'STRING',
		'DEFAULT' => '',
		'PARENT' => 'BASE',
	];
}

if ($isAllowWestSocnet)
{
	$parameters['FACEBOOK'] = [
		'NAME' => GetMessage('SOCSERV_FACEBOOK'),
		'TYPE' => 'STRING',
		'DEFAULT' => '',
		'PARENT' => 'BASE',
	];
	$parameters['TWITTER'] = [
		'NAME' => GetMessage('SOCSERV_TWITTER'),
		'TYPE' => 'STRING',
		'DEFAULT' => '',
		'PARENT' => 'BASE',
	];
	$parameters['INSTAGRAM'] = [
		'NAME' => GetMessage('SOCSERV_INSTAGRAM'),
		'TYPE' => 'STRING',
		'DEFAULT' => '',
		'PARENT' => 'BASE',
	];
}

$arComponentParameters = [
	'PARAMETERS' => $parameters,
];

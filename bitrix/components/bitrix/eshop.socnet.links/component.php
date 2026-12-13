<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Application;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
	die();
}

$arResult['SOCSERV'] = [];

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

if ($isAllowCisSocnet)
{
	if (!empty($arParams['VKONTAKTE']))
	{
		$arResult['SOCSERV']['VKONTAKTE'] = [
			'LINK' => $arParams['VKONTAKTE'],
			'CLASS' => 'vk',
			'NAME' => 'Vkontakte',
		];
	}

	if (!empty($arParams['MAX']))
	{
		$arResult['SOCSERV']['MAX'] = [
			'LINK' => $arParams['MAX'],
			'CLASS' => 'max',
			'NAME' => 'Max',
		];
	}
}

if ($isAllowWestSocnet)
{
	if (!empty($arParams['FACEBOOK']))
	{
		$arResult['SOCSERV']['FACEBOOK'] = [
			'LINK' => $arParams['FACEBOOK'],
			'CLASS' => 'fb',
			'NAME' => 'Facebook',
		];
	}

	if (!empty($arParams['TWITTER']))
	{
		$arResult['SOCSERV']['TWITTER'] = [
			'LINK' => $arParams['TWITTER'],
			'CLASS' => 'tw',
			'NAME' => 'Twitter',
		];
	}

	if (!empty($arParams['INSTAGRAM']))
	{
		$arResult['SOCSERV']['INSTAGRAM'] = [
			'LINK' => $arParams['INSTAGRAM'],
			'CLASS' => 'in',
			'NAME' => 'Instagram',
		];
	}
}

$arResult['FACEBOOK_CONVERSION_ENABLED'] =
	\Bitrix\Main\Loader::includeModule('sale')
	&& \Bitrix\Sale\Internals\FacebookConversion::isEventEnabled('Contact')
;

$this->IncludeComponentTemplate();

<?php

use Academy\Events\RegistrationTable;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Main\UI\PageNavigation;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

class AcademyRegistrationListComponent extends CBitrixComponent
{
    public function executeComponent()
    {
        if (!Loader::includeModule('academy.events')) {
            return;
        }

        $userId = (int)CurrentUser::get()->getId();
        $this->arResult['AUTHORIZED'] = $userId > 0;

        if ($userId > 0) {
            $filter = ['=USER_ID' => $userId];

            $navigation = new PageNavigation('registrations');
            $navigation
                ->setPageSize(5)
                ->setRecordCount(RegistrationTable::getCount($filter))
                ->initFromUri();

            $registrations = RegistrationTable::getList([
                'select' => ['ID', 'EVENT_ID', 'STATUS', 'CREATED_AT'],
                'filter' => $filter,
                'order' => ['CREATED_AT' => 'DESC', 'ID' => 'DESC'],
                'offset' => $navigation->getOffset(),
                'limit' => $navigation->getLimit(),
            ])->fetchCollection();
            $registrations->fill(['EVENT', 'EVENT.VENUE', 'PARTICIPANTS', 'MASTERCLASSES']);

            $this->arResult['REGISTRATIONS'] = $registrations;
            $this->arResult['NAVIGATION'] = $navigation;

            $stats = RegistrationTable::query()
                ->registerRuntimeField(new ExpressionField('CNT', 'COUNT(*)'))
                ->setSelect(['STATUS', 'CNT'])
                ->where('USER_ID', $userId)
                ->setGroup('STATUS')
                ->fetchAll();

            $this->arResult['STATS'] = $stats;

            $block = HighloadBlockTable::getList(['filter' => ['=NAME' => 'AcademyEventsVenue']])->fetch();
            $venueClass = HighloadBlockTable::compileEntity($block)->getDataClass();
            $venueCodes = array_map(fn($registration) => $registration->getEvent()->getVenue()?->getValue(), $registrations->getAll());

            $venues = $venueClass::query()
                ->setSelect([
                    'CODE' => 'UF_XML_ID',
                    'NAME' => 'UF_NAME',
                    'CAPACITY' => 'UF_CAPACITY',
                ])
                ->whereIn('UF_XML_ID', $venueCodes)
                ->fetchAll();

            $this->arResult['VENUES'] = array_column($venues, null, 'CODE');
        }

        $this->includeComponentTemplate();
    }
}

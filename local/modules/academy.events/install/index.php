<?php

use Academy\Events\EventHandler\RegistrationHandler;
use Academy\Events\EventHandler\UserHandler;
use Academy\Events\MasterclassTable;
use Academy\Events\ParticipantTable;
use Academy\Events\RegistrationMasterclassTable;
use Academy\Events\RegistrationTable;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\TypeTable;
use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\EventManager;
use Bitrix\Main\GroupTable;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Bitrix\Main\SystemException;

Loc::loadMessages(__FILE__);

class academy_events extends CModule
{
    public $MODULE_ID = 'academy.events';
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;
    public $PARTNER_NAME = 'Academy';
    public $PARTNER_URI = 'https://example.com';

    public function __construct()
    {
        $arModuleVersion = [];
        include __DIR__ . '/version.php';

        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = Loc::getMessage('ACADEMY_EVENTS_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('ACADEMY_EVENTS_MODULE_DESCRIPTION');
    }

    public function DoInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);
        $this->InstallDB();
        $this->InstallFiles();
        $this->InstallEvents();
    }

    public function DoUninstall()
    {
        $this->UnInstallFiles();
        $this->UnInstallDB();
        $this->UnInstallEvents();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    public function InstallDB()
    {
        Loader::includeModule($this->MODULE_ID);

        $connection = Application::getConnection();
        foreach ($this->getEntityClasses() as $class) {
            $entity = $class::getEntity();
            if (!$connection->isTableExists($entity->getDBTableName())) {
                $entity->createDbTable();
            }
        }

        $this->addUserField('USER', 'UF_COMPANY', 'string', 'Компания');
        $this->addUserField(RegistrationTable::getUfId(), 'UF_MANAGER_NOTE', 'string', 'Комментарий организатора');

        $iblockId = $this->installIblock();
        $venueTable = $this->installVenues();
        $this->installVenueProperty($iblockId, $venueTable);

        EventManager::getInstance()->registerEventHandler(
            $this->MODULE_ID,
            'OnAfterRegistrationAdd',
            $this->MODULE_ID,
            RegistrationHandler::class,
            'onAfterRegistrationAdd'
        );
        EventManager::getInstance()->registerEventHandler(
            'main',
            'OnUserDelete',
            $this->MODULE_ID,
            UserHandler::class,
            'onUserDelete'
        );
        CAgent::AddAgent(
            '\Academy\Events\Agent\ReminderAgent::run();',
            $this->MODULE_ID,
            'N',
            86400
        );
        $this->installOrganizersGroup();

        return true;
    }

    private function installIblock(): int
    {
        Loader::includeModule('iblock');

        if (!TypeTable::getByPrimary('events')->fetch()) {
            $type = new CIBlockType();
            $typeAdded = $type->Add([
                'ID' => 'events',
                'SECTIONS' => 'Y',
                'LANG' => [
                    'ru' => [
                        'NAME' => 'Мероприятия',
                        'SECTION_NAME' => 'Раздел',
                        'ELEMENT_NAME' => 'Мероприятие',
                    ],
                ],
            ]);
            if (!$typeAdded) {
                throw new SystemException($type->LAST_ERROR);
            }
        }

        $iblock = IblockTable::getList([
            'select' => ['ID', 'API_CODE'],
            'filter' => ['=IBLOCK_TYPE_ID' => 'events', '=CODE' => 'events'],
        ])->fetch();

        if ($iblock) {
            if ($iblock['API_CODE'] !== 'Events') {
                (new CIBlock())->Update($iblock['ID'], ['API_CODE' => 'Events']);
            }

            return (int)$iblock['ID'];
        }

        $iblockApi = new CIBlock();
        $iblockId = $iblockApi->Add([
            'IBLOCK_TYPE_ID' => 'events',
            'NAME' => 'Мероприятия',
            'CODE' => 'events',
            'API_CODE' => 'Events',
            'ACTIVE' => 'Y',
            'LID' => ['s1'],
            'GROUP_ID' => [2 => 'R'],
        ]);
        if (!$iblockId) {
            throw new SystemException($iblockApi->LAST_ERROR);
        }

        $properties = [
            ['NAME' => 'Дата и время', 'CODE' => 'EVENT_DATE', 'PROPERTY_TYPE' => 'S', 'USER_TYPE' => 'DateTime'],
            ['NAME' => 'Лимит мест', 'CODE' => 'SEATS_LIMIT', 'PROPERTY_TYPE' => 'N'],
            ['NAME' => 'Ведущий', 'CODE' => 'HOST', 'PROPERTY_TYPE' => 'N', 'USER_TYPE' => 'UserID'],
            ['NAME' => 'Формат', 'CODE' => 'FORMAT', 'PROPERTY_TYPE' => 'L', 'VALUES' => [
                ['VALUE' => 'Онлайн', 'XML_ID' => 'online', 'SORT' => 10],
                ['VALUE' => 'Офлайн', 'XML_ID' => 'offline', 'SORT' => 20],
            ]],
        ];
        foreach ($properties as $property) {
            $propertyApi = new CIBlockProperty();
            if (!$propertyApi->Add(['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y'] + $property)) {
                throw new SystemException($propertyApi->LAST_ERROR);
            }
        }

        return (int)$iblockId;
    }

    private function installVenues(): string
    {
        Loader::includeModule('highloadblock');

        $block = HighloadBlockTable::getList([
            'select' => ['ID', 'TABLE_NAME', 'NAME'],
            'filter' => ['=NAME' => 'AcademyEventsVenue'],
        ])->fetch();

        if (!$block) {
            $result = HighloadBlockTable::add([
                'NAME' => 'AcademyEventsVenue',
                'TABLE_NAME' => 'academy_events_venue',
            ]);

            if (!$result->isSuccess()) {
                throw new SystemException(implode('; ', $result->getErrorMessages()));
            }
            $block = [
                'ID' => $result->getId(),
                'TABLE_NAME' => 'academy_events_venue',
            ];
        }

        $entityId = HighloadBlockTable::compileEntityId($block['ID']);
        $this->addUserField($entityId, 'UF_NAME', 'string', 'Название', true);
        $this->addUserField($entityId, 'UF_XML_ID', 'string', 'Код', true);
        $this->addUserField($entityId, 'UF_CAPACITY', 'integer', 'Вместимость', true);

        return $block['TABLE_NAME'];
    }

    private function installVenueProperty(int $iblockId, string $tableName): void
    {
        $exsist = CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'VENUE',
        ])->Fetch();

        if ($exsist) {
            return;
        }

        $propertyApi = new CIBlockProperty();
        $propertyAdded = $propertyApi->Add([
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'VENUE',
            'NAME' => 'Площадка',
            'PRPERTY_TYPE' => 'S',
            'USER_TYPE' => 'directory',
            'USER_TYPE_SETTINGS' => ['TABLE_NAME' => $tableName],
        ]);
        if (!$propertyAdded) {
            throw new SystemException($propertyApi->LAST_ERROR);
        }
    }

    private function addUserField(string $entityId, string $fieldName, string $type, string $label, bool $mandatory = false): void
    {
        $exsist = CUserTypeEntity::GetList([], [
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => $fieldName,
        ])->Fetch();

        if ($exsist) {
            return;
        }

        $fieldId = (new CUserTypeEntity())->Add([
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => $fieldName,
            'USER_TYPE_ID' => $type,
            'MANDATORY' => $mandatory ? 'Y' : 'N',
            'EDIT_FORM_LABEL' => ['ru' => $label],
            'LIST_COLUMN_LABEL' => ['ru' => $label],
        ]);

        if (!$fieldId) {
            global $APPLICATION;
            $exception = $APPLICATION->GetException();
            throw new SystemException($exception ? $exception->GetString() : 'Не удалось создать поле ' . $fieldName);
        }
    }

    public function UnInstallDB()
    {
        Loader::includeModule($this->MODULE_ID);

        $connection = Application::getConnection();
        foreach ($this->getEntityClasses() as $class) {
            $tableName = $class::getEntity()->getDBTableName();
            if ($connection->isTableExists($tableName)) {
                $connection->dropTable($tableName);
            }
        }
        (new CUserTypeEntity())->DropEntity(RegistrationTable::getUfId());

        EventManager::getInstance()->unRegisterEventHandler(
            'academy.events',
            'OnAfterRegistrationAdd',
            $this->MODULE_ID,
            RegistrationHandler::class,
            'onAfterRegistrationAdd'
        );
        EventManager::getInstance()->unRegisterEventHandler(
            'main',
            'OnUserDelete',
            $this->MODULE_ID,
            UserHandler::class,
            'onUserDelete'
        );

        Option::delete($this->MODULE_ID);

        return true;
    }

    private function getEntityClasses(): array
    {
        return [
            RegistrationTable::class,
            ParticipantTable::class,
            MasterclassTable::class,
            RegistrationMasterclassTable::class,
        ];
    }

    public function InstallFiles()
    {
        CopyDirFiles(
            __DIR__ . '/components',
            $_SERVER['DOCUMENT_ROOT'] . '/local/components',
            true,
            true
        );

        return true;
    }

    public function UnInstallFiles()
    {
        Directory::deleteDirectory($_SERVER['DOCUMENT_ROOT'] . '/local/components/academy/event.host');
        Directory::deleteDirectory($_SERVER['DOCUMENT_ROOT'] . '/local/components/academy/registration.list');

        return true;
    }

    public function InstallEvents()
    {
        $type = new CEventType();
        $type->Add([
            'LID' => 'ru',
            'EVENT_NAME' => 'ACADEMY_EVENTS_REGISTRATION',
            'NAME' => 'Заявка на мероприятие принята',
            'DESCRIPTION' => "#EMAIL_TO# — email участника\n#REGISTRATION_ID# — номер заявки\n#EVENT_NAME# — мероприятие\n#SEATS# — количество мест",
        ]);
        $type->Add([
            'LID' => 'ru',
            'EVENT_NAME' => 'ACADEMY_EVENTS_REMINDER',
            'NAME' => 'Напоминание о мероприятии',
            'DESCRIPTION' => "#EMAIL_TO# — email участника\n#EVENT_NAME# — мероприятие\n#EVENT_DATE# — дата мероприятия",
        ]);

        $message = new CEventMessage();
        $message->Add([
            'ACTIVE' => 'Y',
            'EVENT_NAME' => 'ACADEMY_EVENTS_REGISTRATION',
            'LID' => ['s1'],
            'EMAIL_FROM' => '#DEFAULT_EMAIL_FROM#',
            'EMAIL_TO' => '#EMAIL_TO#',
            'SUBJECT' => 'Заявка № #REGISTRATION_ID# принята',
            'BODY_TYPE' => 'text',
            'MESSAGE' => "Вы записаны на мероприятие «#EVENT_NAME#».\nКоличество мест: #SEATS#.",
        ]);
        $message->Add([
            'ACTIVE' => 'Y',
            'EVENT_NAME' => 'ACADEMY_EVENTS_REMINDER',
            'LID' => ['s1'],
            'EMAIL_FROM' => '#DEFAULT_EMAIL_FROM#',
            'EMAIL_TO' => '#EMAIL_TO#',
            'SUBJECT' => 'Мероприятие уже завтра',
            'BODY_TYPE' => 'text',
            'MESSAGE' => "Напоминаем, что уже завтра (#EVENT_DATE#) состоится мероприятие «#EVENT_NAME#».\nНе забудьте сообщить вашей команде об этом.\nЖдем Вас с нетерпением.",
        ]);

        return true;
    }

    public function UnInstallEvents()
    {
        $by = 'id';
        $order = 'asc';
        $messages = CEventMessage::GetList($by, $order, [
            'TYPE_ID' => [
                'ACADEMY_EVENTS_REGISTRATION',
                'ACADEMY_EVENTS_REMINDER',
            ],
        ]);

        while ($message = $messages->Fetch()) {
            CEventMessage::Delete($message['ID']);
        }

        CEventType::Delete('ACADEMY_EVENTS_REGISTRATION');
        CEventType::Delete('ACADEMY_EVENTS_REMINDER');

        return true;
    }

    private function installOrganizersGroup(): void
    {
        $exists = GroupTable::getList([
            'select' => ['ID'],
            'filter' => ['=STRING_ID' => 'ACADEMY_EVENTS_ORGANIZERS'],
        ])->fetch();
        if ($exists) {
            return;
        }

        $group = new CGroup();
        $groupId = $group->Add([
            'ACTIVE' => 'Y',
            'NAME' => 'Организаторы мероприятий',
            'STRING_ID' => 'ACADEMY_EVENTS_ORGANIZERS',
        ]);
        if (!$groupId) {
            throw new SystemException($group->LAST_ERROR);
        }
    }
}

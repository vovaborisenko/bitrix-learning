<?php

namespace Academy\Events;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\EnumField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;

Loc::loadMessages(__FILE__);

class RegistrationTable extends DataManager
{
    public const STATUS_NEW = 'NEW';
    public const STATUS_CONFIRMED = 'CONFIRMED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public static function getTableName(): string
    {
        return 'academy_events_registration';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary()
                ->configureAutocomplete(),

            (new IntegerField('EVENT_ID'))
                ->configureRequired()
                ->configureTitle(Loc::getMessage('ACADEMY_EVENTS_REGISTRATION_EVENT_ID')),

            (new StringField('NAME'))
                ->configureRequired()
                ->configureTitle(Loc::getMessage('ACADEMY_EVENTS_REGISTRATION_NAME')),

            (new StringField('EMAIL'))
                ->configureRequired()
                ->configureTitle(Loc::getMessage('ACADEMY_EVENTS_REGISTRATION_EMAIL')),

            (new IntegerField('SEATS'))
                ->configureDefaultValue(1)
                ->configureTitle(Loc::getMessage('ACADEMY_EVENTS_REGISTRATION_SEATS')),

            (new EnumField('STATUS'))
                ->configureValues([self::STATUS_NEW, self::STATUS_CONFIRMED, self::STATUS_CANCELLED])
                ->configureDefaultValue(self::STATUS_NEW)
                ->configureTitle(Loc::getMessage('ACADEMY_EVENTS_REGISTRATION_STATUS')),

            (new DatetimeField('CREATED_AT'))
                ->configureDefaultValueNow()
                ->configureTitle(Loc::getMessage('ACADEMY_EVENTS_REGISTRATION_CREATED_AT')),
        ];
    }
}
<?php

namespace Academy\Events\Agent;

use Academy\Events\RegistrationTable;
use Bitrix\Iblock\Elements\ElementEventsTable;
use Bitrix\Main\Mail\Event as MailEvent;
use DateTime;

class ReminderAgent
{
    public static function run(): string
    {
        $start = (new DateTime('tomorrow'))->format('Y-m-d H:i:s');
        $end = (new DateTime('tomorrow +1 day'))->format('Y-m-d H:i:s');
        $events = ElementEventsTable::query()
            ->setSelect(['ID'])
            ->where('ACTIVE', true)
            ->where('EVENT_DATE.VALUE', '>=', $start)
            ->where('EVENT_DATE.VALUE', '<', $end)
            ->fetchAll();
        $eventIds = array_map(fn($event) => $event['ID'], $events);
        $registrations = RegistrationTable::query()
            ->setSelect([
                'ID',
                'EVENT_NAME' => 'EVENT.NAME',
                'EVENT_DATE' => 'EVENT.EVENT_DATE.VALUE',
                'EMAIL',
            ])
            ->whereNot('STATUS', RegistrationTable::STATUS_CANCELLED)
            ->whereIn('EVENT_ID', $eventIds)
            ->fetchAll();

        foreach ($registrations as $registration) {
            MailEvent::send([
                'EVENT_NAME' => 'ACADEMY_EVENTS_REMINDER',
                'LID' => 's1',
                'C_FIELDS' => [
                    'EMAIL_TO' => $registration['EMAIL'],
                    'EVENT_DATE' => $registration['EVENT_DATE'],
                    'EVENT_NAME' => $registration['EVENT_NAME'],
                ],
            ]);
        }

        print_r($eventIds);
        print_r($registrations);

        return '\\' . __METHOD__ . '();';
    }
}

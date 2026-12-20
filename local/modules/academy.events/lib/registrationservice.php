<?php

namespace Academy\Events;

use Bitrix\Iblock\Elements\ElementEventsTable;
use Bitrix\Main\Application;
use Bitrix\Main\DB\SqlExpression;
use Bitrix\Main\Error;
use Bitrix\Main\Event;
use Bitrix\Main\ORM\Data\AddResult;

class RegistrationService
{
    public function register(int $eventId, int $userId, string $email, array $participants): AddResult
    {

        if (!count($participants)) {
            return (new AddResult())->addError(new Error('Укажите хотя бы одного участника'));
        }

        $connection = Application::getConnection();
        $lockName = 'academy_events_registration_' . $eventId;

        if (!$connection->lock($lockName, 5)) {
            return (new AddResult())->addError(new Error('Попробуйте записаться еще раз'));
        }

        $isRegistrationExist = $connection->queryScalar(new SqlExpression(
            'SELECT ID FROM ?# WHERE EVENT_ID = ?i AND STATUS <> ?s AND USER_ID = ?i',
            RegistrationTable::getTableName(),
            $eventId,
            RegistrationTable::STATUS_CANCELLED,
            $userId,
        ));

        if ($isRegistrationExist) {
            return (new AddResult())->addError(new Error('Вы уже записаны на это мероприятие'));
        }

        try {
            $event = ElementEventsTable::query()
                ->setSelect(['ID', 'SEATS_LIMIT'])
                ->where('ID', $eventId)
                ->where('ACTIVE', true)
                ->fetchObject();

            if (!$event) {
                return (new AddResult())->addError(new Error('Мероприятие не найдено'));
            }

            $taken = (int)$connection->queryScalar(new SqlExpression(
                'SELECT SUM(SEATS) FROM ?# WHERE EVENT_ID = ?i AND STATUS <> ?s',
                RegistrationTable::getTableName(),
                $eventId,
                RegistrationTable::STATUS_CANCELLED
            ));
            $free = (int)$event->get('SEATS_LIMIT')?->getValue() - $taken;

            if ($free < count($participants)) {
                return (new AddResult)->addError(new Error('Свободных мест: ' . max($free, 0)));
            }

            $connection->startTransaction();

            try {
                $result = RegistrationTable::add([
                    'EVENT_ID' => $eventId,
                    'USER_ID' => $userId,
                    'NAME' => (string)reset($participants),
                    'EMAIL' => $email,
                    'SEATS' => count($participants),
                ]);

                if (!$result->isSuccess()) {
                    $connection->rollbackTransaction();

                    return $result;
                }

                foreach ($participants as $participant) {
                    $participantResult = ParticipantTable::add([
                        'NAME' => $participant,
                        'REGISTRATION_ID' => $result->getId(),
                    ]);

                    if (!$participantResult->isSuccess()) {
                        $connection->rollbackTransaction();

                        return $participantResult;
                    }
                }

                $connection->commitTransaction();

                (new Event('academy.events', 'OnAfterRegistrationAdd', [
                    'ID' => $result->getId(),
                ]))->send();

                return $result;
            } catch (\Throwable $exception) {
                $connection->rollbackTransaction();
                throw $exception;
            }
        } finally {
            $connection->unlock($lockName);
        }
    }
}

<?php

namespace Academy\Events\Controller;

use Academy\Events\Access;
use Academy\Events\Controller\Filter\RegistrationOpen;
use Academy\Events\RegistrationService;
use Academy\Events\RegistrationTable;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Error;

class Registration extends Controller
{
    public function configureActions(): array
    {
        return [
            'register' => [
                '-prefilters' => [HttpMethod::class],
                '+prefilters' => [
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new RegistrationOpen(),
                ],
            ],
            'cancel' => [
                '-prefilters' => [HttpMethod::class],
                '+prefilters' => [
                    new HttpMethod([HttpMethod::METHOD_POST]),
                ],
            ],
        ];
    }

    public function registerAction(
        int $eventId,
        RegistrationService $service,
        CurrentUser $currentUser,
        array $participants = []
    ): ?array {
        $result = $service->register(
            $eventId,
            (int)$currentUser->getId(),
            (string)$currentUser->getEmail(),
            array_map('strval', $participants)
        );

        if (!$result->isSuccess()) {
            $this->addErrors($result->getErrors());

            return null;
        }

        return ['registrationId' => $result->getId()];
    }

    public function getAction(int $id, CurrentUser $currentUser): ?array
    {
        $registration = RegistrationTable::getByPrimary($id, [
            'select' => ['ID', 'USER_ID', 'EVENT_ID', 'STATUS', 'NAME', 'EMAIL', 'SEATS'],
        ])->fetch();

        if (!$registration || !Access::canManageRegistration($currentUser, $registration)) {
            $this->addError(new Error('Заявка не найдена', 'REGISTRATION_NOT_FOUND'));

            return null;
        }

        return $registration;
    }

    public function cancelAction(int $id, CurrentUser $currentUser): ?array
    {
        $registration = RegistrationTable::getByPrimary($id, ['select' => ['ID', 'USER_ID']])->fetch();
        if (!$registration || !Access::canManageRegistration($currentUser, $registration)) {
            $this->addError(new Error('Заявка не найдена', 'REGISTRATION_NOT_FOUND'));

            return null;
        }

        $result = RegistrationTable::update($id, ['STATUS' => RegistrationTable::STATUS_CANCELLED]);
        if (!$result->isSuccess()) {
            $this->addErrors($result->getErrors());

            return null;
        }

        return ['status' => RegistrationTable::STATUS_CANCELLED];
    }
}

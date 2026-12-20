<?php

namespace Academy\Events\Controller;

use Academy\Events\Controller\Filter\RegistrationOpen;
use Academy\Events\RegistrationService;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\CurrentUser;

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
}

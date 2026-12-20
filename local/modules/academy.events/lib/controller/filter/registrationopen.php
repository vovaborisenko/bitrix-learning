<?php

namespace Academy\Events\Controller\Filter;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Engine\ActionFilter\Base;
use Bitrix\Main\Error;
use Bitrix\Main\Event;
use Bitrix\Main\EventResult;

class RegistrationOpen extends Base
{
    public function onBeforeAction(Event $event)
    {
        if (Option::get('academy.events', 'registration_open') === 'Y') {
            return null;
        }

        $this->addError(new Error('Запись на мероприятия закрыта', 'REGISTRATION_CLOSED'));

        return new EventResult(EventResult::ERROR, null, null, $this);
    }
}

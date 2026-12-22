<?php

namespace Academy\Events;

use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\GroupTable;

class Access
{
    private static ?int $organizersGroupId = null;

    public static function isOrganizer(CurrentUser $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $groupId = self::getOrganizersGroupId();

        return $groupId > 0 && in_array($groupId, array_map('intval', $user->getUserGroups()), true);
    }

    public static function canManageRegistration(CurrentUser $user, array $registration): bool
    {
        return self::isOrganizer($user) || (int)$registration['USER_ID'] === (int)$user->getId();
    }

    private static function getOrganizersGroupId(): int
    {
        if (self::$organizersGroupId === null) {
            $group = GroupTable::getList([
                'select' => ['ID'],
                'filter' => ['=STRING_ID' => 'ACADEMY_EVENTS_ORGANIZERS'],
            ])->fetch();
            self::$organizersGroupId = $group ? (int)$group['ID'] : 0;
        }

        return self::$organizersGroupId;
    }
}

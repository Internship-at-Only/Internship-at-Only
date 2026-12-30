<?php


use Bitrix\Main\Config\Option;
use Bitrix\Main\UserField\Types\BaseType;

class OnlyGarageUserHLField extends BaseType
{
    public const USER_TYPE_ID = 'onlygarage_user';

    public static function getDescription(): array
    {
        return [
            'DESCRIPTION' => 'Пользователь, не входящий в группу водителей',
            'BASE_TYPE' => 'int',
        ];
    }

    public static function getDbColumnType(): string
    {
        return 'int';
    }

    public static function getUserTypeDescription(): array
    {
        return [
            'USER_TYPE_ID' => 'onlygarage_user',
            'CLASS_NAME' => self::class,
            'DESCRIPTION' => 'Пользователь, не входящий в группу водителей',
            'BASE_TYPE' => 'int',
        ];
    }

    /**
     * Получить пользователей, не входящих в группу водителей.
     */
    private static function getUsers(): array
    {
        $groupId = (int)Option::get(
            'only.garage',
            'GROUP_DRIVER_ID',
            0
        );

        $driverIds = [];

        if ($groupId > 0) {
            $rsDrivers = CUser::GetList(
                ($by = 'ID'),
                ($order = 'ASC'),
                ['GROUPS_ID' => $groupId],
                ['SELECT' => ['ID']]
            );

            while ($driver = $rsDrivers->Fetch()) {
                $driverIds[(int)$driver['ID']] = true;
            }
        }

        $users = [];

        $rsUsers = CUser::GetList(
            ($by = 'LAST_NAME'),
            ($order = 'ASC'),
            [],
            ['SELECT' => ['ID', 'NAME', 'LAST_NAME']]
        );

        while ($user = $rsUsers->Fetch()) {
            $userId = (int)$user['ID'];

            if (isset($driverIds[$userId])) {
                continue;
            }

            $users[$userId] = trim(
                $user['LAST_NAME'] . ' ' . $user['NAME']
            );
        }

        return $users;
    }

    /**
     * HTML поля в форме добавления/редактирования HL-записи.
     */
    public static function getEditFormHtml(
        array  $userField,
        ?array $htmlControl = null
    ): string
    {
        $name = $htmlControl['NAME']
            ?? $userField['FIELD_NAME'];

        $currentValue = (int)(
            $htmlControl['VALUE']
            ?? $userField['VALUE']
            ?? 0
        );

        $html = '<select name="' . htmlspecialcharsbx($name) . '">';
        $html .= '<option value="">— не выбран —</option>';

        foreach (self::getUsers() as $userId => $userName) {
            $selected = $currentValue === (int)$userId
                ? ' selected'
                : '';

            $html .= '<option value="' . (int)$userId . '"' . $selected . '>'
                . htmlspecialcharsbx($userName)
                . ' [' . (int)$userId . ']</option>';
        }

        $html .= '</select>';

        return $html;
    }

    /**
     * Представление значения в списке HL-записей.
     */
    public static function getAdminListViewHtml(
        array $userField,
        ?array $additionalParameters = null
    ): string {
        $userId = (int)($additionalParameters['VALUE'] ?? $userField['VALUE'] ?? 0);

        if ($userId <= 0) {
            return '';
        }

        $user = CUser::GetByID($userId)->Fetch();

        if (!$user) {
            return 'Пользователь #' . $userId;
        }

        return htmlspecialcharsbx(
            trim($user['LAST_NAME'] . ' ' . $user['NAME'])
        );
    }
}
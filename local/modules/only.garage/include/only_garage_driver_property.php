<?php

use Bitrix\Main\Config\Option;

class OnlyGarageDriverProperty
{
    public static function getUserType(): array
    {
        return [
            'USER_TYPE' => 'OnlyGarageDriver',
            'DESCRIPTION' => 'Водитель (пользователь из группы «Водители»)',
            'GetPropertyFieldHtml' => [__CLASS__, 'getPropertyFieldHtml'],
            'GetAdminListEditHTML' => [__CLASS__, 'getPropertyFieldHtml'],
            'GetPublicViewHTML' => [__CLASS__, 'getPublicViewHTML'],
            'ConvertToDB' => [__CLASS__, 'convertToDB'],
            'ConvertFromDB' => [__CLASS__, 'convertFromDB'],
            'CheckFields' => [__CLASS__, 'checkFields'],
        ];
    }

    private static function getDrivers(): array
    {
        $groupId = (int)Option::get('only.garage', 'GROUP_DRIVER_ID', 0);
        if ($groupId <= 0) {
            return [];
        }

        $users = [];
        $rs = CUser::GetList(
            ($by = 'LAST_NAME'),
            ($order = 'ASC'),
            ['GROUPS_ID' => $groupId],
            ['SELECT' => ['ID', 'NAME', 'LAST_NAME']]
        );
        while ($user = $rs->Fetch()) {
            $users[$user['ID']] = trim($user['LAST_NAME'] . ' ' . $user['NAME']);
        }

        return $users;
    }

    public static function getPropertyFieldHtml(
        $arProperty,
        $value,
        $strHTMLControlName
    ): string {
        $drivers = self::getDrivers();
        $current = (int)($value['VALUE'] ?? 0);

        $fieldName = htmlspecialcharsbx($strHTMLControlName['VALUE']);

        $html = '<select name="' . $fieldName . '">';
        $html .= '<option value="">— не выбран —</option>';

        foreach ($drivers as $id => $name) {
            $selected = ($current === (int)$id) ? ' selected' : '';

            $html .= '<option value="' . (int)$id . '"' . $selected . '>'
                . htmlspecialcharsbx($name) . ' [' . (int)$id . ']</option>';
        }

        $html .= '</select>';

        return $html;
    }

    public static function getPublicViewHTML($arProperty, $value, $strHTMLControlName): string
    {
        $drivers = self::getDrivers();
        $driverId = (int)$value['VALUE'];

        return isset($drivers[$driverId])
            ? htmlspecialcharsbx($drivers[$driverId])
            : '';
    }

    public static function convertToDB($arProperty, $value, $strHTMLControlName = null): array
    {
        $driverId = (int)$value['VALUE'];
        return ['VALUE' => $driverId > 0 ? $driverId : ''];
    }

    public static function convertFromDB($arProperty, $value, $strHTMLControlName = null): array
    {
        return ['VALUE' => (int)$value['VALUE']];
    }

    /**
     * Проверка обязательности заполнения свойства
     * @param array $arProperty Описание свойства из БД
     * @param array $value Значение свойства (['VALUE' => ...])
     * @return array Массив ошибок (пустой, если всё ок)
     */
    public static function checkFields($arProperty, $value): array
    {
        /* Проверка DEFAULT_VALUE при добавлении/редактировании самого свойства:
           пустое значение по умолчанию — это норма, не блокируем */
        if (empty($arProperty['ID']) || (int)$arProperty['ID'] <= 0) {
            return [];
        }

        /* Дальше — реальное значение элемента */
        $driverId = (int)($value['VALUE'] ?? 0);

        if ($driverId <= 0) {
            if (($arProperty['IS_REQUIRED'] ?? 'N') === 'Y') {
                return ['Поле «Водитель» обязательно для заполнения'];
            }
            return [];
        }

        /* Бонус: проверяем, что пользователь с таким ID вообще существует */
        if (!CUser::GetByID($driverId)->Fetch()) {
            return ['Водитель #' . $driverId . ' не найден'];
        }

        return [];
    }
}
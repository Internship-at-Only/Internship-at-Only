<?php

namespace YA\Disk;

use Bitrix\Main\Config\Option;

class Settings
{
    public const MODULE_ID = 'ya.disk';

    public static function getToken(): string
    {
        return Option::get(self::MODULE_ID, 'ya_token');
    }
}
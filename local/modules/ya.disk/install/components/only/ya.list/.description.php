<?php

use Bitrix\Main\Localization\Loc;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

$arComponentDescription = [
    'NAME' => Loc::getMessage('YA_DISK_NAME'),
    'DESCRIPTION' => Loc::getMessage('YA_DISK_DESCRIPTION'),
    'PATH' => [
        'ID' => 'academy',
        'NAME' => Loc::getMessage('YA_DISK_PATH'),
    ],
];
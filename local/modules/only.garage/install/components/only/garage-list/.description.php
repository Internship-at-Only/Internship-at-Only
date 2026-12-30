<?php

use Bitrix\Main\Localization\Loc;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

$arComponentDescription = [
    'NAME' => Loc::getMessage('ONLY_GARAGE_NAME'),
    'DESCRIPTION' => Loc::getMessage('ONLY_GARAGE_DESCRIPTION'),
    'PATH' => [
        'ID' => 'only_garage',
        'NAME' => Loc::getMessage('ONLY_GARAGE_PATH'),
    ],
];
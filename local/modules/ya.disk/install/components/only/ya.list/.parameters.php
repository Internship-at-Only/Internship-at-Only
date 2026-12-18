<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$arComponentParameters = [
    'PARAMETERS' => [
        'path' => [
            'NAME' => 'Текущий путь',
            'TYPE' => 'STRING',
            'DEFAULT' => '/',
        ],
        'deletePath' => [
            'NAME' => 'Путь к ресурсу для удаления',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
    ],
];
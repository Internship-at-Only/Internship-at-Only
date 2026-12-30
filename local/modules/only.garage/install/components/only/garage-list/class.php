<?php

namespace only\garage_list;

use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;
use Bitrix\Highloadblock\HighloadBlockTable;
use CBitrixComponent;
use CIBlockElement;
use CUser;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

Loader::includeModule('only.garage');
Loader::includeModule('iblock');
Loader::includeModule('highloadblock');

class GarageList extends CBitrixComponent
{
    public function executeComponent()
    {
        $this->arResult = [
            'ERROR' => '',
            'CARS' => [],
        ];

        // 1. Проверяем GET-параметры
        $start = $_GET['start'] ?? '';
        $finish = $_GET['finish'] ?? '';

        try {
            $start = $this->parseDate($start);
            $finish = $this->parseDate($finish);
        } catch (\Exception $e) {
            $this->arResult['ERROR'] = $e->getMessage();
            return;
        }

        if ($start >= $finish) {
            $this->arResult['ERROR'] =
                'Дата начала поездки должна быть меньше даты окончания';

            return;
        }

        // 2. Получаем текущего пользователя
        global $USER;

        if (!$USER->IsAuthorized()) {
            $this->arResult['ERROR'] = 'Необходимо авторизоваться';
            return;
        }

        $userId = (int)$USER->GetID();

        $user = CUser::GetByID($userId)->Fetch();

        if (!$user || empty($user['UF_POSITION'])) {
            $this->arResult['ERROR'] = 'У пользователя не указана должность';
            return;
        }

        $positionId = (int)$user['UF_POSITION'];

        // 3. Получаем комфорт-категории, разрешённые должности
        $allowedComfortIds = $this->getAllowedComfortIds($positionId);

        if (empty($allowedComfortIds)) {
            return;
        }

        // 4. Получаем модели с разрешёнными категориями комфорта
        $models = $this->getModelsByComfort($allowedComfortIds);

        if (empty($models)) {
            return;
        }

        // 5. Получаем инфоблок Cars
        $iblock = \CIBlock::GetList(
            [],
            [
                'CODE' => 'cars',
                'IBLOCK_TYPE_ID' => 'garage',
            ]
        )->Fetch();

        if (!$iblock) {
            $this->arResult['ERROR'] = 'Инфоблок Cars не найден';
            return;
        }

        $iblockId = (int)$iblock['ID'];

        // 6. Получаем занятые автомобили
        $busyCarIds = $this->getBusyCarIds($start, $finish);

        // 7. Получаем автомобили
        $cars = CIBlockElement::GetList(
            [
                'NAME' => 'ASC',
            ],
            [
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
            ],
            false,
            false,
            [
                'ID',
                'NAME',
                'PROPERTY_MODEL_ID',
                'PROPERTY_DRIVER_ID',
            ]
        );

        while ($car = $cars->GetNext()) {
            $carId = (int)$car['ID'];

            // Автомобиль занят на запрошенный интервал
            if (isset($busyCarIds[$carId])) {
                continue;
            }

            // Получаем XML_ID модели из свойства directory
            $modelXmlId = $car['PROPERTY_MODEL_ID_VALUE'] ?? '';

            if (!$modelXmlId || !isset($models[$modelXmlId])) {
                continue;
            }

            $model = $models[$modelXmlId];

            // Получаем водителя
            $driverId = (int)($car['PROPERTY_DRIVER_ID_VALUE'] ?? 0);

            $driver = CUser::GetByID($driverId)->Fetch();

            $driverName = $driver
                ? trim($driver['LAST_NAME'] . ' ' . $driver['NAME'])
                : '';

            $this->arResult['CARS'][] = [
                'ID' => $carId,
                'NAME' => $car['NAME'],
                'MODEL' => $model['UF_NAME'],
                'COMFORT' => $model['COMFORT_NAME'],
                'DRIVER_ID' => $driverId,
                'DRIVER' => $driverName,
            ];
        }

        $this->includeComponentTemplate();
    }

    /**
     * Преобразуем GET-дату в Bitrix DateTime.
     * Ожидаемый формат: Y-m-d H:i:s
     */
    private function parseDate(string $value): DateTime
    {
        $formats = [
            'Y-m-d H:i:s',
            'Y-m-d',
        ];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $value);

            if ($date && $date->format($format) === $value) {
                if ($format === 'Y-m-d') {
                    $date->setTime(0, 0, 0);
                }

                return DateTime::createFromPhp($date);
            }
        }

        throw new \Exception(
            'Дата должна быть в формате YYYY-MM-DD или YYYY-MM-DD HH:MM:SS'
        );
    }

    /**
     * Получаем ID комфорт-категорий,
     * разрешённых конкретной должности.
     */
    private function getAllowedComfortIds(int $positionId): array
    {
        $hlBlock = $this->getHLBlock('PositionComforts');

        $entity = HighloadBlockTable::compileEntity($hlBlock);
        $entityClass = $entity->getDataClass();

        $result = $entityClass::getList([
            'filter' => [
                '=UF_POSITION' => $positionId,
            ],
            'select' => [
                'UF_COMFORT',
            ],
        ]);

        $comfortIds = [];

        while ($row = $result->fetch()) {
            $comfortIds[(int)$row['UF_COMFORT']] = true;
        }

        return array_keys($comfortIds);
    }

    /**
     * Получаем модели с разрешёнными категориями комфорта.
     */
    private function getModelsByComfort(array $comfortIds): array
    {
        $hlBlock = $this->getHLBlock('Models');

        $entity = HighloadBlockTable::compileEntity($hlBlock);
        $entityClass = $entity->getDataClass();

        $result = $entityClass::getList([
            'select' => [
                'UF_NAME',
                'UF_XML_ID',
                'UF_COMFORT',
            ],
        ]);

        $models = [];

        while ($row = $result->fetch()) {
            $comfortId = (int)$row['UF_COMFORT'];

            if (!in_array($comfortId, $comfortIds, true)) {
                continue;
            }

            $comfortName = $this->getComfortName($comfortId);

            $models[$row['UF_XML_ID']] = [
                'UF_NAME' => $row['UF_NAME'],
                'COMFORT_NAME' => $comfortName,
            ];
        }

        return $models;
    }

    /**
     * Получаем название комфорт-категории.
     */
    private function getComfortName(int $comfortId): string
    {
        $hlBlock = $this->getHLBlock('CarComfort');

        $entity = HighloadBlockTable::compileEntity($hlBlock);
        $entityClass = $entity->getDataClass();

        $row = $entityClass::getById($comfortId)->fetch();

        return $row['UF_CAR_COMFORT'] ?? '';
    }

    /**
     * Получаем ID автомобилей, забронированных
     * на пересекающийся интервал времени.
     */
    private function getBusyCarIds(DateTime $start, DateTime $finish): array
    {
        $hlBlock = $this->getHLBlock('Scheduler');

        $entity = HighloadBlockTable::compileEntity($hlBlock);
        $entityClass = $entity->getDataClass();

        $result = $entityClass::getList([
            'filter' => [
                '<UF_START' => $finish,
                '>UF_FINISH' => $start,
            ],
            'select' => [
                'UF_CAR',
            ],
        ]);

        $busyCarIds = [];

        while ($row = $result->fetch()) {
            $busyCarIds[(int)$row['UF_CAR']] = true;
        }

        return $busyCarIds;
    }

    /**
     * Получаем HL-блок по имени.
     */
    private function getHLBlock(string $name): array
    {
        $hlBlock = HighloadBlockTable::getList([
            'filter' => [
                '=NAME' => $name,
            ],
        ])->fetch();

        if (!$hlBlock) {
            throw new \Exception(
                'HL-блок ' . $name . ' не найден'
            );
        }

        return $hlBlock;
    }
}
<?php

use Bitrix\Highloadblock\HighloadBlockLangTable;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

Loc::loadMessages(__FILE__);

/** @var \Bitrix\Main\ORM\Data\DeleteResult $result */
class only_garage extends CModule
{
    public $MODULE_ID = 'only.garage';
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;

    public function __construct()
    {
        $arModuleVersion = [];
        include __DIR__ . '/version.php';

        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = Loc::getMessage('ONLY_GARAGE_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('ONLY_GARAGE_MODULE_DESCRIPTION');
    }

    public function DoInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);

        $this->registerEvents();

        $this->InstallDb();
        $this->InstallFiles();
    }

    public function DoUninstall()
    {
        $this->unregisterEvents();

        $this->UnInstallFiles();
        $this->UnInstallDb();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    public function InstallFiles()
    {
        CopyDirFiles(
            __DIR__ . '/components',
            $_SERVER['DOCUMENT_ROOT'] . '/local/components',
            true,
            true
        );
    }

    public function UnInstallFiles()
    {
        Directory::deleteDirectory(
            $_SERVER['DOCUMENT_ROOT'] . '/local/components/only'
        );

        return true;
    }

    public function InstallDb()
    {
        Loader::includeModule('iblock');
        Loader::includeModule('highloadblock');

        $this->createHLoadBlockComforts();
        $this->createHLoadBlockPositions();
        $this->createHLoadBlockModels();
        $this->createHLoadBlockPositionComforts();

        $this->createIBlockCars();

        $this->createHLoadBlockScheduler();

        $this->createUserFieldPosition();
    }

    public function UnInstallDb()
    {
        Loader::includeModule('iblock');
        Loader::includeModule('highloadblock');

        $this->deleteUserFieldPosition();

        $this->deleteHLoadBlockScheduler();

        $this->deleteIBlockCars();

        $this->deleteHLoadBlockComforts();
        $this->deleteHLoadBlockPositions();
        $this->deleteHLoadBlockModels();
        $this->deleteHLoadBlockPositionComforts();
    }

    /* Events */
    private function registerEvents()
    {
        RegisterModuleDependences(
            'iblock',
            'OnIBlockPropertyBuildList',
            $this->MODULE_ID,
            'OnlyGarageDriverProperty',
            'getUserType',
            100,
            '/include/only_garage_driver_property.php' // путь относительно каталога модуля
        );

        RegisterModuleDependences(
            'main',
            'OnUserTypeBuildList',
            $this->MODULE_ID,
            'OnlyGarageUserHLField',
            'getUserTypeDescription',
            100,
            '/lib/UserField/OnlyGarageUserHLField.php'
        );
    }

    private function unregisterEvents()
    {
        UnRegisterModuleDependences(
            'iblock',
            'OnIBlockPropertyBuildList',
            $this->MODULE_ID,
            'OnlyGarageDriverProperty',
            'getUserType'
        );

        UnRegisterModuleDependences(
            'main',
            'OnUserTypeBuildList',
            $this->MODULE_ID,
            'OnlyGarageUserHLField',
            'getUserTypeDescription'
        );
    }

    /* InfoBlock - Cars */
    private function createIBlockCars()
    {
        // 1. Создаём тип инфоблока
        $iblockType = new CIBlockType();

        $typeFields = [
            'ID' => 'garage',
            'SECTIONS' => 'N',
            'IN_RSS' => 'N',
            'SORT' => 100,
            'LANG' => [
                'ru' => [
                    'NAME' => 'Гараж',
                    'SECTION_NAME' => 'Гараж',
                    'ELEMENT_NAME' => 'Гараж',
                ],
            ],
        ];

        $typeId = $iblockType->Add($typeFields);

        if (!$typeId) {
            throw new Exception($iblockType->LAST_ERROR);
        }

        // 2. Создаём сам инфоблок
        $iblock = new CIBlock();

        $iblockFields = [
            'NAME' => 'Автомобили',
            'ACTIVE' => 'Y',
            'CODE' => 'cars',
            'IBLOCK_TYPE_ID' => 'garage',
            'SITE_ID' => ['s1'],
            'SORT' => 100,
            'GROUP_ID' => [
                '2' => 'R',
            ],
            'VERSION' => 2,
        ];

        $iblockId = $iblock->Add($iblockFields);

        if (!$iblockId) {
            throw new Exception($iblock->LAST_ERROR);
        }

        // 3. Создаём свойства инфоблока
        $property = new CIBlockProperty();

        $driverFields = [
            'NAME' => 'Водитель',
            'CODE' => 'DRIVER_ID',
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'OnlyGarageDriver',
            'IBLOCK_ID' => $iblockId,
            'SORT' => 100,
            'ACTIVE' => 'Y',
            'IS_REQUIRED' => 'Y',
        ];
        $driverPropertyId = $property->Add($driverFields);

        if (!$driverPropertyId) {
            throw new Exception($property->LAST_ERROR);
        }

        $modelFields = [
            'NAME' => 'Модель',
            'CODE' => 'MODEL_ID',
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'directory',
            'USER_TYPE_SETTINGS' => [
                'TABLE_NAME' => 'b_models',
                'VERSION' => 1,
                'SHOW' => 'Y',
            ],
            'IBLOCK_ID' => $iblockId,
            'SORT' => 100,
            'ACTIVE' => 'Y',
            'IS_REQUIRED' => 'Y',
        ];
        $modelPropertyId = $property->Add($modelFields);

        if (!$modelPropertyId) {
            throw new Exception($property->LAST_ERROR);
        }
    }

    private function deleteIBlockCars()
    {
        // 1. Находим инфоблок cars
        $iblock = CIBlock::GetList(
            [],
            [
                'CODE' => 'cars',
                'IBLOCK_TYPE_ID' => 'garage',
            ]
        )->Fetch();

        if (!$iblock) {
            return;
        }

        $iblockId = (int)$iblock['ID'];

        // 2.1. Находим свойство DRIVER_ID
        $property = CIBlockProperty::GetList(
            [],
            [
                'IBLOCK_ID' => $iblockId,
                'CODE' => 'DRIVER_ID',
            ]
        )->Fetch();

        // 3.1. Удаляем свойство
        if ($property) {
            if (!CIBlockProperty::Delete($property['ID'])) {
                throw new \Exception(
                    'Не удалось удалить свойство DRIVER_ID'
                );
            }
        }

        // 4. Удаляем инфоблок
        if (!CIBlock::Delete($iblockId)) {
            throw new \Exception(
                'Не удалось удалить инфоблок cars'
            );
        }

        // 5. Удаляем тип инфоблока
        if (!CIBlockType::Delete('garage')) {
            throw new \Exception(
                'Не удалось удалить тип инфоблока garage'
            );
        }
    }

    /* HL-block -  Car Comforts */
    private function createHLoadBlockComforts()
    {
        // 1. Создаём HL-блок
        $result = HighloadBlockTable::add([
            'NAME' => 'CarComfort',
            'TABLE_NAME' => 'b_car_comforts',
        ]);

        if (!$result->isSuccess()) {
            throw new Exception(
                implode(', ', $result->getErrorMessages())
            );
        }

        $hlBlockId = $result->getId();

        $langResult = HighloadBlockLangTable::add([
            'ID' => $hlBlockId,
            'LID' => 'ru',
            'NAME' => 'Комфорт-категории автомобилей',
        ]);

        // 2. Создаём поле UF_CAR_COMFORT
        $userField = new CUserTypeEntity();

        $fieldFields = [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_CAR_COMFORT',
            'USER_TYPE_ID' => 'string',
            'XML_ID' => 'UF_CAR_COMFORT',
            'SORT' => 100,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [
                'SIZE' => 20,
                'ROWS' => 1,
                'REGEXP' => '',
                'MIN_LENGTH' => 0,
                'MAX_LENGTH' => 255,
                'DEFAULT_VALUE' => '',
            ],
        ];

        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception('Не удалось создать UF_CAR_COMFORT');
        }

        $comfortValues = [
            ['UF_CAR_COMFORT' => 'Эконом'],
            ['UF_CAR_COMFORT' => 'Комфорт'],
            ['UF_CAR_COMFORT' => 'Бизнес'],
            ['UF_CAR_COMFORT' => 'Премиум'],
        ];
        $this->addHLBlockValues($hlBlockId, $comfortValues);
    }

    private function deleteHLoadBlockComforts()
    {
        // 1. Находим HL-блок Comforts
        $hlBlock = HighloadBlockTable::getList([
            'filter' => [
                '=NAME' => 'CarComfort',
                '=TABLE_NAME' => 'b_car_comforts',
            ],
            'select' => ['ID'],
        ])->fetch();

        // Если HL-блок не найден, удалять нечего
        if (!$hlBlock) {
            return;
        }

        $hlBlockId = $hlBlock['ID'];

        // 2. Находим пользовательское поле UF_CAR_COMFORT
        $userField = CUserTypeEntity::GetList([], [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_CAR_COMFORT',
        ])->Fetch();

        // 3. Удаляем пользовательское поле
        if ($userField) {
            $userTypeEntity = new CUserTypeEntity();

            if (!$userTypeEntity->Delete($userField['ID'])) {
                throw new \Exception('Не удалось удалить UF_CAR_COMFORT');
            }
        }

        // 4. Удаляем HL-блок
        $result = HighloadBlockTable::delete($hlBlockId);

        if (!$result->isSuccess()) {
            throw new \Exception(
                implode(', ', $result->getErrorMessages())
            );
        }
    }

    /* HL-block -  Positions */
    private function createHLoadBlockPositions()
    {
        // 1. Создаём HL-блок
        $result = HighloadBlockTable::add([
            'NAME' => 'Positions',
            'TABLE_NAME' => 'b_positions',
        ]);

        if (!$result->isSuccess()) {
            throw new Exception(
                implode(', ', $result->getErrorMessages())
            );
        }

        $hlBlockId = $result->getId();

        $langResult = HighloadBlockLangTable::add([
            'ID' => $hlBlockId,
            'LID' => 'ru',
            'NAME' => 'Должности',
        ]);

        // 2. Создаём поле UF_POSITION
        $userField = new CUserTypeEntity();

        $fieldFields = [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_POSITION',
            'USER_TYPE_ID' => 'string',
            'XML_ID' => 'UF_POSITION',
            'SORT' => 100,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [
                'SIZE' => 20,
                'ROWS' => 1,
                'REGEXP' => '',
                'MIN_LENGTH' => 0,
                'MAX_LENGTH' => 255,
                'DEFAULT_VALUE' => '',
            ],
        ];

        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception('Не удалось создать UF_POSITION');
        }

        $positionValues = [
            ['UF_POSITION' => 'Менеджер'],
            ['UF_POSITION' => 'Старший менеджер'],
            ['UF_POSITION' => 'Руководитель отдела'],
            ['UF_POSITION' => 'Директор'],
            ['UF_POSITION' => 'Генеральный директор'],
        ];
        $this->addHLBlockValues($hlBlockId, $positionValues);
    }

    private function deleteHLoadBlockPositions()
    {
        // 1. Находим HL-блок Positions
        $hlBlock = HighloadBlockTable::getList([
            'filter' => [
                '=NAME' => 'Positions',
                '=TABLE_NAME' => 'b_positions',
            ],
            'select' => ['ID'],
        ])->fetch();

        // Если HL-блок не найден, удалять нечего
        if (!$hlBlock) {
            return;
        }

        $hlBlockId = $hlBlock['ID'];

        // 2. Находим пользовательское поле UF_POSITION
        $userField = CUserTypeEntity::GetList([], [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_POSITION',
        ])->Fetch();

        // 3. Удаляем пользовательское поле
        if ($userField) {
            $userTypeEntity = new CUserTypeEntity();

            if (!$userTypeEntity->Delete($userField['ID'])) {
                throw new \Exception('Не удалось удалить UF_POSITION');
            }
        }

        // 4. Удаляем HL-блок
        $result = HighloadBlockTable::delete($hlBlockId);

        if (!$result->isSuccess()) {
            throw new \Exception(
                implode(', ', $result->getErrorMessages())
            );
        }
    }

    /* HL-block -  Models */
    private function createHLoadBlockModels()
    {
        // 1. Создаём HL-блок
        $result = HighloadBlockTable::add([
            'NAME' => 'Models',
            'TABLE_NAME' => 'b_models',
        ]);

        if (!$result->isSuccess()) {
            throw new Exception(
                implode(', ', $result->getErrorMessages())
            );
        }

        $hlBlockId = $result->getId();

        $langResult = HighloadBlockLangTable::add([
            'ID' => $hlBlockId,
            'LID' => 'ru',
            'NAME' => 'Модели',
        ]);

        if (!$langResult->isSuccess()) {
            throw new Exception(
                implode(', ', $langResult->getErrorMessages())
            );
        }

        // 2. Создаем пользовательские поля
        $userField = new CUserTypeEntity();

        // 2.1. Создаём поле UF_NAME
        $fieldFields = [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_NAME',
            'USER_TYPE_ID' => 'string',
            'XML_ID' => 'UF_NAME',
            'SORT' => 100,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [
                'SIZE' => 20, 'ROWS' => 1, 'REGEXP' => '',
                'MIN_LENGTH' => 0, 'MAX_LENGTH' => 255, 'DEFAULT_VALUE' => '',
            ],
        ];
        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception('Не удалось создать UF_NAME');
        }

        // 2.2. Создаём поле UF_XML_ID — по нему тип directory строит список
        $fieldFields = [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_XML_ID',
            'USER_TYPE_ID' => 'string',
            'XML_ID' => 'UF_XML_ID',
            'SORT' => 150,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [
                'SIZE' => 20, 'ROWS' => 1, 'REGEXP' => '',
                'MIN_LENGTH' => 0, 'MAX_LENGTH' => 255, 'DEFAULT_VALUE' => '',
            ],
        ];
        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception('Не удалось создать UF_XML_ID');
        }

        // 2.3. Создаём поле UF_COMFORT — привязка к HL-блоку CarComfort
        $comfortHLBlock = $this->getHLBlockByName('CarComfort');
        $fieldFields = [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_COMFORT',
            'USER_TYPE_ID' => 'hlblock',
            'XML_ID' => 'UF_COMFORT',
            'SORT' => 200,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [
                'HLBLOCK_ID' => $comfortHLBlock['ID'],
                'HLFIELD_ID' => $this->getHLBlockFieldId(
                    (int)$comfortHLBlock['ID'],
                    'UF_CAR_COMFORT'
                ),
                'DEFAULT_VALUE' => '',
                'DISPLAY' => 'LIST',
                'LIST_HEIGHT' => 1,
            ],
        ];

        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception('Не удалось создать UF_COMFORT');
        }

        $modelValues = [
            ['UF_NAME' => 'Lada Granta', 'UF_XML_ID' => 'lada_granta', 'UF_COMFORT' => 1],
            ['UF_NAME' => 'Lada Vesta', 'UF_XML_ID' => 'lada_vesta', 'UF_COMFORT' => 1],
            ['UF_NAME' => 'Hyundai Solaris', 'UF_XML_ID' => 'hyundai_solaris', 'UF_COMFORT' => 1],
            ['UF_NAME' => 'Skoda Octavia', 'UF_XML_ID' => 'skoda_octavia', 'UF_COMFORT' => 2],
            ['UF_NAME' => 'Kia K5', 'UF_XML_ID' => 'kia_k5', 'UF_COMFORT' => 2],
            ['UF_NAME' => 'Toyota Camry', 'UF_XML_ID' => 'toyota_camry', 'UF_COMFORT' => 2],
            ['UF_NAME' => 'BMW 5 Series', 'UF_XML_ID' => 'bmw_5', 'UF_COMFORT' => 3],
            ['UF_NAME' => 'Mercedes-Benz E-Class', 'UF_XML_ID' => 'mb_e_class', 'UF_COMFORT' => 3],
            ['UF_NAME' => 'BMW 7 Series', 'UF_XML_ID' => 'bmw_7', 'UF_COMFORT' => 4],
            ['UF_NAME' => 'Mercedes-Benz S-Class', 'UF_XML_ID' => 'mb_s_class', 'UF_COMFORT' => 4],
        ];

        $this->addHLBlockValues($hlBlockId, $modelValues);
    }

    private function deleteHLoadBlockModels()
    {
        // 1. Находим HL-блок Models
        $hlBlock = HighloadBlockTable::getList([
            'filter' => [
                '=NAME' => 'Models',
                '=TABLE_NAME' => 'b_models',
            ],
            'select' => ['ID'],
        ])->fetch();

        // Если HL-блок не найден, удалять нечего
        if (!$hlBlock) {
            return;
        }

        $hlBlockId = $hlBlock['ID'];

        // 2. Находим пользовательское поле UF_NAME
        $userField = CUserTypeEntity::GetList([], [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_NAME',
        ])->Fetch();

        // 3. Удаляем пользовательское поле
        if ($userField) {
            $userTypeEntity = new CUserTypeEntity();

            if (!$userTypeEntity->Delete($userField['ID'])) {
                throw new \Exception('Не удалось удалить UF_NAME');
            }
        }

        // 4. Удаляем HL-блок
        $result = HighloadBlockTable::delete($hlBlockId);

        if (!$result->isSuccess()) {
            throw new \Exception(
                implode(', ', $result->getErrorMessages())
            );
        }
    }

    /* HL-block -  PositionComforts */
    private function createHLoadBlockPositionComforts()
    {
        // 1. Создаём HL-блок
        $result = HighloadBlockTable::add([
            'NAME' => 'PositionComforts',
            'TABLE_NAME' => 'b_position_comforts',
        ]);

        if (!$result->isSuccess()) {
            throw new Exception(
                implode(', ', $result->getErrorMessages())
            );
        }

        $hlBlockId = $result->getId();

        $langResult = HighloadBlockLangTable::add([
            'ID' => $hlBlockId,
            'LID' => 'ru',
            'NAME' => 'Должность-Комфорт',
        ]);

        if (!$langResult->isSuccess()) {
            throw new Exception(
                implode(', ', $langResult->getErrorMessages())
            );
        }

        // 2. Создаем пользовательские поля
        $userField = new CUserTypeEntity();

        // 2.1. Создаём поле UF_POSITION
        $positionsHLBlock = $this->getHLBlockByName('Positions');

        $fieldFields = [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_POSITION',
            'USER_TYPE_ID' => 'hlblock',
            'XML_ID' => 'UF_POSITION',
            'SORT' => 200,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [
                'HLBLOCK_ID' => $positionsHLBlock['ID'],
                'HLFIELD_ID' => $this->getHLBlockFieldId(
                    (int)$positionsHLBlock['ID'],
                    'UF_POSITION'
                ),
                'DEFAULT_VALUE' => '',
                'DISPLAY' => 'LIST',
                'LIST_HEIGHT' => 1,
            ],
        ];

        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception('Не удалось создать UF_POSITION');
        }

        // 2.2. Создаём поле UF_COMFORT — привязка к HL-блоку CarComfort
        $comfortsHLBlock = $this->getHLBlockByName('CarComfort');

        $fieldFields = [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_COMFORT',
            'USER_TYPE_ID' => 'hlblock',
            'XML_ID' => 'UF_COMFORT',
            'SORT' => 200,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [
                'HLBLOCK_ID' => $comfortsHLBlock['ID'],
                'HLFIELD_ID' => $this->getHLBlockFieldId(
                    (int)$comfortsHLBlock['ID'],
                    'UF_CAR_COMFORT'
                ),
                'DEFAULT_VALUE' => '',
                'DISPLAY' => 'LIST',
                'LIST_HEIGHT' => 1,
            ],
        ];

        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception('Не удалось создать UF_COMFORT');
        }

        /* --------------------- */

        $modelValues = [
            ['UF_POSITION' => 1, 'UF_XML_ID' => 'lada_granta_econom', 'UF_COMFORT' => 1],
            ['UF_POSITION' => 1, 'UF_XML_ID' => 'lada_vesta_econom', 'UF_COMFORT' => 1],
            ['UF_POSITION' => 1, 'UF_XML_ID' => 'hyundai_solaris_econom', 'UF_COMFORT' => 1],
            ['UF_POSITION' => 2, 'UF_XML_ID' => 'skoda_octavia_comfort', 'UF_COMFORT' => 2],
            ['UF_POSITION' => 2, 'UF_XML_ID' => 'kia_k5_comfort', 'UF_COMFORT' => 2],
            ['UF_POSITION' => 2, 'UF_XML_ID' => 'toyota_camry_comfort', 'UF_COMFORT' => 2],
            ['UF_POSITION' => 3, 'UF_XML_ID' => 'bmw_5_business', 'UF_COMFORT' => 3],
            ['UF_POSITION' => 3, 'UF_XML_ID' => 'mb_e_class_business', 'UF_COMFORT' => 3],
            ['UF_POSITION' => 4, 'UF_XML_ID' => 'bmw_7_premium', 'UF_COMFORT' => 4],
            ['UF_POSITION' => 4, 'UF_XML_ID' => 'mb_s_class_premium', 'UF_COMFORT' => 4],
            ['UF_POSITION' => 5, 'UF_XML_ID' => 'bmw_7_premium_5', 'UF_COMFORT' => 4],
            ['UF_POSITION' => 5, 'UF_XML_ID' => 'mb_s_class_premium_5', 'UF_COMFORT' => 4],
        ];

        $this->addHLBlockValues($hlBlockId, $modelValues);
    }

    private function deleteHLoadBlockPositionComforts()
    {
        // 1. Находим HL-блок PositionComforts
        $hlBlock = HighloadBlockTable::getList([
            'filter' => [
                '=NAME' => 'PositionComforts',
                '=TABLE_NAME' => 'b_position_comforts',
            ],
            'select' => ['ID'],
        ])->fetch();

        // Если HL-блок не найден, удалять нечего
        if (!$hlBlock) {
            return;
        }

        $hlBlockId = $hlBlock['ID'];

        // 2. Удаляем HL-блок
        $result = HighloadBlockTable::delete($hlBlockId);

        if (!$result->isSuccess()) {
            throw new \Exception(
                implode(', ', $result->getErrorMessages())
            );
        }
    }

    /* HL-block -  Scheduler */

    private function createHLoadBlockScheduler()
    {
        // 1. Создаём HL-блок
        $result = HighloadBlockTable::add([
            'NAME' => 'Scheduler',
            'TABLE_NAME' => 'b_scheduler',
        ]);

        if (!$result->isSuccess()) {
            throw new Exception(
                implode(', ', $result->getErrorMessages())
            );
        }

        $hlBlockId = $result->getId();

        // 2. Добавляем название HL-блока
        $langResult = HighloadBlockLangTable::add([
            'ID' => $hlBlockId,
            'LID' => 'ru',
            'NAME' => 'Расписание',
        ]);

        if (!$langResult->isSuccess()) {
            throw new Exception(
                implode(', ', $langResult->getErrorMessages())
            );
        }

        // 3. Находим инфоблок Cars
        $iblock = CIBlock::GetList(
            [],
            [
                'CODE' => 'cars',
                'IBLOCK_TYPE_ID' => 'garage',
            ]
        )->Fetch();

        if (!$iblock) {
            throw new Exception('Инфоблок Cars не найден');
        }

        $iblockId = (int)$iblock['ID'];

        // 4. Создаём пользовательские поля
        $userField = new CUserTypeEntity();

        // 4.1. UF_USER — пользователь вне группы водителей
        $fieldFields = [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_USER',
            'USER_TYPE_ID' => 'onlygarage_user',
            'XML_ID' => 'USER',
            'SORT' => 100,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'EDIT_FORM_LABEL' => [
                'ru' => 'Пользователь',
            ],
            'LIST_COLUMN_LABEL' => [
                'ru' => 'Пользователь',
            ],
            'LIST_FILTER_LABEL' => [
                'ru' => 'Пользователь',
            ],
            'SETTINGS' => [],
        ];

        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception(
                'Не удалось создать UF_USER: ' . $userField->LAST_ERROR
            );
        }

        // 4.2. UF_CAR — привязка к элементу инфоблока Cars
        $fieldFields = [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_CAR',
            'USER_TYPE_ID' => 'iblock_element',
            'XML_ID' => 'CAR',
            'SORT' => 200,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'EDIT_FORM_LABEL' => [
                'ru' => 'Автомобиль',
            ],
            'LIST_COLUMN_LABEL' => [
                'ru' => 'Автомобиль',
            ],
            'LIST_FILTER_LABEL' => [
                'ru' => 'Автомобиль',
            ],
            'SETTINGS' => [
                'IBLOCK_ID' => $iblockId,
                'DISPLAY' => 'LIST',
                'LIST_HEIGHT' => 1,
                'DEFAULT_VALUE' => '',
                'ACTIVE_FILTER' => 'Y',
            ],
        ];

        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception(
                'Не удалось создать UF_CAR: ' . $userField->LAST_ERROR
            );
        }

        // 4.3. UF_START — дата и время начала
        $fieldFields = [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_START',
            'USER_TYPE_ID' => 'datetime',
            'XML_ID' => 'START',
            'SORT' => 300,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'EDIT_FORM_LABEL' => [
                'ru' => 'Начало',
            ],
            'LIST_COLUMN_LABEL' => [
                'ru' => 'Начало',
            ],
            'LIST_FILTER_LABEL' => [
                'ru' => 'Начало',
            ],
            'SETTINGS' => [
                'DEFAULT_VALUE' => '',
                'USE_TIME' => 'Y',
            ],
        ];

        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception(
                'Не удалось создать UF_START: ' . $userField->LAST_ERROR
            );
        }

        // 4.4. UF_FINISH — дата и время окончания
        $fieldFields = [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => 'UF_FINISH',
            'USER_TYPE_ID' => 'datetime',
            'XML_ID' => 'FINISH',
            'SORT' => 400,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'EDIT_FORM_LABEL' => [
                'ru' => 'Окончание',
            ],
            'LIST_COLUMN_LABEL' => [
                'ru' => 'Окончание',
            ],
            'LIST_FILTER_LABEL' => [
                'ru' => 'Окончание',
            ],
            'SETTINGS' => [
                'DEFAULT_VALUE' => '',
                'USE_TIME' => 'Y',
            ],
        ];

        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception(
                'Не удалось создать UF_FINISH: ' . $userField->LAST_ERROR
            );
        }
    }

    private function deleteHLoadBlockScheduler()
    {
        // 1. Находим HL-блок Scheduler
        $hlBlock = HighloadBlockTable::getList([
            'filter' => [
                '=NAME' => 'Scheduler',
                '=TABLE_NAME' => 'b_scheduler',
            ],
            'select' => ['ID'],
        ])->fetch();

        // Если HL-блок не найден, удалять нечего
        if (!$hlBlock) {
            return;
        }

        $hlBlockId = (int)$hlBlock['ID'];

        // 2. Получаем все пользовательские поля HL-блока
        $userFields = CUserTypeEntity::GetList([], [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
        ]);

        $userTypeEntity = new CUserTypeEntity();

        // 3. Удаляем пользовательские поля
        while ($userField = $userFields->Fetch()) {
            if (!$userTypeEntity->Delete($userField['ID'])) {
                throw new Exception(
                    'Не удалось удалить поле ' . $userField['FIELD_NAME']
                );
            }
        }

        // 4. Удаляем HL-блок
        $result = HighloadBlockTable::delete($hlBlockId);

        if (!$result->isSuccess()) {
            throw new Exception(
                implode(', ', $result->getErrorMessages())
            );
        }
    }

    /* UF_POSITION for USER  */
    private function createUserFieldPosition()
    {
        // 1. Получаем HL-блок Positions
        $positionsHLBlock = $this->getHLBlockByName('Positions');

        if (!$positionsHLBlock) {
            throw new Exception('HL-блок Positions не найден');
        }

        $hlBlockId = (int)$positionsHLBlock['ID'];

        // 2. Создаём пользовательское поле стандартного пользователя Bitrix
        $userField = new CUserTypeEntity();

        $fieldFields = [
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => 'UF_POSITION',
            'USER_TYPE_ID' => 'hlblock',
            'XML_ID' => 'USER_POSITION',
            'SORT' => 200,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'EDIT_FORM_LABEL' => [
                'ru' => 'Должность',
                'en' => 'Position',
            ],
            'LIST_COLUMN_LABEL' => [
                'ru' => 'Должность',
                'en' => 'Position',
            ],
            'LIST_FILTER_LABEL' => [
                'ru' => 'Должность',
                'en' => 'Position',
            ],
            'SETTINGS' => [
                'HLBLOCK_ID' => $hlBlockId,
                'HLFIELD_ID' => $this->getHLBlockFieldId(
                    $hlBlockId,
                    'UF_POSITION'
                ),
                'DEFAULT_VALUE' => '',
                'DISPLAY' => 'LIST',
                'LIST_HEIGHT' => 1,
            ],
        ];

        $fieldId = $userField->Add($fieldFields);

        if (!$fieldId) {
            throw new Exception(
                'Не удалось создать пользовательское поле UF_POSITION: '
                . $userField->LAST_ERROR
            );
        }
    }

    private function deleteUserFieldPosition()
    {
        $userField = CUserTypeEntity::GetList(
            [],
            [
                'ENTITY_ID' => 'USER',
                'FIELD_NAME' => 'UF_POSITION',
            ]
        )->Fetch();

        if ($userField) {
            $userTypeEntity = new CUserTypeEntity();

            if (!$userTypeEntity->Delete($userField['ID'])) {
                throw new Exception(
                    'Не удалось удалить пользовательское поле UF_POSITION'
                );
            }
        }
    }

    /* Private Methods */
    private function addHLBlockValues(int $hlBlockId, array $comfortValues)
    {
        // 1. Находим HL-блок
        $hlBlock = HighloadBlockTable::getList([
            'filter' => [
                '=ID' => $hlBlockId,
            ],
            'select' => ['ID', 'NAME', 'TABLE_NAME'],
        ])->fetch();

        if (!$hlBlock) {
            throw new \Exception('HL-блок не найден');
        }

        // 2. Получаем ORM-класс для работы с записями
        $entity = HighloadBlockTable::compileEntity($hlBlock);
        $entityClass = $entity->getDataClass();

        // 3. Добавляем значения справочника
        foreach ($comfortValues as $values) {
            $result = $entityClass::add($values);

            if (!$result->isSuccess()) {
                throw new \Exception(
                    implode(', ', $result->getErrorMessages())
                );
            }
        }
    }

    private function getHLBlockByName(string $name)
    {
        $hlBlock = HighloadBlockTable::getList([
            'filter' => [
                '=NAME' => $name,
            ],
            'select' => ['ID'],
        ])->fetch();

        return $hlBlock;
    }

    private function getHLBlockFieldId(int $hlBlockId, string $fieldName): int
    {
        $field = CUserTypeEntity::GetList([], [
            'ENTITY_ID' => 'HLBLOCK_' . $hlBlockId,
            'FIELD_NAME' => $fieldName,
        ])->Fetch();

        if (!$field) {
            throw new Exception("Поле {$fieldName} не найдено");
        }

        return (int)$field['ID'];
    }
}
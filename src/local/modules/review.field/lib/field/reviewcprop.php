<?php

namespace Review\Field;

use \Bitrix\Main\Localization\Loc;
use CFileMan;

Loc::loadMessages(__FILE__);

class ReviewCProp
{
    public static function GetUserTypeDescription()
    {
        return array(
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'C',
            'DESCRIPTION' => Loc::getMessage('IEX_CPROP_DESC'),
            'GetPropertyFieldHtml' => array(__CLASS__,  'GetPropertyFieldHtml'),
            'ConvertToDB' => array(__CLASS__, 'ConvertToDB'),
            'ConvertFromDB' => array(__CLASS__,  'ConvertFromDB'),
            'GetSettingsHTML' => array(__CLASS__, 'GetSettingsHTML'),
            'PrepareSettings' => array(__CLASS__, 'PrepareUserSettings'),
            'GetLength' => array(__CLASS__, 'GetLength'),
            'GetPublicViewHTML' => array(__CLASS__, 'GetPublicViewHTML'),
            'GetAdminListViewHTML' => array(__CLASS__, 'GetAdminListViewHTML'),
        );
    }

    // Группа 1. Отображение формы

    public static function GetPropertyFieldHtml(
            $arProperty,
            $value,
            $strHTMLControlName
    ) {
        $data = $value['VALUE'];

        if (!is_array($data)) {
            $data = [];
        }

        $title = htmlspecialcharsbx($data['Title'] ?? '');
        $author = htmlspecialcharsbx($data['Author'] ?? '');

        $content = $data['ContentHtml']['TEXT'] ?? '';
        $contentType = $data['ContentHtml']['TYPE'] ?? 'HTML';

        ob_start();

        ?>
        <div class="review-cprop">

            <div>
                <label><?= Loc::getMessage('REVIEW_CPROP_FIELD_TITLE') ?></label>
                <br>
                <input
                        type="text"
                        name="<?= $strHTMLControlName['VALUE'] ?>[Title]"
                        value="<?= $title ?>"
                >
            </div>

            <div>
                <label><?= Loc::getMessage('REVIEW_CPROP_FIELD_AUTHOR') ?></label>
                <br>
                <input
                        type="text"
                        name="<?= $strHTMLControlName['VALUE'] ?>[Author]"
                        value="<?= $author ?>"
                >
            </div>

            <div>
                <label><?= Loc::getMessage('REVIEW_CPROP_FIELD_CONTENT') ?></label>
                <br>
                <?php

                $textName = preg_replace(
                        '/([^a-z0-9])/i',
                        '_',
                        $strHTMLControlName['VALUE'] . '[ContentHtml][TEXT]'
                );

                $typeName = preg_replace(
                        '/([^a-z0-9])/i',
                        '_',
                        $strHTMLControlName['VALUE'] . '[ContentHtml][TYPE]'
                );

                CFileMan::AddHTMLEditorFrame(
                        $textName,
                        $content,
                        $typeName,
                        strtolower($contentType),
                        [
                                'height' => 300,
                                'width' => '100%',
                        ],
                        'N',
                        0,
                        '',
                        ''
                );
                ?>
            </div>

        </div>
        <?php

        return ob_get_clean();
    }

    // Группа 2. Сохранение и получение данных

    public static function ConvertToDB($arProperty, $value)
    {
        $data = $value['VALUE'] ?? [];

        if (!is_array($data)) {
            $data = [];
        }

        $propertyId = (int)$arProperty['ID'];

        $textKey = "PROP_{$propertyId}__n0__VALUE__ContentHtml__TEXT_";
        $typeKey = "PROP_{$propertyId}__n0__VALUE__ContentHtml__TYPE_";

        $data['ContentHtml'] = [
                'TEXT' => $_POST[$textKey] ?? '',
                'TYPE' => strtoupper($_POST[$typeKey] ?? 'HTML'),
        ];

        return [
                'VALUE' => json_encode(
                        $data,
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ),
        ];
    }

    public static function ConvertFromDB($arProperty, $value)
    {
        if (empty($value['VALUE'])) {
            $value['VALUE'] = [];
            return $value;
        }

        $data = json_decode($value['VALUE'], true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            $value['VALUE'] = $data;
        } else {
            $value['VALUE'] = [];
        }

        return $value;
    }

    // Группа 3. Настройки и проверка

    public static function GetSettingsHTML(
            $arProperty,
            $strHTMLControlName,
            &$arPropertyFields
    ) {
        $arPropertyFields = [
                'USER_TYPE_SETTINGS_TITLE' => Loc::getMessage('IEX_CPROP_SETTINGS_TITLE'),
                'HIDE' => [
                        'ROW_COUNT',
                        'COL_COUNT',
                        'DEFAULT_VALUE',
                        'SEARCHABLE',
                        'SMART_FILTER',
                        'WITH_DESCRIPTION',
                        'FILTRABLE',
                        'MULTIPLE_CNT',
                ],
                'SET' => [
                        'SMART_FILTER' => 'N',
                        'FILTRABLE' => 'N',
                ],
        ];

        return '';
    }

    public static function PrepareUserSettings($arProperty)
    {
        return [];
    }

    public static function GetLength($arProperty, $arValue)
    {
        $data = $arValue['VALUE'] ?? [];

        if (!is_array($data)) {
            return false;
        }

        // Заголовок
        if (trim((string)($data['Title'] ?? '')) !== '') {
            return true;
        }

        // Автор
        if (trim((string)($data['Author'] ?? '')) !== '') {
            return true;
        }

        // HTML-содержимое
        $content = $data['ContentHtml']['TEXT'] ?? '';

        if (trim(strip_tags((string)$content)) !== '') {
            return true;
        }

        return false;
    }

    public static function GetPublicViewHTML($arProperty, $value, $strHTMLControlName)
    {
        file_put_contents(
                $_SERVER['DOCUMENT_ROOT'] . '/upload/review-public.log',
                print_r($value, true) . "\n----------------\n",
                FILE_APPEND
        );

        $data = $value['VALUE'] ?? [];

        if (!is_array($data)) {
            return '';
        }

        $title = htmlspecialcharsbx($data['Title'] ?? '');
        $author = htmlspecialcharsbx($data['Author'] ?? '');

        $content = $data['ContentHtml']['TEXT'] ?? '';
        $contentType = strtoupper($data['ContentHtml']['TYPE'] ?? 'HTML');

        if ($contentType !== 'HTML') {
            $content = htmlspecialcharsbx($content);
        }

        ob_start();
        ?>
        <div class="review-cprop-view">
            <?php if ($title !== ''): ?>
                <div class="review-cprop-view__title">
                    <?= $title ?>
                </div>
            <?php endif; ?>

            <?php if ($author !== ''): ?>
                <div class="review-cprop-view__author">
                    <?= $author ?>
                </div>
            <?php endif; ?>

            <?php if ($content !== ''): ?>
                <div class="review-cprop-view__content">
                    <?= $content ?>
                </div>
            <?php endif; ?>
        </div>
        <?php

        return ob_get_clean();
    }

    public static function GetAdminListViewHTML(
            $arProperty,
            $value,
            $strHTMLControlName
    ) {
        $data = $value['VALUE'] ?? [];

        if (!is_array($data)) {
            return '';
        }

        $title = htmlspecialcharsbx($data['Title'] ?? '');
        $author = htmlspecialcharsbx($data['Author'] ?? '');

        $result = [];

        if ($title !== '') {
            $result[] = '<b>' . $title . '</b>';
        }

        if ($author !== '') {
            $result[] = $author;
        }

        return implode('<br>', $result);
    }
}
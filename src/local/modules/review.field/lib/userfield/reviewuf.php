<?php

namespace Review\Field\UserField;

use CFileMan;

class ReviewUF
{
    public static function GetUserTypeDescription()
    {
        return [
            'USER_TYPE_ID' => 'review',
            'CLASS_NAME' => __CLASS__,
            'DESCRIPTION' => 'Комплексное поле «Рецензия»',
            'BASE_TYPE' => 'string',
        ];
    }

    public static function GetDBColumnType($arUserField)
    {
        global $DB;

        switch (strtolower($DB->type)) {
            case 'mysql':
                return 'text';

            case 'oracle':
                return 'varchar2(2000 char)';

            case 'mssql':
                return 'varchar(2000)';
        }

        return 'text';
    }

    public static function GetEditFormHTML(
            $arUserField,
            $arHtmlControl
    )
    {
        $value = $arHtmlControl['VALUE'] ?? [];

        if (!is_array($value)) {
            $value = [];
        }

        $title = htmlspecialcharsbx($value['Title'] ?? '');
        $author = htmlspecialcharsbx($value['Author'] ?? '');

        $content = $value['ContentHtml']['TEXT'] ?? '';
        $contentType = $value['ContentHtml']['TYPE'] ?? 'HTML';

        ob_start();
        ?>
        <div class="review-uf">

            <div>
                <label>Заголовок</label><br>
                <input
                        type="text"
                        name="<?= htmlspecialcharsbx($arHtmlControl['NAME']) ?>[Title]"
                        value="<?= $title ?>"
                >
            </div>

            <div>
                <label>Автор</label><br>
                <input
                        type="text"
                        name="<?= htmlspecialcharsbx($arHtmlControl['NAME']) ?>[Author]"
                        value="<?= $author ?>"
                >
            </div>

            <div>
                <div>
                    <label>Содержание</label><br>
                    <?php
                    $textName = preg_replace(
                            '/([^a-z0-9])/i',
                            '_',
                            $arHtmlControl['NAME'] . '[ContentHtml][TEXT]'
                    );

                    $typeName = preg_replace(
                            '/([^a-z0-9])/i',
                            '_',
                            $arHtmlControl['NAME'] . '[ContentHtml][TYPE]'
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

                <input
                        type="hidden"
                        name="<?= htmlspecialcharsbx($arHtmlControl['NAME']) ?>[ContentHtml][TYPE]"
                        value="<?= htmlspecialcharsbx($contentType) ?>"
                >
            </div>

        </div>
        <?php

        return ob_get_clean();
    }

    public static function OnBeforeSave($arUserField, $value)
    {
        if (!is_array($value)) {
            $value = [];
        }

        $fieldName = $arUserField['FIELD_NAME'];

        $textKey = preg_replace(
                '/([^a-z0-9])/i',
                '_',
                $fieldName . '[ContentHtml][TEXT]'
        );

        $typeKey = preg_replace(
                '/([^a-z0-9])/i',
                '_',
                $fieldName . '[ContentHtml][TYPE]'
        );

        $value['ContentHtml'] = [
                'TEXT' => $_POST[$textKey] ?? '',
                'TYPE' => strtoupper($_POST[$typeKey] ?? 'HTML'),
        ];

        return json_encode(
                $value,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    public static function OnAfterFetch($arUserField, $value)
    {
        $json = $value['VALUE'] ?? '';

        if (!is_string($json) || $json === '') {
            return [];
        }

        $data = json_decode($json, true);

        if (!is_array($data)) {
            return [];
        }

        return $data;
    }
}

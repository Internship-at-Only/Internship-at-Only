<?php

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Text\HtmlFilter;
use YA\Disk\Tools;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

Loc::loadMessages(__FILE__);

/**
 * @var array $arParams
 * @var array $arResult
 */
?>

    <!-- BreadCrumbs -->
<?php $breadCrumbs = Tools::getBreadCrumbs($arParams['path']); ?>
<?php if (!empty($breadCrumbs)): ?>
    <a href="<?= Tools::buildUrlForResource($breadCrumbs[0]->getPath()) ?>"><?= $breadCrumbs[0]->getTitle() ?></a>
    <?php for ($i = 1; $i < count($breadCrumbs); $i++): ?>
        <?= ' > ' ?>
        <a href="<?= Tools::buildUrlForResource($breadCrumbs[$i]->getPath()) ?>"><?= $breadCrumbs[$i]->getTitle() ?></a>
    <?php endfor; ?>
<?php endif; ?>
<?php if ($arResult['ROOT']->isDir): ?>
    <!-- ---------- Таблица файлов ---------- -->
    <div>
        <form method="post" action="" enctype="multipart/form-data"> <?= bitrix_sessid_post() ?>
            <button type="button"
                    name="addSubmit"
                    class="events-button"
                    onclick="document.getElementById('fileInput').click()"> <?= Loc::getMessage('YA_DISK_LIST_ADD') ?> </button>
            <input type="file" id="fileInput" name="file" style="display:none" onchange="this.form.submit()">
            <input type="hidden" value="<?= htmlspecialcharsbx($arResult['ROOT']->path); ?>">
        </form>
    </div>
    <table class="files-table">
        <thead>
        <tr>
            <th>Имя</th>
            <th>Размер</th>
            <th>Изменён</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($arResult['ITEMS'] as $item): ?>
            <?php $icon = $item->isDir ? '📁' : '📄' ?>
            <tr>
                <td>
                    <div class="file-name">
                        <span class="file-name__icon"><?= $icon ?></span>
                        <?php if ($item->isDir || $item->hasView()): ?>
                            <a href="<?= Tools::buildUrlForResource($item->path) ?>"><?= $item->name ?></a>
                        <?php else: ?>
                            <?= $item->name ?>
                        <?php endif; ?>
                    </div>
                </td>
                <td><?= $item->isDir ? '-' : htmlspecialchars(Tools::formatBytes($item->size)) ?></td>
                <td><?= Tools::toDate($item->modified) ?></td>
                <td class="file-actions">
                    <?php if (!$item->isDir): ?>
                        <form method="post" action="" style="display:inline"
                              onsubmit="return confirm('<?= Loc::getMessage('YA_DISK_LIST_DELETE_CONFIRM') ?>');">
                            <?= bitrix_sessid_post() ?>
                            <input type="hidden" name="deletePath" value="<?= htmlspecialcharsbx($item->path); ?>">
                            <button type="submit"
                                    name="deleteSubmit"><?= Loc::getMessage('YA_DISK_LIST_DELETE') ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php elseif ($arResult['ROOT']->isImage()): ?>
    <div>
        <img src="<?= htmlspecialcharsex($arResult['ROOT']->content) ?>" alt="<?= $arResult['ROOT']->name ?>"/>
    </div>
<?php elseif ($arResult['ROOT']->isText()): ?>
    <form method="post" action="" enctype="multipart/form-data"> <?= bitrix_sessid_post() ?>
        <textarea name="file_content" cols="100" rows="24"><?= htmlspecialcharsex($arResult['ROOT']->content) ?></textarea>
        <button type="submit"
                name="saveSubmit"><?= Loc::getMessage('YA_DISK_LIST_SAVE') ?></button>
    </form>
<?php endif; ?>
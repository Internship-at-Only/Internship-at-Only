<?php

use Bitrix\Main\Config\Option;
use Bitrix\Main\Context;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Text\HtmlFilter;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

Loc::loadMessages(__FILE__);

$moduleId = 'only.garage';
$request = Context::getCurrent()->getRequest();
$error = '';

// Список групп пользователей для выпадающего списка
$groups = [0 => Loc::getMessage('ONLY_GARAGE_OPTIONS_GROUP_NOT_SELECTED')];

$rsGroups = CGroup::GetList(($by = 'SORT'), ($order = 'ASC'));
while ($group = $rsGroups->Fetch())
{
    $groups[(int)$group['ID']] = trim($group['NAME']) . ' [' . $group['ID'] . ']';
}

if ($request->isPost() && check_bitrix_sessid())
{
    $groupId = (int)$request->getPost('group_driver_id');

    if (!isset($groups[$groupId]) || $groupId === 0)
    {
        $error = Loc::getMessage('ONLY_GARAGE_OPTIONS_GROUP_ERROR');
    }
    else
    {
        Option::set($moduleId, 'GROUP_DRIVER_ID', $groupId);
    }
}

$groupDriverId = (int)Option::get($moduleId, 'GROUP_DRIVER_ID', 0);

$formAction = $request->getRequestedPage() . '?mid=' . urlencode($moduleId) . '&lang=' . LANGUAGE_ID;
?>
<?php if ($error !== ''): ?>
    <p class="only-garage-options__error"><?= HtmlFilter::encode($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= HtmlFilter::encode($formAction) ?>">
    <?= bitrix_sessid_post() ?>
    <p>
        <label for="group_driver_id"><?= Loc::getMessage('ONLY_GARAGE_OPTIONS_DRIVER_GROUP') ?></label>
        <select
            id="group_driver_id"
            name="group_driver_id"
        >
            <?php foreach ($groups as $id => $name): ?>
                <option
                    value="<?= $id ?>"
                    <?php if ($id === $groupDriverId): ?>selected<?php endif; ?>
                ><?= HtmlFilter::encode($name) ?></option>
            <?php endforeach; ?>
        </select>
    </p>
    <input type="submit" value="<?= Loc::getMessage('ONLY_GARAGE_OPTIONS_SAVE') ?>">
</form>
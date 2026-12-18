<?php

use Bitrix\Main\Config\Option;
use Bitrix\Main\Context;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Text\HtmlFilter;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

if (!CurrentUser::get()->isAdmin())
{
    return;
}

Loc::loadMessages(__FILE__);

$moduleId = 'ya.disk';
$request = Context::getCurrent()->getRequest();
$error = '';

if ($request->isPost() && check_bitrix_sessid())
{
    $token = trim((string)$request->getPost('ya_token'));

    if (!$token)
    {
        $error = Loc::getMessage('YA_DISK_OPTIONS_TOKEN_ERROR');
    }
    else
    {
        Option::set($moduleId, 'ya_token', $token);
    }
}

$formAction = $request->getRequestedPage() . '?mid=' . urlencode($moduleId) . '&lang=' . LANGUAGE_ID;
?>
<?php if ($error !== ''): ?>
    <p class="ya-disk-options__error"><?= HtmlFilter::encode($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= HtmlFilter::encode($formAction) ?>">
    <?= bitrix_sessid_post() ?>
    <p>
        <label for="ya_token"><?= Loc::getMessage('YA_DISK_OPTIONS_TOKEN') ?></label>
        <input
            type="text"
            id="ya_token"
            name="ya_token"
            value="<?= HtmlFilter::encode(Option::get($moduleId, 'ya_token')) ?>"
        >
    </p>
    <input type="submit" value="<?= Loc::getMessage('YA_DISK_OPTIONS_SAVE') ?>">
</form>
<?php

use Arhitector\Yandex\Disk\Resource\Closed;
use Bitrix\Main\Loader;
use YA\Disk\DiskDirectory;
use YA\Disk\DiskFile;
use YA\Disk\YaDiskManager;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

Loader::includeModule('ya.disk');

class YaDiskList extends CBitrixComponent
{
    public function onPrepareComponentParams($arParams)
    {
        $arParams['path'] = $arParams['path'] ?? '/';
        return $arParams;
    }

    public function executeComponent()
    {
        try
        {
            $diskManager = new YaDiskManager();

            // set ROOT
            $rootResource = $diskManager->getResource($this->arParams['path']);
            if ($rootResource->isDir())
            {
                $this->arResult['ROOT'] = new DiskDirectory($rootResource);
            } else {
                $file = new DiskFile($rootResource);

                if (isset($_POST['saveSubmit']))
                {
                    $file->updateContent($_POST['file_content'] ?? '');
                }

                $file->loadContent();
                $this->arResult['ROOT'] = $file;
            }

            // upload file
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES["file"]))
            {
                $this->uploadFile($diskManager);
            }

            // delete file
            if (isset($_POST['deleteSubmit']))
            {
                $this->deleteFile($diskManager);
            }

            // fill directories and files table
            $this->arResult['ITEMS'] = [];
            foreach ($rootResource->items as $item)
            {
                if ($item->isDir())
                {
                    $directory = new DiskDirectory($item);
                    $this->arResult['ITEMS'][] = $directory;
                } else {
                    $file = new DiskFile($item);
                    $this->arResult['ITEMS'][] = $file;
                }
            }
        }
        catch (\Exception $e)
        {
            ShowError($e->getMessage());
        }

        $this->includeComponentTemplate();
    }

    private function uploadFile(YaDiskManager $diskManager)
    {
        $file = $_FILES["file"];
        $errors = $file["error"];

        if ($errors !== UPLOAD_ERR_OK) {
            ShowError('Ошибка загрузки: код ' . $errors);
            return;
        }

        try
        {
            $path = $_GET["path"];
            if (!str_ends_with($path, "/"))
            {
                $path .= '/';
            }
            $filePath = $path . $file["name"];
            $addResult = $diskManager->upload($filePath, $file);
            if ($addResult === false)
            {
                ShowError('Элемент не добавлен');
            } else {
                ShowMessage('Элемент добавлен');
            }
        }
        catch (Exception $e) {
            ShowError($e->getMessage());
        }
    }

    private function deleteFile(YaDiskManager $diskManager)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST')
        {
            return;
        }

        if (empty($_POST["deletePath"]))
        {
            return;
        }

        try
        {
            $deletePath = $_POST["deletePath"];
            $deleteResult = $diskManager->deleteResource($deletePath);
            if ($deleteResult === false)
            {
                ShowError('Элемент не удален');
            } else {
                ShowMessage('Элемент удален');
            }
        }
        catch (Exception $e)
        {
            ShowError($e->getMessage());
        }
    }
}
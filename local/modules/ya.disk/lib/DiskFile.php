<?php

namespace YA\Disk;

use Arhitector\Yandex\Disk\Resource\Closed;
use Bitrix\Main\Localization\Loc;
use YA\Disk\Tools;

class DiskFile extends DiskItem
{
    public readonly int $size;
    public ?string $content;

    public function __construct(Closed $source)
    {
        parent::__construct($source, false);

        $info = $this->model->toObject(['size', 'file']);
        $this->size = $info->size;
        $this->content = '';
    }

    public function loadContent()
    {
        $fp = fopen('php://memory', 'r+b');
        try
        {
            $this->model->download($fp);
            fseek($fp, 0);
            $content = stream_get_contents($fp);
        }
        catch (\Exception $e)
        {
            ShowError($e->getMessage());
        }
        finally
        {
            fclose($fp);
        }

        $content = $content ?? '';

        if ($this->isImage())
        {
            $this->content = 'data:' . ($this->model->mime_type ?? 'image/jpeg') . ';base64,' . base64_encode($content);
        } elseif ($this->isText())
        {
            $this->content = $content;
        }
    }

    public function updateContent(string $content)
    {
        $fp = fopen('php://memory', 'r+b');
        try
        {
            fwrite($fp, $content);
            fseek($fp, 0);

            $this->model->upload($fp, true);
            ShowMessage(Loc::getMessage('YA_DISK_FILE_UPDATED'));
        }
        catch (\Exception $e)
        {
            ShowError($e->getMessage());
        }
        finally
        {
            fclose($fp);
        }
    }

    public function hasView() : bool
    {
        return ($this->isImage() || $this->isText());
    }

    public function isImage() : bool
    {
        return str_starts_with($this->model->mime_type, 'image/');
    }

    public function isText() : bool
    {
        return str_starts_with($this->model->mime_type, 'text/');
    }
}
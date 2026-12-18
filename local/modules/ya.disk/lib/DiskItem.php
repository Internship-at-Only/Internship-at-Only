<?php

namespace YA\Disk;

use Arhitector\Yandex\Disk\Resource\Closed;
use Bitrix\Main\Type\Date;

abstract class DiskItem
{
    public readonly Closed $model;

    public readonly bool $isDir;
    public readonly string $name;
    public readonly string $modified;
    public readonly string $path;
    public readonly string $mime_type;

    public function __construct(Closed $source, bool $isDir)
    {
        $this->model = $source;
        $info = $this->model->toObject(['name', 'modified', 'path', 'mime_type']);

        $this->isDir = $isDir;
        $this->name = $info->name;
        $this->modified = $info->modified;
        $this->path = $info->path;
        $this->mime_type = $info->mime_type ?? 'unknoun';
    }

    public abstract function hasView() : bool;
}
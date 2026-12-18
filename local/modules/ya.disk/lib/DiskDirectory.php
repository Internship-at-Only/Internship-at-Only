<?php

namespace YA\Disk;

use Arhitector\Yandex\Disk\Resource\Closed;

class DiskDirectory extends DiskItem
{
    public function __construct(Closed $source)
    {
        parent::__construct($source, true);
    }

    public function hasView(): bool
    {
        return false;
    }
}
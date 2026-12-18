<?php

namespace YA\Disk;

class BreadCrumb
{
    private string $path;
    private string $title;

    public function __construct(string $path, string $title)
    {
        $this->path = $path;
        $this->title = $title;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getTitle(): string
    {
        return $this->title;
    }
}

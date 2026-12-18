<?php

namespace YA\Disk;

use Arhitector\Yandex\Disk;
use Arhitector\Yandex\Disk\Operation;
use Arhitector\Yandex\Disk\Resource\Closed;
use Arhitector\Yandex\Disk\Resource\Removed;
use Recurr\Exception;

class YaDiskManager
{
    private Disk $disk;

    public function __construct()
    {
        $token = Settings::getToken();
        $this->disk = new Disk($token);
    }

    public function getResource(string $path) : Closed
    {
        return $this->disk->getResource($path);
    }

    public function upload(string $filePath, $file) : Operation|bool
    {
        $resource = $this->disk->getResource($filePath);
        if ($resource->has()) {
            throw new Exception('Файл уже существует');
        } else {
            try
            {
                $stream = fopen($file['tmp_name'], 'rb');
                return $resource->upload($stream);
            } finally
            {
                if ($stream)
                {
                    fclose($stream);
                }
            }
        }
    }

    public function deleteResource(string $path): Operation|Removed|bool
    {
        $resource = $this->disk->getResource($path);
        if (!$resource)
        {
            return false;
        }

        return $resource->delete();
    }
}
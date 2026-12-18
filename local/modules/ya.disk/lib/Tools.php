<?php

namespace YA\Disk;

use Arhitector\Yandex\Disk\Resource\Closed;
use DateTime;

class Tools
{
    static function formatBytes($bytes, $precision = 2) : string
    {
        $units = ['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'];
        $step = 1024;
        $i = 0;

        while ($bytes >= $step && $i < count($units) - 1) {
            $bytes /= $step;
            $i++;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }

    static function toDate($dateTime) : string
    {
        $date = new DateTime($dateTime);
        return $date->format('d M Y');
    }

    static function buildUrlForResource(string $path): string
    {
        $query = $_SERVER['QUERY_STRING'] ?? '';
        parse_str($query, $params);
        $params['path'] = $path;
        $uri = strtok($_SERVER['REQUEST_URI'], '?') ?: '/'; // адрес без query-строки
        return $uri . '?' . http_build_query($params);
    }

    static function getBreadCrumbs(string $path) : array
    {
        $result = [];

        $parts = Tools::splitPath($path);
        if (count($parts) <= 1) return $result;

        $basePath = $parts[0] . '/';
        $result[] = new BreadCrumb($basePath, 'Файлы');
        for ($i = 1; $i < count($parts); $i++)
        {
            $basePath .= $parts[$i] . '/';
            $result[] = new BreadCrumb($basePath, $parts[$i]);
        }
        return $result;
    }

    private static function splitPath(string $path): array
    {
        $parts = explode('/', $path);
        $parts = array_filter($parts, static fn($v) => $v !== '');
        return array_values(array_map('trim', $parts));
    }
}
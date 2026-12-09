<?php declare(strict_types = 1);

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Uid\UuidV7;

$includes = [];

$includes[] = __DIR__ . '/doctrine31.neon';
$includes[] = __DIR__ . '/ignore-missing-attribute.neon';

$config = [];
$config['includes'] = $includes;
$config['parameters']['phpVersion'] = PHP_VERSION_ID;

return $config;

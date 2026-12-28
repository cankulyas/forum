<?php
declare(strict_types=1);

require __DIR__ . '/i18n.php';
require __DIR__ . '/Forum.php';

function database(string $path): PDO
{
    if ($path !== ':memory:' && !is_dir(dirname($path))) {
        mkdir(dirname($path), 0700, true);
    }
    $db = new PDO("sqlite:$path", null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000');
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    return $db;
}

function data_file(): string
{
    return getenv('FORUM_DB') ?: __DIR__ . '/../data/forum.sqlite';
}

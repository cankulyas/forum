<?php
declare(strict_types=1);

// Usage: php bin/make-admin.php USERNAME   (sign up on the site first)
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../src/bootstrap.php';

$db = database(data_file());
$statement = $db->prepare('UPDATE users SET is_admin = 1 WHERE name = ?');
$statement->execute([$argv[1] ?? '']);
echo $statement->rowCount() ? "Admin yapildi / Now an admin.\n" : "Kullanici yok / No such user.\n";

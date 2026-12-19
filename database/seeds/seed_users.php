<?php

declare(strict_types=1);

/**
 * CLI script to generate real bcrypt password hashes for the demo accounts.
 * Usage: php database/seeds/seed_users.php
 */

require_once __DIR__ . '/../../src/Core/Env.php';
require_once __DIR__ . '/../../config/database.php';

use App\Core\Env;
use Config\Database;

Env::load(__DIR__ . '/../../.env');

$pdo = Database::getConnection();

$users = [
    [
        'full_name' => 'Quản trị viên Aura',
        'email' => 'admin@aurastore.vn',
        'password' => 'Admin@123',
        'phone' => '0901234567',
        'address' => '123 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh',
        'role' => 'admin',
    ],
    [
        'full_name' => 'Nguyễn Minh Anh',
        'email' => 'customer@aurastore.vn',
        'password' => 'Customer@123',
        'phone' => '0912345678',
        'address' => '45 Lê Lợi, Quận 1, TP. Hồ Chí Minh',
        'role' => 'customer',
    ],
];

$sql = <<<'SQL'
INSERT INTO users (full_name, email, password_hash, phone, address, role)
VALUES (:full_name, :email, :password_hash, :phone, :address, :role)
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    password_hash = VALUES(password_hash),
    phone = VALUES(phone),
    address = VALUES(address),
    role = VALUES(role)
SQL;

$stmt = $pdo->prepare($sql);

foreach ($users as $user) {
    $stmt->execute([
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'password_hash' => password_hash($user['password'], PASSWORD_BCRYPT, ['cost' => 10]),
        'phone' => $user['phone'],
        'address' => $user['address'],
        'role' => $user['role'],
    ]);
    echo "Seeded user: {$user['email']} ({$user['role']})\n";
}

echo "Done.\n";

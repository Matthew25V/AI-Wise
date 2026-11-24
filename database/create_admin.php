<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/app/bootstrap.php';

$options = getopt('', ['username:', 'name:', 'password::', 'email::']);
$username = trim((string) ($options['username'] ?? ''));
$fullName = trim((string) ($options['name'] ?? ''));
$password = (string) ($options['password'] ?? '');
$email = trim((string) ($options['email'] ?? ''));

if ($username === '') {
    fwrite(STDOUT, "Enter administrator username: ");
    $username = trim((string) fgets(STDIN));
}
if ($fullName === '') {
    fwrite(STDOUT, "Enter administrator full name: ");
    $fullName = trim((string) fgets(STDIN));
}
if ($password === '') {
    fwrite(STDOUT, "Enter administrator password (min 8 chars, letters + numbers): ");
    $password = trim((string) fgets(STDIN));
}

if (!preg_match('/^[a-zA-Z0-9._-]{4,50}$/', $username)) {
    fwrite(STDERR, "Error: Username must be 4-50 characters (letters, numbers, ., _, -).\n");
    exit(1);
}
if ($fullName === '') {
    fwrite(STDERR, "Error: Full name is required.\n");
    exit(1);
}
$pwErr = validate_password_strength($password);
if ($pwErr !== null) {
    fwrite(STDERR, "Error: $pwErr\n");
    exit(1);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
if ($stmt->fetch()) {
    fwrite(STDERR, "Error: Username '$username' already exists.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$ins = $pdo->prepare(
    "INSERT INTO users (username, password_hash, role, full_name, email, status, must_change_password)
     VALUES (?, ?, 'admin', ?, ?, 'active', 0)"
);
$ins->execute([$username, $hash, $fullName, $email !== '' ? $email : null]);

fwrite(STDOUT, "Administrator account '$username' created successfully (ID: " . $pdo->lastInsertId() . ").\n");

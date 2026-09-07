<?php
declare(strict_types=1);

// CLI script to create or update an admin user.
// Usage: php create_admin.php <email> <password> [name]

require_once __DIR__ . '/../config.php';

$argvEmail = $argv[1] ?? '';
$argvPass = $argv[2] ?? '';
$argvName = $argv[3] ?? '';

if (php_sapi_name() !== 'cli') {
    echo "This script must be run from the command line.\n";
    exit(1);
}

if ($argvEmail === '' || $argvPass === '') {
    echo "Usage: php create_admin.php <email> <password> [name]\n";
    exit(1);
}

$email = filter_var($argvEmail, FILTER_VALIDATE_EMAIL);
if ($email === false) {
    echo "Invalid email provided.\n";
    exit(1);
}

$name = trim($argvName) !== '' ? $argvName : preg_replace('/@.*$/', '', $email);
$password = $argvPass;

try {
    $db = getDBConnection();

    // Check if admin exists
    $stmt = $db->prepare('SELECT id FROM admins WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $row = $stmt->fetch();

    $hash = password_hash($password, PASSWORD_DEFAULT);

    if ($row) {
        $id = (int)$row['id'];
        $up = $db->prepare('UPDATE admins SET name = :name, password_hash = :hash WHERE id = :id');
        $up->execute(['name' => $name, 'hash' => $hash, 'id' => $id]);
        echo "Updated existing admin (ID: {$id}) with email {$email}\n";
    } else {
        $ins = $db->prepare('INSERT INTO admins (name,email,password_hash) VALUES (:name,:email,:hash)');
        $ins->execute(['name' => $name, 'email' => $email, 'hash' => $hash]);
        $newId = (int)$db->lastInsertId();
        echo "Created admin (ID: {$newId}) with email {$email}\n";
    }
    echo "Done. You can now sign in via: " . BASE_PATH . "admin/login.php\n";
    exit(0);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

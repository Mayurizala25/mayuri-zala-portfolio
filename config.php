<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'mywebsite');
define('DB_USER', 'root');
define('DB_PASS', '');

// Dynamically determine project base path for XAMPP subdirectory compatibility
$docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
$currentDir = str_replace('\\', '/', __DIR__);
$basePath = str_replace($docRoot, '', $currentDir);
$basePath = '/' . ltrim($basePath, '/');
if (substr($basePath, -1) !== '/') {
    $basePath .= '/';
}
define('BASE_PATH', $basePath);

/**
 * Get DB Connection PDO Instance
 */
function getDBConnection(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Database Connection Failed: ' . $e->getMessage());
        }
    }
    return $pdo;
}

/**
 * Clean & sanitize user input
 */
function sanitize(string $input): string
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF token for forms
 */
function generateCSRFToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token from forms
 */
function verifyCSRFToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if admin is authenticated
 */
function isAdminLoggedIn(): bool
{
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Require login to access page
 */
function requireAdminLogin(): void
{
    if (!isAdminLoggedIn()) {
        header('Location: ' . BASE_PATH . 'admin/login.php');
        exit;
    }
}

/**
 * Helper to upload files securely into specific subdirectories
 */
function uploadFile(array $file, string $allowedExtensions = 'jpg,jpeg,png,gif,pdf', string $subDir = ''): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $cleanSubDir = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir);
    $uploadDir = __DIR__ . '/uploads/';
    if ($cleanSubDir !== '') {
        $uploadDir .= $cleanSubDir . '/';
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fileName = basename($file['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowed = explode(',', $allowedExtensions);

    if (!in_array($fileExt, $allowed, true)) {
        return null;
    }

    // Sanitize filename and make it unique
    $safeName = preg_replace('/[^a-zA-Z0-9_\.-]/', '', pathinfo($fileName, PATHINFO_FILENAME));
    $uniqueName = $safeName . '_' . time() . '.' . $fileExt;
    $targetPath = $uploadDir . $uniqueName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $dbPath = '/uploads/';
        if ($cleanSubDir !== '') {
            $dbPath .= $cleanSubDir . '/';
        }
        return $dbPath . $uniqueName;
    }

    return null;
}

/**
 * Ensure the project_images table exists for multi-image support.
 */
function ensureProjectImagesTable(PDO $db): void
{
    $db->exec(
        "CREATE TABLE IF NOT EXISTS project_images (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            project_id INT UNSIGNED NOT NULL,
            image_path VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (project_id),
            CONSTRAINT fk_project_images_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

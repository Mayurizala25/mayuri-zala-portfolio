<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$currentDir = rtrim(str_replace('\\', '/', __DIR__), '/');

$basePath = '/';
if ($docRoot !== '' && strpos($currentDir, $docRoot) === 0) {
    $relativeDir = trim(substr($currentDir, strlen($docRoot)), '/');
    if ($relativeDir !== '') {
        $basePath = '/' . $relativeDir . '/';
    }
} elseif (!empty($_SERVER['SCRIPT_NAME'] ?? '')) {
    $scriptBase = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    if ($scriptBase !== '' && $scriptBase !== '.' && $scriptBase !== '/') {
        $basePath = $scriptBase . '/';
    }
}

if (substr($basePath, -1) !== '/') {
    $basePath .= '/';
}
define('BASE_PATH', $basePath);

$sessionDir = isLocalEnvironment() ? __DIR__ . '/tmp' : sys_get_temp_dir();
if (!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0755, true);
}

if (session_status() === PHP_SESSION_NONE) {
    @session_save_path($sessionDir);
    session_name('mywebsite_sid');

    // Harden session cookie for production when HTTPS is used
    $isLocal = function_exists('isLocalEnvironment') ? isLocalEnvironment() : false;
    $isSecure = !$isLocal && (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_PATH,
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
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

    if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        error_log('Upload directory could not be created: ' . $uploadDir);
        return null;
    }

    $fileName = basename($file['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowed = array_map('trim', explode(',', $allowedExtensions));

    // Basic extension whitelist
    if (!in_array($fileExt, $allowed, true)) {
        return null;
    }

    // Max size from env or default 5MB
    $maxSize = (int) (env('MAX_UPLOAD_SIZE', 5242880));
    if (isset($file['size']) && $file['size'] > 0 && $file['size'] > $maxSize) {
        return null;
    }

    // MIME type validation
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $validMime = false;
    $allowedMimePatterns = [
        'image/' => ['jpg','jpeg','png','gif','webp'],
        'application/pdf' => ['pdf'],
    ];
    foreach ($allowedMimePatterns as $pattern => $exts) {
        if ($pattern === 'application/pdf' && $mime === 'application/pdf' && in_array($fileExt, $exts, true)) {
            $validMime = true;
            break;
        }
        if (str_starts_with($mime, 'image/') && in_array($fileExt, $exts, true)) {
            $validMime = true;
            break;
        }
    }
    if (!$validMime) {
        return null;
    }

    // Prevent uploading PHP or similar scripts
    if (in_array($fileExt, ['php','php5','phtml','phar'], true)) {
        return null;
    }

    $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '', pathinfo($fileName, PATHINFO_FILENAME));
    if ($safeName === '') {
        $safeName = 'file';
    }

    $uniqueName = $safeName . '_' . time() . '.' . $fileExt;
    $targetPath = $uploadDir . $uniqueName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Ensure uploads directory is protected
        $htaccess = dirname($targetPath) . '/.htaccess';
        if (!file_exists($htaccess)) {
            @file_put_contents($htaccess, "Options -Indexes\n<FilesMatch \"\\.(php|php5|phtml|phar)\$\">\n    Deny from all\n</FilesMatch>\n");
        }

        $dbPath = '/uploads/';
        if ($cleanSubDir !== '') {
            $dbPath .= $cleanSubDir . '/';
        }
        return $dbPath . $uniqueName;
    }

    error_log('Upload move failed for: ' . $fileName);
    return null;
}

/**
 * Resolve a stored asset path into a public URL that works in root and subfolder deployments.
 */
function resolvePublicAssetPath(?string $path): string
{
    if (empty($path)) {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    $basePath = rtrim(BASE_PATH, '/');
    if ($basePath !== '' && $basePath !== '/' && strpos($path, $basePath . '/') === 0) {
        return $path;
    }

    if ($basePath === '') {
        return $path;
    }

    if (strpos($path, '/uploads/') === 0 || strpos($path, '/') === 0) {
        return $basePath . $path;
    }

    if (strpos($path, 'uploads/') === 0) {
        return $basePath . '/' . $path;
    }

    return $basePath . '/' . ltrim($path, '/');
}

/**
 * Resolve a stored asset path into an on-disk filesystem path.
 */
function resolveFilesystemPath(?string $path): ?string
{
    if (empty($path)) {
        return null;
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return null;
    }

    $cleanPath = ltrim($path, '/');
    $basePath = trim(BASE_PATH, '/');
    if ($basePath !== '' && strpos($cleanPath, $basePath . '/') === 0) {
        $cleanPath = substr($cleanPath, strlen($basePath) + 1);
    }

    $parsedPath = parse_url($cleanPath, PHP_URL_PATH);
    if ($parsedPath === false || $parsedPath === null) {
        return null;
    }

    return __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $parsedPath);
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

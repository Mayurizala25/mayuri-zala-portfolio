<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
requireAdminLogin();

$db = getDBConnection();
$success = null;
$error = null;

// Handle settings update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrfToken)) {
        $error = 'Security check failed. Please try again.';
    } else {
        $keys = [
            'admin_email',
            'github_url',
            'linkedin_url',
            'instagram_url',
            'google_form_url',
            'seo_title',
            'seo_description',
            'seo_keywords'
        ];

        try {
            $db->beginTransaction();
            
            foreach ($keys as $key) {
                $value = trim((string)($_POST[$key] ?? ''));
                
                // Specific validation for email and URLs
                if ($key === 'admin_email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Please enter a valid administrative email.');
                }
                if (in_array($key, ['github_url', 'linkedin_url', 'instagram_url', 'google_form_url'], true) && $value !== '' && !filter_var($value, FILTER_VALIDATE_URL)) {
                    throw new Exception('Please enter a valid URL for ' . str_replace('_', ' ', $key) . '.');
                }
                
                // Check if setting exists
                $checkStmt = $db->prepare('SELECT COUNT(*) FROM settings WHERE setting_key = :key');
                $checkStmt->execute(['key' => $key]);
                $exists = $checkStmt->fetchColumn() > 0;
                
                if ($exists) {
                    $updateStmt = $db->prepare('UPDATE settings SET setting_value = :value WHERE setting_key = :key');
                    $updateStmt->execute(['value' => $value, 'key' => $key]);
                } else {
                    $insertStmt = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (:key, :value)');
                    $insertStmt->execute(['key' => $key, 'value' => $value]);
                }
            }
            
            $db->commit();
            $success = 'Settings updated successfully!';
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Failed to save settings: ' . $e->getMessage();
        }
    }
}

// Fetch all settings
$settingsStmt = $db->query('SELECT setting_key, setting_value FROM settings');
$settings = [];
while ($row = $settingsStmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Settings - Portfolio CMS</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <nav class="sidebar">
        <div class="sidebar-title"><i class="fa-solid fa-code"></i> Portfolio CMS</div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link"><i class="fa-solid fa-gauge"></i> Dashboard</a></li>
            <li><a href="projects.php" class="sidebar-link"><i class="fa-solid fa-briefcase"></i> Projects</a></li>
            <li><a href="skills.php" class="sidebar-link"><i class="fa-solid fa-screwdriver-wrench"></i> Skills</a></li>
            <li><a href="certificates.php" class="sidebar-link"><i class="fa-solid fa-award"></i> Certificates</a></li>
            <li><a href="settings.php" class="sidebar-link active"><i class="fa-solid fa-gears"></i> Settings</a></li>
            <li><a href="messages.php" class="sidebar-link"><i class="fa-solid fa-envelope"></i> Messages</a></li>
            <li><a href="<?= BASE_PATH ?>" target="_blank" class="sidebar-link"><i class="fa-solid fa-globe"></i> View Site</a></li>
            <li><a href="logout.php" class="sidebar-link sidebar-logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <header class="admin-header">
            <div>
                <h1 class="admin-title">Global Settings</h1>
                <p class="admin-subtitle">Manage site configurations, social linkages, and SEO tags.</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form action="settings.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; align-items: start;">
                
                <!-- General & Social Settings -->
                <div class="admin-card">
                    <h2 class="card-title"><i class="fa-solid fa-circle-info"></i> Contact & Social Links</h2>
                    
                    <div class="form-group">
                        <label for="admin_email">Administrative Contact Email</label>
                        <input type="email" id="admin_email" name="admin_email" class="form-control" value="<?= htmlspecialchars($settings['admin_email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="mayuri@website.com">
                    </div>

                    <div class="form-group">
                        <label for="github_url">GitHub URL</label>
                        <input type="url" id="github_url" name="github_url" class="form-control" value="<?= htmlspecialchars($settings['github_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="https://github.com/...">
                    </div>

                    <div class="form-group">
                        <label for="linkedin_url">LinkedIn Profile URL</label>
                        <input type="url" id="linkedin_url" name="linkedin_url" class="form-control" value="<?= htmlspecialchars($settings['linkedin_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="https://linkedin.com/in/...">
                    </div>

                    <div class="form-group">
                        <label for="instagram_url">Instagram Profile URL</label>
                        <input type="url" id="instagram_url" name="instagram_url" class="form-control" value="<?= htmlspecialchars($settings['instagram_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="https://instagram.com/...">
                    </div>

                    <div class="form-group">
                        <label for="google_form_url">Google Contact Form URL</label>
                        <input type="url" id="google_form_url" name="google_form_url" class="form-control" value="<?= htmlspecialchars($settings['google_form_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="https://docs.google.com/forms/...">
                    </div>
                </div>

                <!-- SEO Settings -->
                <div class="admin-card">
                    <h2 class="card-title"><i class="fa-solid fa-magnifying-glass"></i> SEO & Metadata</h2>
                    
                    <div class="form-group">
                        <label for="seo_title">SEO Title Tag</label>
                        <input type="text" id="seo_title" name="seo_title" class="form-control" value="<?= htmlspecialchars($settings['seo_title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Mayuri Zala | Web Developer" required>
                    </div>

                    <div class="form-group">
                        <label for="seo_description">SEO Description Meta Tag</label>
                        <textarea id="seo_description" name="seo_description" rows="4" class="form-control" placeholder="A brief summary of your site..." required><?= htmlspecialchars($settings['seo_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="seo_keywords">SEO Keywords (Comma Separated)</label>
                        <textarea id="seo_keywords" name="seo_keywords" rows="3" class="form-control" placeholder="e.g. Mayuri Zala, Web Developer, Portfolio" required><?= htmlspecialchars($settings['seo_keywords'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 16px;">
                        <i class="fa-solid fa-floppy-disk"></i> Save Global Settings
                    </button>
                </div>

            </div>
        </form>
    </main>

</body>
</html>
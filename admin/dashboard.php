<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
requireAdminLogin();

$db = getDBConnection();

// Get counts for dashboard info
$projectCount = $db->query('SELECT COUNT(*) FROM projects')->fetchColumn();
$skillCount = $db->query('SELECT COUNT(*) FROM skills')->fetchColumn();
$certCount = $db->query('SELECT COUNT(*) FROM certificates')->fetchColumn();
$msgCount = $db->query('SELECT COUNT(*) FROM messages')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin Panel</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="no-sidebar">

    <div class="admin-container">
        
        <!-- Header Navbar -->
        <header class="admin-navbar">
            <div class="admin-logo">
                <i class="fa-solid fa-code"></i> Portfolio CMS
            </div>
            <div class="admin-nav-actions">
                <a href="<?= BASE_PATH ?>" target="_blank" class="btn btn-secondary"><i class="fa-solid fa-globe"></i> View Site</a>
                <a href="logout.php" class="btn btn-danger"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </div>
        </header>

        <!-- Welcome Card -->
        <div class="welcome-card">
            <h1 class="welcome-title">Welcome back, <?= htmlspecialchars($_SESSION['admin_name'], ENT_QUOTES, 'UTF-8') ?>!</h1>
            <p class="welcome-subtitle">Control and update your professional website instantly from this portal.</p>
        </div>

        <!-- Dashboard Cards Grid -->
        <div class="dashboard-grid">
            
            <!-- Projects Card -->
            <a href="projects.php" class="dashboard-card">
                <div class="card-icon"><i class="fa-solid fa-briefcase"></i></div>
                <div class="card-info">
                    <h3>Projects</h3>
                    <p>Manage your portfolio items. Currently showing <?= (int)$projectCount ?> projects on your site.</p>
                </div>
            </a>

            <!-- Skills Card -->
            <a href="skills.php" class="dashboard-card">
                <div class="card-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                <div class="card-info">
                    <h3>Skills</h3>
                    <p>Manage list of technical skills. Currently showcasing <?= (int)$skillCount ?> skills.</p>
                </div>
            </a>

            <!-- Certificates Card -->
            <a href="certificates.php" class="dashboard-card">
                <div class="card-icon"><i class="fa-solid fa-award"></i></div>
                <div class="card-info">
                    <h3>Certificates</h3>
                    <p>Manage training accomplishments. Currently showing <?= (int)$certCount ?> certificates.</p>
                </div>
            </a>

            <!-- Profile Card -->
            <a href="profile.php" class="dashboard-card">
                <div class="card-icon"><i class="fa-solid fa-user-gear"></i></div>
                <div class="card-info">
                    <h3>Profile</h3>
                    <p>Update biography statement, education, experience details, and download link for resume.</p>
                </div>
            </a>

            <!-- Settings Card -->
            <a href="settings.php" class="dashboard-card">
                <div class="card-icon"><i class="fa-solid fa-gears"></i></div>
                <div class="card-info">
                    <h3>Settings</h3>
                    <p>Update site configurations, social accounts, google form links, and SEO tags.</p>
                </div>
            </a>

            <!-- Messages Card -->
            <a href="messages.php" class="dashboard-card">
                <div class="card-icon"><i class="fa-solid fa-envelope"></i></div>
                <div class="card-info">
                    <h3>Messages</h3>
                    <p>Read client queries. Currently storing <?= (int)$msgCount ?> messages in the archive.</p>
                </div>
            </a>

            <!-- Logout Card -->
            <a href="logout.php" class="dashboard-card" style="border-color: rgba(220, 38, 38, 0.15);">
                <div class="card-icon" style="background: rgba(220, 38, 38, 0.05); color: #dc2626;"><i class="fa-solid fa-right-from-bracket"></i></div>
                <div class="card-info">
                    <h3 style="color: #dc2626;">Logout</h3>
                    <p>Safely terminate your session and return to the administrator login screen.</p>
                </div>
            </a>

        </div>

    </div>

</body>
</html>

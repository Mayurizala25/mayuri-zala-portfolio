<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
requireAdminLogin();

$db = getDBConnection();
$success = null;
$error = null;

$action = $_GET['action'] ?? 'list';

// Handle Delete Message
if ($action === 'delete') {
    $deleteId = (int)($_GET['id'] ?? 0);
    $token = $_GET['token'] ?? '';
    if (!verifyCSRFToken($token)) {
        $error = 'Security check failed. Please try again.';
    } else {
        try {
            $stmt = $db->prepare('DELETE FROM messages WHERE id = :id');
            $stmt->execute(['id' => $deleteId]);
            $success = 'Message deleted successfully!';
            header('Location: messages.php?success=' . urlencode($success));
            exit;
        } catch (Exception $e) {
            $error = 'Failed to delete message: ' . $e->getMessage();
        }
    }
}

// Retrieve messages from redirect queries
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

// Fetch all messages
$msgStmt = $db->query('SELECT * FROM messages ORDER BY created_at DESC');
$messages = $msgStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - Portfolio CMS</title>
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
            <li><a href="settings.php" class="sidebar-link"><i class="fa-solid fa-gears"></i> Settings</a></li>
            <li><a href="messages.php" class="sidebar-link active"><i class="fa-solid fa-envelope"></i> Messages</a></li>
            <li><a href="<?= BASE_PATH ?>" target="_blank" class="sidebar-link"><i class="fa-solid fa-globe"></i> View Site</a></li>
            <li><a href="logout.php" class="sidebar-link sidebar-logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <header class="admin-header">
            <div>
                <h1 class="admin-title">Contact Messages</h1>
                <p class="admin-subtitle">Read and manage queries sent by clients through the portfolio form.</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <!-- Messages Table Card -->
        <div class="admin-card">
            <h2 class="card-title"><i class="fa-solid fa-inbox"></i> Inbox Archives</h2>
            
            <div class="table-responsive">
                <?php if (empty($messages)): ?>
                    <p style="text-align: center; color: var(--text-muted); padding: 20px 0;">No messages received yet.</p>
                <?php else: ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Received</th>
                                <th>Sender Name</th>
                                <th>Email</th>
                                <th>Message</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $msg): ?>
                                <tr>
                                    <td style="white-space: nowrap; font-size: 0.85rem; color: var(--text-muted);">
                                        <?= htmlspecialchars(date('M d, Y H:i', strtotime($msg['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td style="font-weight: 600;"><?= htmlspecialchars($msg['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><a href="mailto:<?= htmlspecialchars($msg['email'], ENT_QUOTES, 'UTF-8') ?>" style="text-decoration: underline; color: var(--primary-light);"><?= htmlspecialchars($msg['email'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                    <td style="font-size: 0.95rem; white-space: pre-line; max-width: 400px;"><?= htmlspecialchars($msg['message'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <a href="messages.php?action=delete&id=<?= (int)$msg['id'] ?>&token=<?= generateCSRFToken() ?>" onclick="return confirm('Are you sure you want to delete this message?');" class="btn btn-danger btn-sm" style="padding: 6px 12px; font-size: 0.85rem;"><i class="fa-solid fa-trash"></i> Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </main>

</body>
</html>
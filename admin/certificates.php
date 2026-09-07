<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
requireAdminLogin();

$db = getDBConnection();
$success = null;
$error = null;

// Determine active action
$action = $_GET['action'] ?? 'list';
$editCert = null;

// If we are editing, fetch the specific certificate
if ($action === 'edit') {
    $editId = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare('SELECT * FROM certificates WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $editId]);
    $editCert = $stmt->fetch();
    if (!$editCert) {
        header('Location: certificates.php');
        exit;
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrfToken)) {
        $error = 'Security check failed. Please try again.';
    } else {
        $formAction = $_POST['form_action'] ?? '';
        $title = trim((string)($_POST['title'] ?? ''));
        $issuer = trim((string)($_POST['issuer'] ?? ''));
        $issueDate = trim((string)($_POST['issue_date'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));

        // Validation
        if ($title === '' || $issuer === '' || $issueDate === '') {
            $error = 'Title, Issuer, and Issue Date fields are required.';
        } else {
            // Process File Upload into certificates subdirectory
            $filePath = $_POST['current_file'] ?? null;
            if (isset($_FILES['cert_file']) && $_FILES['cert_file']['error'] === UPLOAD_ERR_OK) {
                $uploaded = uploadFile($_FILES['cert_file'], 'pdf,jpg,jpeg,png', 'certificates');
                if ($uploaded) {
                    $filePath = $uploaded;
                } else {
                    $error = 'Invalid certificate document. Only PDF, JPG, JPEG, and PNG files are allowed.';
                }
            }

            if (!$error) {
                try {
                    if ($formAction === 'add') {
                        $stmt = $db->prepare('INSERT INTO certificates (title, issuer, issue_date, file_path, description) VALUES (:title, :issuer, :date, :path, :description)');
                        $stmt->execute([
                            'title' => $title,
                            'issuer' => $issuer,
                            'date' => $issueDate,
                            'path' => $filePath,
                            'description' => $description,
                        ]);
                        $success = 'Certificate added successfully!';
                    } elseif ($formAction === 'edit') {
                        $certId = (int)($_POST['cert_id'] ?? 0);
                        $stmt = $db->prepare('UPDATE certificates SET title = :title, issuer = :issuer, issue_date = :date, file_path = :path, description = :description WHERE id = :id');
                        $stmt->execute([
                            'title' => $title,
                            'issuer' => $issuer,
                            'date' => $issueDate,
                            'path' => $filePath,
                            'description' => $description,
                            'id' => $certId,
                        ]);
                        $success = 'Certificate updated successfully!';
                        header('Location: certificates.php?success=' . urlencode($success));
                        exit;
                    }
                } catch (Exception $e) {
                    $error = 'Database operation failed: ' . $e->getMessage();
                }
            }
        }
    }
}

// Handle Delete Action
if ($action === 'delete') {
    $deleteId = (int)($_GET['id'] ?? 0);
    $token = $_GET['token'] ?? '';
    if (!verifyCSRFToken($token)) {
        $error = 'Security check failed. Please try again.';
    } else {
        try {
            // Get current cert file to delete from disk
            $stmt = $db->prepare('SELECT file_path FROM certificates WHERE id = :id');
            $stmt->execute(['id' => $deleteId]);
            $currentFile = $stmt->fetchColumn();

            $filePath = resolveFilesystemPath(is_string($currentFile) ? $currentFile : null);
            if ($filePath && file_exists($filePath)) {
                if (is_file($filePath)) {
                    unlink($filePath);
                }
            }

            $stmt = $db->prepare('DELETE FROM certificates WHERE id = :id');
            $stmt->execute(['id' => $deleteId]);
            $success = 'Certificate deleted successfully!';
            header('Location: certificates.php?success=' . urlencode($success));
            exit;
        } catch (Exception $e) {
            $error = 'Failed to delete certificate: ' . $e->getMessage();
        }
    }
}

// Retrieve messages from redirect queries
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

// Fetch all certificates for listing
$certificatesStmt = $db->query('SELECT * FROM certificates ORDER BY issue_date DESC');
$certificates = $certificatesStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Certificates - Portfolio CMS</title>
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
            <li><a href="certificates.php" class="sidebar-link active"><i class="fa-solid fa-award"></i> Certificates</a></li>
            <li><a href="settings.php" class="sidebar-link"><i class="fa-solid fa-gears"></i> Settings</a></li>
            <li><a href="messages.php" class="sidebar-link"><i class="fa-solid fa-envelope"></i> Messages</a></li>
            <li><a href="<?= BASE_PATH ?>" target="_blank" class="sidebar-link"><i class="fa-solid fa-globe"></i> View Site</a></li>
            <li><a href="logout.php" class="sidebar-link sidebar-logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <header class="admin-header">
            <div>
                <h1 class="admin-title">Manage Certificates</h1>
                <p class="admin-subtitle">Create, read, update, and delete certifications or marksheets.</p>
            </div>
            <div>
                <?php if ($action === 'edit'): ?>
                    <a href="certificates.php" class="btn btn-secondary"><i class="fa-solid fa-chevron-left"></i> Back to List</a>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: <?= $action === 'edit' ? '1fr' : '1.2fr 1.8fr' ?>; gap: 30px; align-items: start;">
            
            <!-- Form Card (Add/Edit) -->
            <div class="admin-card">
                <h2 class="card-title">
                    <i class="fa-solid fa-square-plus"></i> 
                    <?= $action === 'edit' ? 'Edit Certificate' : 'Add New Certificate' ?>
                </h2>
                
                <form action="certificates.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
                    <?php if ($action === 'edit'): ?>
                        <input type="hidden" name="cert_id" value="<?= (int)$editCert['id'] ?>">
                        <input type="hidden" name="current_file" value="<?= htmlspecialchars($editCert['file_path'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="title">Certificate Title</label>
                        <input type="text" id="title" name="title" class="form-control" value="<?= htmlspecialchars($editCert['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. React Developer Certificate" required>
                    </div>

                    <div class="form-group">
                        <label for="issuer">Issuing Organization / Issuer</label>
                        <input type="text" id="issuer" name="issuer" class="form-control" value="<?= htmlspecialchars($editCert['issuer'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. GrowPioneer, Udemy" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Certificate Description</label>
                        <textarea id="description" name="description" class="form-control" rows="4" placeholder="Brief description of the training or achievement"><?= htmlspecialchars($editCert['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="issue_date">Date Issued</label>
                        <input type="date" id="issue_date" name="issue_date" class="form-control" value="<?= htmlspecialchars($editCert['issue_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="cert_file">Certificate File (PDF or Image)</label>
                        <input type="file" id="cert_file" name="cert_file" class="form-control" accept=".pdf,image/*">
                        <?php if ($action === 'edit' && !empty($editCert['file_path'])): ?>
                            <p style="margin-top: 8px; font-size: 0.85rem; color: var(--text-muted);">
                                Current Document: <a href="<?= htmlspecialchars(resolvePublicAssetPath($editCert['file_path']), ENT_QUOTES, 'UTF-8') ?>" target="_blank" style="text-decoration: underline; color: var(--primary);">View Current Document</a>
                            </p>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fa-solid fa-floppy-disk"></i> 
                        <?= $action === 'edit' ? 'Save Changes' : 'Add Certificate' ?>
                    </button>
                </form>
            </div>

            <!-- List Card -->
            <?php if ($action !== 'edit'): ?>
                <div class="admin-card">
                    <h2 class="card-title"><i class="fa-solid fa-list-check"></i> Certificates List</h2>
                    <div class="table-responsive">
                        <?php if (empty($certificates)): ?>
                            <p style="text-align: center; color: var(--text-muted); padding: 10px 0;">No certificates added yet.</p>
                        <?php else: ?>
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Issuer</th>
                                        <th>Date</th>
                                        <th style="text-align: right;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($certificates as $cert): ?>
                                        <tr>
                                            <td style="font-weight: 600;"><?= htmlspecialchars($cert['title'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($cert['issuer'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td style="white-space: nowrap;"><?= htmlspecialchars(date('M Y', strtotime($cert['issue_date'])), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <a href="certificates.php?action=edit&id=<?= (int)$cert['id'] ?>" class="btn btn-secondary btn-sm" style="padding: 6px 12px; font-size: 0.85rem;"><i class="fa-solid fa-pen"></i> Edit</a>
                                                <a href="certificates.php?action=delete&id=<?= (int)$cert['id'] ?>&token=<?= generateCSRFToken() ?>" onclick="return confirm('Are you sure you want to delete this certificate?');" class="btn btn-danger btn-sm" style="padding: 6px 12px; font-size: 0.85rem;"><i class="fa-solid fa-trash"></i> Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </main>

</body>
</html>

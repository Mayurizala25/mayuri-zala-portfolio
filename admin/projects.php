<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
requireAdminLogin();

$db = getDBConnection();
ensureProjectImagesTable($db);
$success = null;
$error = null;

// Determine active action
$action = $_GET['action'] ?? 'list';
$editProject = null;
$editProjectImages = [];

if ($action === 'delete_image') {
    $deleteProjectId = (int)($_GET['project_id'] ?? 0);
    $deleteImageId = (int)($_GET['image_id'] ?? 0);
    $token = $_GET['token'] ?? '';
    if (!verifyCSRFToken($token)) {
        $error = 'Security check failed. Please try again.';
    } else {
        try {
            $stmt = $db->prepare('SELECT image_path FROM project_images WHERE id = :id AND project_id = :project_id LIMIT 1');
            $stmt->execute(['id' => $deleteImageId, 'project_id' => $deleteProjectId]);
            $imagePath = $stmt->fetchColumn();
            $filePath = resolveFilesystemPath(is_string($imagePath) ? $imagePath : null);
            if ($filePath && file_exists($filePath)) {
                if (is_file($filePath)) {
                    unlink($filePath);
                }
            }
            $stmt = $db->prepare('DELETE FROM project_images WHERE id = :id AND project_id = :project_id');
            $stmt->execute(['id' => $deleteImageId, 'project_id' => $deleteProjectId]);
            $success = 'Screenshot deleted successfully.';
            header('Location: projects.php?action=edit&id=' . $deleteProjectId . '&success=' . urlencode($success));
            exit;
        } catch (Exception $e) {
            $error = 'Failed to delete screenshot: ' . $e->getMessage();
        }
    }
}

if ($action === 'delete_primary_image') {
    $projectId = (int)($_GET['project_id'] ?? 0);
    $token = $_GET['token'] ?? '';
    if (!verifyCSRFToken($token)) {
        $error = 'Security check failed. Please try again.';
    } else {
        try {
            $stmt = $db->prepare('SELECT image_path FROM projects WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $projectId]);
            $currentImg = $stmt->fetchColumn();
            $filePath = resolveFilesystemPath(is_string($currentImg) ? $currentImg : null);
            if ($filePath && file_exists($filePath)) {
                if (is_file($filePath)) {
                    unlink($filePath);
                }
            }
            $stmt = $db->prepare('UPDATE projects SET image_path = NULL WHERE id = :id');
            $stmt->execute(['id' => $projectId]);
            $success = 'Primary screenshot removed successfully.';
            header('Location: projects.php?action=edit&id=' . $projectId . '&success=' . urlencode($success));
            exit;
        } catch (Exception $e) {
            $error = 'Failed to delete primary screenshot: ' . $e->getMessage();
        }
    }
}

// If we are editing, fetch the specific project
if ($action === 'edit') {
    $editId = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare('SELECT * FROM projects WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $editId]);
    $editProject = $stmt->fetch();
    if (!$editProject) {
        header('Location: projects.php');
        exit;
    }

    $stmt = $db->prepare('SELECT id, image_path FROM project_images WHERE project_id = :project_id ORDER BY id ASC');
    $stmt->execute(['project_id' => $editId]);
    $editProjectImages = $stmt->fetchAll();
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrfToken)) {
        $error = 'Security check failed. Please try again.';
    } else {
        $formAction = $_POST['form_action'] ?? '';
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $link = trim((string)($_POST['link'] ?? ''));

        // Basic validation
        if ($title === '' || $description === '') {
            $error = 'Title and Description fields are required.';
        } elseif ($link !== '' && !filter_var($link, FILTER_VALIDATE_URL)) {
            $error = 'Please enter a valid URL for the project link.';
        } else {
            // Process Image Upload into projects subdirectory
            $imagePath = $_POST['current_image'] ?? null;
            $uploadedImagePaths = [];

            if (!empty($_FILES['project_images']) && is_array($_FILES['project_images']['name'])) {
                for ($i = 0; $i < count($_FILES['project_images']['name']); $i++) {
                    if ($_FILES['project_images']['error'][$i] !== UPLOAD_ERR_OK) {
                        continue;
                    }

                    $file = [
                        'name' => $_FILES['project_images']['name'][$i],
                        'type' => $_FILES['project_images']['type'][$i],
                        'tmp_name' => $_FILES['project_images']['tmp_name'][$i],
                        'error' => $_FILES['project_images']['error'][$i],
                        'size' => $_FILES['project_images']['size'][$i],
                    ];

                    $uploaded = uploadFile($file, 'jpg,jpeg,png,gif', 'projects');
                    if ($uploaded) {
                        $uploadedImagePaths[] = $uploaded;
                    } else {
                        $error = 'Invalid image file. Allowed extensions: JPG, JPEG, PNG, GIF.';
                        break;
                    }
                }
            }

            if (!$error && empty($uploadedImagePaths) && isset($_FILES['project_image']) && $_FILES['project_image']['error'] === UPLOAD_ERR_OK) {
                $uploaded = uploadFile($_FILES['project_image'], 'jpg,jpeg,png,gif', 'projects');
                if ($uploaded) {
                    $uploadedImagePaths[] = $uploaded;
                } else {
                    $error = 'Invalid image file. Allowed extensions: JPG, JPEG, PNG, GIF.';
                }
            }

            if (!$error) {
                if (!empty($uploadedImagePaths) && empty($imagePath)) {
                    $imagePath = $uploadedImagePaths[0];
                }

                try {
                    if ($formAction === 'add') {
                        $stmt = $db->prepare('INSERT INTO projects (title, description, image_path, link) VALUES (:title, :desc, :img, :link)');
                        $stmt->execute([
                            'title' => $title,
                            'desc' => $description,
                            'img' => $imagePath,
                            'link' => $link,
                        ]);
                        $projectId = (int)$db->lastInsertId();

                        if (!empty($uploadedImagePaths)) {
                            $imgStmt = $db->prepare('INSERT INTO project_images (project_id, image_path) VALUES (:project_id, :image_path)');
                            foreach ($uploadedImagePaths as $uploadedImage) {
                                $imgStmt->execute([
                                    'project_id' => $projectId,
                                    'image_path' => $uploadedImage,
                                ]);
                            }
                        }

                        $success = 'Project added successfully!';
                    } elseif ($formAction === 'edit') {
                        $projectId = (int)($_POST['project_id'] ?? 0);
                        $stmt = $db->prepare('UPDATE projects SET title = :title, description = :desc, image_path = :img, link = :link WHERE id = :id');
                        $stmt->execute([
                            'title' => $title,
                            'desc' => $description,
                            'img' => $imagePath,
                            'link' => $link,
                            'id' => $projectId,
                        ]);

                        if (!empty($uploadedImagePaths)) {
                            $imgStmt = $db->prepare('INSERT INTO project_images (project_id, image_path) VALUES (:project_id, :image_path)');
                            foreach ($uploadedImagePaths as $uploadedImage) {
                                $imgStmt->execute([
                                    'project_id' => $projectId,
                                    'image_path' => $uploadedImage,
                                ]);
                            }
                        }

                        $success = 'Project updated successfully!';
                        header('Location: projects.php?success=' . urlencode($success));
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
            // Delete all screenshot files from project_images
            $stmt = $db->prepare('SELECT image_path FROM project_images WHERE project_id = :project_id');
            $stmt->execute(['project_id' => $deleteId]);
            while ($imagePath = $stmt->fetchColumn()) {
                $filePath = resolveFilesystemPath(is_string($imagePath) ? $imagePath : null);
                if ($filePath && file_exists($filePath) && is_file($filePath)) {
                    unlink($filePath);
                }
            }

            $stmt = $db->prepare('DELETE FROM project_images WHERE project_id = :project_id');
            $stmt->execute(['project_id' => $deleteId]);

            // Get current project image to delete from disk
            $stmt = $db->prepare('SELECT image_path FROM projects WHERE id = :id');
            $stmt->execute(['id' => $deleteId]);
            $currentImg = $stmt->fetchColumn();

            $filePath = resolveFilesystemPath(is_string($currentImg) ? $currentImg : null);
            if ($filePath && file_exists($filePath) && is_file($filePath)) {
                unlink($filePath);
            }

            $stmt = $db->prepare('DELETE FROM projects WHERE id = :id');
            $stmt->execute(['id' => $deleteId]);
            $success = 'Project deleted successfully!';
            header('Location: projects.php?success=' . urlencode($success));
            exit;
        } catch (Exception $e) {
            $error = 'Failed to delete project: ' . $e->getMessage();
        }
    }
}

// Retrieve messages from redirect queries
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

// Fetch all projects for listing
$projectsStmt = $db->query('SELECT * FROM projects ORDER BY id DESC');
$projects = $projectsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Projects - Portfolio CMS</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <nav class="sidebar">
        <div class="sidebar-title"><i class="fa-solid fa-code"></i> Portfolio CMS</div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link"><i class="fa-solid fa-gauge"></i> Dashboard</a></li>
            <li><a href="projects.php" class="sidebar-link active"><i class="fa-solid fa-briefcase"></i> Projects</a></li>
            <li><a href="skills.php" class="sidebar-link"><i class="fa-solid fa-screwdriver-wrench"></i> Skills</a></li>
            <li><a href="certificates.php" class="sidebar-link"><i class="fa-solid fa-award"></i> Certificates</a></li>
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
                <h1 class="admin-title">Manage Projects</h1>
                <p class="admin-subtitle">Create, read, update, and delete portfolio items.</p>
            </div>
            <div>
                <?php if ($action === 'edit'): ?>
                    <a href="projects.php" class="btn btn-secondary"><i class="fa-solid fa-chevron-left"></i> Back to List</a>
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
                    <?= $action === 'edit' ? 'Edit Project' : 'Add New Project' ?>
                </h2>
                
                <form action="projects.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
                    <?php if ($action === 'edit'): ?>
                        <input type="hidden" name="project_id" value="<?= (int)$editProject['id'] ?>">
                        <input type="hidden" name="current_image" value="<?= htmlspecialchars($editProject['image_path'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="title">Project Title</label>
                        <input type="text" id="title" name="title" class="form-control" value="<?= htmlspecialchars($editProject['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. E-Commerce Portal" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="4" class="form-control" placeholder="Describe the purpose, features, and target audience..." required><?= htmlspecialchars($editProject['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="link">Project Link (Optional)</label>
                        <input type="url" id="link" name="link" class="form-control" value="<?= htmlspecialchars($editProject['link'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="https://github.com/...">
                    </div>

                    <div class="form-group">
                        <label for="project_images">Project Screenshots (Optional)</label>
                        <input type="file" id="project_images" name="project_images[]" class="form-control" accept="image/*" multiple>
                        <small style="color: var(--text-muted);">Select one or more screenshots from phone or computer.</small>

                        <?php if ($action === 'edit' && (!empty($editProjectImages) || !empty($editProject['image_path']))): ?>
                            <div style="margin-top: 16px;">
                                <span style="font-size: 0.85rem; color: var(--text-muted); display: block; margin-bottom: 8px;">Existing Screenshots:</span>
                                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 12px;">
                                    <?php foreach ($editProjectImages as $image): ?>
                                        <div style="position: relative; border: 1px solid var(--border); border-radius: var(--radius-sm); overflow: hidden;">
                                            <img src="<?= htmlspecialchars(resolvePublicAssetPath($image['image_path']), ENT_QUOTES, 'UTF-8') ?>" alt="Screenshot" style="width: 100%; height: 100px; object-fit: cover;">
                                            <a href="projects.php?action=delete_image&project_id=<?= (int)$editProject['id'] ?>&image_id=<?= (int)$image['id'] ?>&token=<?= generateCSRFToken() ?>" onclick="return confirm('Delete this screenshot?');" class="btn btn-danger btn-sm" style="position: absolute; top: 8px; right: 8px; padding: 4px 8px; font-size: 0.75rem;">Delete</a>
                                        </div>
                                    <?php endforeach; ?>

                                    <?php if (!empty($editProject['image_path'])): ?>
                                        <div style="position: relative; border: 1px solid var(--border); border-radius: var(--radius-sm); overflow: hidden;">
                                            <img src="<?= htmlspecialchars(resolvePublicAssetPath($editProject['image_path']), ENT_QUOTES, 'UTF-8') ?>" alt="Primary Screenshot" style="width: 100%; height: 100px; object-fit: cover;">
                                            <a href="projects.php?action=delete_primary_image&project_id=<?= (int)$editProject['id'] ?>&token=<?= generateCSRFToken() ?>" onclick="return confirm('Delete this screenshot?');" class="btn btn-danger btn-sm" style="position: absolute; top: 8px; right: 8px; padding: 4px 8px; font-size: 0.75rem;">Delete</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fa-solid fa-floppy-disk"></i> 
                        <?= $action === 'edit' ? 'Save Changes' : 'Add Project' ?>
                    </button>
                </form>
            </div>

            <!-- List Card -->
            <?php if ($action !== 'edit'): ?>
                <div class="admin-card">
                    <h2 class="card-title"><i class="fa-solid fa-list-check"></i> Projects List</h2>
                    <div class="table-responsive">
                        <?php if (empty($projects)): ?>
                            <p style="text-align: center; color: var(--text-muted); padding: 10px 0;">No projects added yet.</p>
                        <?php else: ?>
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Title</th>
                                        <th style="text-align: right;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($projects as $project): ?>
                                        <tr>
                                            <td>
                                                <?php if (!empty($project['image_path'])): ?>
                                                    <img src="<?= htmlspecialchars(resolvePublicAssetPath($project['image_path']), ENT_QUOTES, 'UTF-8') ?>" alt="thumbnail" style="width: 50px; height: 50px; object-fit: cover; border-radius: var(--radius-sm);">
                                                <?php else: ?>
                                                    <div style="width: 50px; height: 50px; background: var(--bg); display: flex; align-items: center; justify-content: center; border-radius: var(--radius-sm); color: var(--text-muted);"><i class="fa-solid fa-image"></i></div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-weight: 600;"><?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <a href="projects.php?action=edit&id=<?= (int)$project['id'] ?>" class="btn btn-secondary btn-sm" style="padding: 6px 12px; font-size: 0.85rem;"><i class="fa-solid fa-pen"></i> Edit</a>
                                                <a href="projects.php?action=delete&id=<?= (int)$project['id'] ?>&token=<?= generateCSRFToken() ?>" onclick="return confirm('Are you sure you want to delete this project?');" class="btn btn-danger btn-sm" style="padding: 6px 12px; font-size: 0.85rem;"><i class="fa-solid fa-trash"></i> Delete</a>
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

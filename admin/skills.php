<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
requireAdminLogin();

$db = getDBConnection();
$success = null;
$error = null;

// Determine active action
$action = $_GET['action'] ?? 'list';
$editSkill = null;

// If we are editing, fetch the specific skill
if ($action === 'edit') {
    $editId = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare('SELECT * FROM skills WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $editId]);
    $editSkill = $stmt->fetch();
    if (!$editSkill) {
        header('Location: skills.php');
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
        $name = trim((string)($_POST['name'] ?? ''));
        $category = trim((string)($_POST['category'] ?? ''));
        $proficiency = (int)($_POST['proficiency'] ?? -1);

        // Validation
        if ($name === '' || $category === '') {
            $error = 'Skill name and Category are required.';
        } elseif ($proficiency < 0 || $proficiency > 100) {
            $error = 'Proficiency must be an integer value between 0 and 100.';
        } else {
            try {
                if ($formAction === 'add') {
                    $stmt = $db->prepare('INSERT INTO skills (name, category, proficiency) VALUES (:name, :category, :proficiency)');
                    $stmt->execute([
                        'name' => $name,
                        'category' => $category,
                        'proficiency' => $proficiency,
                    ]);
                    $success = 'Skill added successfully!';
                } elseif ($formAction === 'edit') {
                    $skillId = (int)($_POST['skill_id'] ?? 0);
                    $stmt = $db->prepare('UPDATE skills SET name = :name, category = :category, proficiency = :proficiency WHERE id = :id');
                    $stmt->execute([
                        'name' => $name,
                        'category' => $category,
                        'proficiency' => $proficiency,
                        'id' => $skillId,
                    ]);
                    $success = 'Skill updated successfully!';
                    header('Location: skills.php?success=' . urlencode($success));
                    exit;
                }
            } catch (Exception $e) {
                $error = 'Database operation failed: ' . $e->getMessage();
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
            $stmt = $db->prepare('DELETE FROM skills WHERE id = :id');
            $stmt->execute(['id' => $deleteId]);
            $success = 'Skill deleted successfully!';
            header('Location: skills.php?success=' . urlencode($success));
            exit;
        } catch (Exception $e) {
            $error = 'Failed to delete skill: ' . $e->getMessage();
        }
    }
}

// Retrieve messages from redirect queries
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

// Fetch all skills for listing
$skillsStmt = $db->query('SELECT * FROM skills ORDER BY category, proficiency DESC');
$skills = $skillsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Skills - Portfolio CMS</title>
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
            <li><a href="skills.php" class="sidebar-link active"><i class="fa-solid fa-screwdriver-wrench"></i> Skills</a></li>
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
                <h1 class="admin-title">Manage Skills</h1>
                <p class="admin-subtitle">Create, read, update, and delete technical skills.</p>
            </div>
            <div>
                <?php if ($action === 'edit'): ?>
                    <a href="skills.php" class="btn btn-secondary"><i class="fa-solid fa-chevron-left"></i> Back to List</a>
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
                    <?= $action === 'edit' ? 'Edit Skill' : 'Add New Skill' ?>
                </h2>
                
                <form action="skills.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
                    <?php if ($action === 'edit'): ?>
                        <input type="hidden" name="skill_id" value="<?= (int)$editSkill['id'] ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="name">Skill Name</label>
                        <input type="text" id="name" name="name" class="form-control" value="<?= htmlspecialchars($editSkill['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. PHP, React, CSS3" required>
                    </div>

                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category" class="form-control" required>
                            <option value="">-- Select Category --</option>
                            <option value="Core Technologies" <?= (isset($editSkill['category']) && $editSkill['category'] === 'Core Technologies') ? 'selected' : '' ?>>Core Technologies</option>
                            <option value="Additional Technologies" <?= (isset($editSkill['category']) && $editSkill['category'] === 'Additional Technologies') ? 'selected' : '' ?>>Additional Technologies</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 24px;">
                        <label for="proficiency">Proficiency (0 - 100%)</label>
                        <input type="number" id="proficiency" name="proficiency" min="0" max="100" class="form-control" value="<?= isset($editSkill['proficiency']) ? (int)$editSkill['proficiency'] : 80 ?>" required>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fa-solid fa-floppy-disk"></i> 
                        <?= $action === 'edit' ? 'Save Changes' : 'Add Skill' ?>
                    </button>
                </form>
            </div>

            <!-- List Card -->
            <?php if ($action !== 'edit'): ?>
                <div class="admin-card">
                    <h2 class="card-title"><i class="fa-solid fa-list-check"></i> Skills List</h2>
                    <div class="table-responsive">
                        <?php if (empty($skills)): ?>
                            <p style="text-align: center; color: var(--text-muted); padding: 10px 0;">No skills added yet.</p>
                        <?php else: ?>
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th>Proficiency</th>
                                        <th style="text-align: right;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($skills as $skill): ?>
                                        <tr>
                                            <td style="font-weight: 600;"><?= htmlspecialchars($skill['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span class="badge"><?= htmlspecialchars($skill['category'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <span style="font-size: 0.9rem; font-weight: 600; width: 35px;"><?= (int)$skill['proficiency'] ?>%</span>
                                                    <div style="background-color: var(--border); width: 80px; height: 6px; border-radius: 3px; overflow: hidden;">
                                                        <div style="background-color: var(--primary); height: 100%; width: <?= (int)$skill['proficiency'] ?>%;"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <a href="skills.php?action=edit&id=<?= (int)$skill['id'] ?>" class="btn btn-secondary btn-sm" style="padding: 6px 12px; font-size: 0.85rem;"><i class="fa-solid fa-pen"></i> Edit</a>
                                                <a href="skills.php?action=delete&id=<?= (int)$skill['id'] ?>&token=<?= generateCSRFToken() ?>" onclick="return confirm('Are you sure you want to delete this skill?');" class="btn btn-danger btn-sm" style="padding: 6px 12px; font-size: 0.85rem;"><i class="fa-solid fa-trash"></i> Delete</a>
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

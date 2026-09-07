<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
requireAdminLogin();

$db = getDBConnection();
$success = null;
$error = null;

// Handle Profile Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrfToken)) {
        $error = 'Security check failed. Please try again.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $aboutText = trim((string)($_POST['about_text'] ?? ''));
        $education = trim((string)($_POST['education'] ?? ''));
        $experience = trim((string)($_POST['experience'] ?? ''));

        if ($name === '' || $aboutText === '' || $education === '' || $experience === '') {
            $error = 'Profile name, biography, education, and experience fields are required.';
        } else {
            try {
                $resumePath = $_POST['current_resume'] ?? null;
                // Process optional Resume upload into resumes subdirectory
                if (isset($_FILES['resume_file']) && $_FILES['resume_file']['error'] === UPLOAD_ERR_OK) {
                    $uploaded = uploadFile($_FILES['resume_file'], 'pdf', 'resumes');
                    if ($uploaded) {
                        $resumePath = $uploaded;
                    } else {
                        $error = 'Invalid document format. Only PDF files are allowed.';
                    }
                }

                if (!$error) {
                    $check = $db->query('SELECT COUNT(*) FROM profile')->fetchColumn();
                    if ($check > 0) {
                        $stmt = $db->prepare('UPDATE profile SET name = :name, about_text = :about, education = :edu, internship = :intern, resume_path = :resume WHERE id = 1');
                    } else {
                        $stmt = $db->prepare('INSERT INTO profile (id, name, about_text, education, internship, resume_path) VALUES (1, :name, :about, :edu, :intern, :resume)');
                    }
                    
                    $stmt->execute([
                        'name' => $name,
                        'about' => $aboutText,
                        'edu' => $education,
                        'intern' => $experience,
                        'resume' => $resumePath,
                    ]);
                    $success = 'Profile details updated successfully!';
                }
            } catch (Exception $e) {
                $error = 'Failed to update profile: ' . $e->getMessage();
            }
        }
    }
}

// Fetch current Profile
$profileStmt = $db->query('SELECT * FROM profile WHERE id = 1 LIMIT 1');
$profile = $profileStmt->fetch();
if ($profile === false) {
    $profile = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Admin Panel</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <div class="admin-container">
        
        <!-- Header Navbar -->
        <header class="admin-navbar">
            <div class="admin-logo">
                <i class="fa-solid fa-code"></i> Portfolio CMS
            </div>
            <div class="admin-nav-actions">
                <a href="dashboard.php" class="btn btn-secondary"><i class="fa-solid fa-chevron-left"></i> Back to Dashboard</a>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <!-- Form Card -->
        <div class="form-card">
            <h2 class="section-heading"><i class="fa-solid fa-user-pen"></i> Edit Profile</h2>
            
            <form action="profile.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="current_resume" value="<?= htmlspecialchars($profile['resume_path'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" class="form-control" value="<?= htmlspecialchars($profile['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Mayuri Zala" required>
                </div>

                <div class="form-group">
                    <label for="about_text">Biography / About Me</label>
                    <textarea id="about_text" name="about_text" rows="5" class="form-control" placeholder="Write about yourself..." required><?= htmlspecialchars($profile['about_text'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="education">Education Info</label>
                        <textarea id="education" name="education" rows="4" class="form-control" placeholder="List degrees and schools..." required><?= htmlspecialchars($profile['education'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="experience">Experience Info</label>
                        <textarea id="experience" name="experience" rows="4" class="form-control" placeholder="List experience highlights..." required><?= htmlspecialchars($profile['internship'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 32px;">
                    <label for="resume_file">Upload Resume (PDF format only)</label>
                    <input type="file" id="resume_file" name="resume_file" class="form-control" accept=".pdf">
                </div>

                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Profile Details</button>
            </form>
        </div>

    </div>

</body>
</html>

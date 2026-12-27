<?php
declare(strict_types=1);

// Import configuration and database helper
require_once __DIR__ . '/../config.php';

/**
 * Validate URLs to ensure safe schemes (preventing javascript: protocols)
 */
function safeUrl(?string $url): string {
    if (empty($url)) {
        return '#';
    }
    $url = trim($url);
    if (preg_match('/^(https?:\/\/|mailto:|tel:|\/|#)/i', $url)) {
        return $url;
    }
    // If it looks like a domain name, prepend https://
    if (preg_match('/^[a-z0-9]+([\-\.]{1}[a-z0-9]+)*\.[a-z]{2,5}(:[0-9]{1,5})?(\/.*)?$/i', $url)) {
        return 'https://' . $url;
    }
    return '#';
}
/**
 * Resolve the first uploaded profile photo, if present.
 */
function resolveProfilePhotoPath(): string
{
    $profileDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profile' . DIRECTORY_SEPARATOR;
    if (!is_dir($profileDir)) {
        return rtrim(BASE_PATH, '/') . '/websitepic.jpeg';
    }

    $files = [];
    foreach (glob($profileDir . '*') as $file) {
        if (is_file($file) && preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file)) {
            $files[] = $file;
        }
    }

    if ($files === []) {
        return rtrim(BASE_PATH, '/') . '/websitepic.jpeg';
    }

    sort($files, SORT_STRING);
    return rtrim(BASE_PATH, '/') . '/uploads/profile/' . basename($files[0]);
}
/**
 * Resolves path so it functions in subdirectories relative to the user/ directory
 */
function resolveAssetPath(?string $path): string {
    return resolvePublicAssetPath($path);
}

/**
 * Safe check if file exists on server disk
 */
function fileExistsSafe(?string $webPath): bool {
    if (empty($webPath)) {
        return false;
    }
    if (preg_match('/^https?:\/\//i', $webPath)) {
        return true; 
    }

    $realFilePath = resolveFilesystemPath($webPath);
    return $realFilePath !== null && file_exists($realFilePath) && is_file($realFilePath);
}

/**
 * Return a clean icon class for skill badges.
 */
function getSkillIcon(?string $label): string {
    $iconMap = [
        'html' => 'fa-brands fa-html5',
        'html5' => 'fa-brands fa-html5',
        'css' => 'fa-brands fa-css3-alt',
        'css3' => 'fa-brands fa-css3-alt',
        'javascript' => 'fa-brands fa-js',
        'js' => 'fa-brands fa-js',
        'php' => 'fa-brands fa-php',
        'mysql' => 'fa-solid fa-database',
        'react' => 'fa-brands fa-react',
        'wordpress' => 'fa-brands fa-wordpress',
        'git' => 'fa-brands fa-git-alt',
        'github' => 'fa-brands fa-github',
        'bootstrap' => 'fa-brands fa-bootstrap',
        'tailwind' => 'fa-solid fa-wind',
        'flutter' => 'fa-solid fa-mobile-screen-button',
        'firebase' => 'fa-solid fa-fire',
        'sql' => 'fa-solid fa-database',
        'figma' => 'fa-brands fa-figma',
        'communication' => 'fa-solid fa-comments',
        'problem solving' => 'fa-solid fa-lightbulb',
        'team collaboration' => 'fa-solid fa-people-group',
        'adaptability' => 'fa-solid fa-arrows-rotate',
        'lead generation' => 'fa-solid fa-bullhorn',
        'english' => 'fa-solid fa-language',
        'hindi' => 'fa-solid fa-language',
        'gujarati' => 'fa-solid fa-language',
    ];

    $normalized = strtolower(trim((string)$label));
    foreach ($iconMap as $keyword => $iconClass) {
        if (strpos($normalized, $keyword) !== false) {
            return $iconClass;
        }
    }

    return 'fa-solid fa-code';
}

$dbError = null;
$contactSuccess = null;
$contactError = null;
$contactForm = [
    'name' => '',
    'email' => '',
    'message' => '',
];
$projectCategories = $projectTechnologies = $projectLinks = [];

try {
    $db = getDBConnection();
    ensureProjectImagesTable($db);

    // 1. Fetch Profile Data (About, Education, Resume)
    $profileStmt = $db->query('SELECT * FROM profile WHERE id = 1 LIMIT 1');
    $profile = $profileStmt->fetch();

    // 2. Fetch Settings (Email, Social handles, SEO, and Google Form)
    $settingsStmt = $db->query('SELECT setting_key, setting_value FROM settings');
    $settings = [];
    while ($row = $settingsStmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    // 3. Fetch Projects
    $projectsStmt = $db->query('SELECT * FROM projects ORDER BY id DESC');
    $projects = $projectsStmt->fetchAll();

    // Load project categories, technologies, and links without changing stored content.
    if (!empty($projects)) {
        $projectIds = array_map('intval', array_column($projects, 'id'));
        $projectPlaceholders = implode(',', array_fill(0, count($projectIds), '?'));
        $categoryStmt = $db->prepare("SELECT project_id, collection_key FROM project_collection_items WHERE project_id IN ($projectPlaceholders)");
        $categoryStmt->execute($projectIds);
        foreach ($categoryStmt->fetchAll() as $row) $projectCategories[(int)$row['project_id']][] = (string)$row['collection_key'];
        $technologyStmt = $db->prepare("SELECT project_id, technology FROM project_technologies WHERE project_id IN ($projectPlaceholders) ORDER BY display_order, id");
        $technologyStmt->execute($projectIds);
        foreach ($technologyStmt->fetchAll() as $row) $projectTechnologies[(int)$row['project_id']][] = (string)$row['technology'];
        $linkStmt = $db->prepare("SELECT DISTINCT project_id, label, url FROM project_links WHERE project_id IN ($projectPlaceholders) ORDER BY project_id, label, url");
        $linkStmt->execute($projectIds);
        foreach ($linkStmt->fetchAll() as $row) $projectLinks[(int)$row['project_id']][] = ['label' => (string)$row['label'], 'url' => safeUrl((string)$row['url'])];
    }

    // 3a. Fetch project screenshots for gallery support
    $projectImages = [];
    if (!empty($projects)) {
        $projectIds = array_column($projects, 'id');
        $placeholders = implode(',', array_fill(0, count($projectIds), '?'));
        $imagesStmt = $db->prepare("SELECT project_id, image_path FROM project_images WHERE project_id IN ($placeholders) ORDER BY project_id, id ASC");
        $imagesStmt->execute($projectIds);
        while ($row = $imagesStmt->fetch()) {
            $projectImages[(int)$row['project_id']][] = $row['image_path'];
        }
    }

    // 4. Fetch Skills (Grouped by Category)
    $skillsStmt = $db->query('SELECT * FROM skills ORDER BY category, name ASC');
    $skills = $skillsStmt->fetchAll();
    $groupedSkills = [];
    foreach ($skills as $skill) {
        $groupedSkills[$skill['category']][] = $skill;
    }

    // 5. Fetch Certificates
    $certificatesStmt = $db->query('SELECT * FROM certificates ORDER BY issue_date DESC');
    $certificates = $certificatesStmt->fetchAll();

    // 6. Handle contact form submissions
    $contactSuccess = null;
    $contactError = null;
    $contactForm = [
        'name' => '',
        'email' => '',
        'message' => '',
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_form'])) {
        $contactForm['name'] = trim((string)($_POST['name'] ?? ''));
        $contactForm['email'] = trim((string)($_POST['email'] ?? ''));
        $contactForm['message'] = trim((string)($_POST['message'] ?? ''));
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!verifyCSRFToken($csrfToken)) {
            $contactError = 'Security check failed. Please refresh and try again.';
        } elseif ($contactForm['name'] === '' || $contactForm['email'] === '' || $contactForm['message'] === '') {
            $contactError = 'Please fill in all required fields before sending your message.';
        } elseif (!filter_var($contactForm['email'], FILTER_VALIDATE_EMAIL)) {
            $contactError = 'Please provide a valid email address.';
        } else {
            try {
                $stmt = $db->prepare('INSERT INTO messages (name, email, message) VALUES (:name, :email, :message)');
                $stmt->execute([
                    'name' => $contactForm['name'],
                    'email' => $contactForm['email'],
                    'message' => $contactForm['message'],
                ]);

                $recipientEmail = $settings['admin_email'] ?? 'mayurizala25@gmail.com';
                if (empty($recipientEmail)) {
                    $recipientEmail = 'mayurizala25@gmail.com';
                }

                $subject = 'New contact request from ' . $contactForm['name'];
                $messageBody = "Name: " . $contactForm['name'] . "\n" .
                               "Email: " . $contactForm['email'] . "\n\n" .
                               "Message:\n" . $contactForm['message'] . "\n";
                $headers = [
                    'From' => $contactForm['email'],
                    'Reply-To' => $contactForm['email'],
                    'MIME-Version' => '1.0',
                    'Content-Type' => 'text/plain; charset=UTF-8',
                ];

                // Save contact message and display success regardless of local mail delivery capability.
                $contactSuccess = 'Success! Your message has been received and saved. I will reply shortly.';
                $contactForm = ['name' => '', 'email' => '', 'message' => ''];

                // Try PHPMailer via SMTP if configured, otherwise fallback to mail()
                $smtpHost = env('SMTP_HOST', '');
                if (!empty($smtpHost) && class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
                    // Use PHPMailer
                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host = $smtpHost;
                        $mail->SMTPAuth = true;
                        $mail->Port = (int) env('SMTP_PORT', 587);
                        $mail->Username = env('SMTP_USER', '');
                        $mail->Password = env('SMTP_PASS', '');
                        $mail->SMTPSecure = env('SMTP_SECURE', 'tls');
                        $from = env('SMTP_FROM_EMAIL', $recipientEmail);
                        $fromName = env('SMTP_FROM_NAME', 'Portfolio Contact');
                        $mail->setFrom($from, $fromName);
                        $mail->addAddress($recipientEmail);
                        $mail->Subject = $subject;
                        $mail->Body = $messageBody;
                        $mail->send();
                    } catch (Exception $e) {
                        error_log('PHPMailer error: ' . $e->getMessage());
                        if (function_exists('mail')) {
                            @mail($recipientEmail, $subject, $messageBody, implode("\r\n", $headers));
                        }
                    }
                } else {
                    if (function_exists('mail')) {
                        @mail($recipientEmail, $subject, $messageBody, implode("\r\n", $headers));
                    }
                }
            } catch (Exception $e) {
                $contactError = 'Could not send your message at this time. Please try again later.';
            }
        }

        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => !empty($contactSuccess),
                'message' => $contactSuccess ?: $contactError,
            ]);
            exit;
        }
    }

} catch (PDOException $e) {
    error_log('Database query execution failed: ' . $e->getMessage());
    $dbError = 'Database connection issue. Showing default profile information.';
}

// Fallback values for empty tables or query failure
if (empty($profile)) {
    $profile = [
        'name' => 'Mayuri Zala',
        'about_text' => 'I am a passionate Web Developer and Front-End Developer currently pursuing my MCA at R K University. I build robust and elegant web applications with a strong focus on responsive design, clean code, and practical problem solving.',
        'education' => "BCA (2022 - 2025) - Saurashtra University (77%)\nMCA (2025 - 2027) - R K University",
        'resume_path' => null
    ];
}

if (empty($settings)) {
    $settings = [
        'admin_email' => 'mayurizala25@gmail.com',
        'github_url' => 'https://github.com/Mayurizala25',
        'linkedin_url' => 'https://www.linkedin.com/in/mayuri-zala-25mz',
        'instagram_url' => 'https://instagram.com/',
        'google_form_url' => '',
        'seo_title' => 'Mayuri Zala | Web Developer & Front-End Developer Portfolio',
        'seo_description' => 'Portfolio of Mayuri Zala, Web Developer & Front-End Developer based in Rajkot, Gujarat, India. Specializing in HTML, CSS, JavaScript, MySQL, and PHP.',
        'seo_keywords' => 'Mayuri Zala, Web Developer, Front-End Developer, Rajkot, Gujarat, HTML, CSS, JavaScript, MySQL, PHP, React, Flutter, GrowPioneer'
    ];
}

if (empty($projects)) {
    $projects = [
        [
            'id' => 1,
            'title' => 'College Suggestion Box',
            'description' => 'A Flutter mobile application designed for students to submit digital feedback, complaints, and constructive college improvement ideas.',
            'image_path' => rtrim(BASE_PATH, '/') . '/uploads/projects/suggestion_box.jpg',
            'link' => 'https://github.com/Mayurizala25',
            'technologies' => 'Flutter, Dart, Firebase, Material 3'
        ],
        [
            'id' => 2,
            'title' => 'HastkalaHub',
            'description' => 'A modern React-based platform showcasing handicraft items by local artisans to bring local treasures to global markets.',
            'image_path' => rtrim(BASE_PATH, '/') . '/uploads/projects/hastkalahub.jpg',
            'link' => 'https://github.com/Mayurizala25',
            'technologies' => 'React, JavaScript, HTML5, CSS3, Tailwind CSS'
        ],
        [
            'id' => 3,
            'title' => 'Plant Nursery Website',
            'description' => 'A clean, responsive web application for browsing indoor/outdoor plants, managing seasonal care guides, and placing orders.',
            'image_path' => rtrim(BASE_PATH, '/') . '/uploads/projects/plant_nursery.jpg',
            'link' => 'https://github.com/Mayurizala25',
            'technologies' => 'PHP, MySQL, HTML5, CSS3, JavaScript'
        ],
        [
            'id' => 4,
            'title' => 'Admin Dashboard CMS',
            'description' => 'A robust PHP & MySQL based backend administrative portal to manage website contents, upload media, and review contact messages.',
            'image_path' => rtrim(BASE_PATH, '/') . '/uploads/projects/admin_dashboard.jpg',
            'link' => 'https://github.com/Mayurizala25',
            'technologies' => 'PHP, MySQL, Bootstrap, Chart.js'
        ],
        [
            'id' => 5,
            'title' => 'Portfolio CMS',
            'description' => 'A premium, dynamic portfolio platform with custom page customization, settings management, and SEO metadata control.',
            'image_path' => rtrim(BASE_PATH, '/') . '/uploads/projects/portfolio_cms.jpg',
            'link' => 'https://github.com/Mayurizala25',
            'technologies' => 'PHP, MySQL, HTML5, CSS3, Vanilla JS'
        ]
    ];
}

if (empty($groupedSkills)) {
    $groupedSkills = [];
}

if (empty($certificates)) {
    $certificates = [
        [
            'id' => 1,
            'title' => 'Soft Skills Training Certificate',
            'issuer' => 'University / Training Department',
            'issue_date' => '2026-05-01',
            'file_path' => '',
            'description' => 'Completed professional soft skills training covering communication, teamwork, leadership, time management, and workplace etiquette.'
        ],
        [
            'id' => 2,
            'title' => '24-Hour CodeMind AI Hackathon',
            'issuer' => 'CodeMind',
            'issue_date' => '2026-03-10',
            'file_path' => '',
            'description' => 'Participated in an intensive 24-hour AI-focused hackathon, collaborating on real-world problem statements and building AI-driven solutions under time constraints.'
        ],
        [
            'id' => 3,
            'title' => 'AI Build-a-thon',
            'issuer' => 'AI Build-a-thon Committee',
            'issue_date' => '2026-02-20',
            'file_path' => '',
            'description' => 'Participated in an AI Build-a-thon event, working on innovative artificial intelligence projects and exploring emerging AI technologies and tools.'
        ]
    ];
}

$contactEmail = filter_var(trim($settings['admin_email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: 'mayurizala25@gmail.com';
$profilePhotoPath = resolveProfilePhotoPath();
$resumeSummary = 'MCA student with basic knowledge of PHP, MySQL, WordPress, and software development. Strong communication, problem-solving, and teamwork skills with interest in both technical development and client support. Eager to learn, grow professionally, and contribute to organizational success through dedication and continuous improvement.';
$resumeProfileLabel = 'MCA Student';
$resumeLocation = 'Rajkot, Gujarat, India';
$resumeRole = 'Business Development Executive (BDE)';

// Make the resume PDF available from the project folder if the uploaded resume is missing
if (empty($profile['resume_path'])) {
    $fallbackResume = rtrim(BASE_PATH, '/') . '/uploads/mayuri_zala_resume.pdf';
    if (fileExistsSafe($fallbackResume)) {
        $profile['resume_path'] = $fallbackResume;
    }
}

$educationItems = [
    [
        'title' => 'Master of Computer Applications (MCA)',
        'institution' => 'R K University, Rajkot',
        'period' => '2025 – 2027',
        'details' => 'Semester 1 CGPA: 8.13',
        'details_secondary' => 'Semester 2 CGPA: 8.45',
    ],
    [
        'title' => 'Bachelor of Computer Applications (BCA)',
        'institution' => 'Saurashtra University',
        'period' => '2022 – 2025',
        'details' => 'Percentage: 77%',
        'details_secondary' => '',
    ],
    [
        'title' => 'Higher Secondary Certificate (12th)',
        'institution' => 'Kotak School',
        'period' => '2022',
        'details' => 'Percentage: 75%',
        'details_secondary' => '',
    ],
    [
        'title' => 'Secondary School Certificate (10th)',
        'institution' => 'Kotak School',
        'period' => '2020',
        'details' => 'Percentage: 74%',
        'details_secondary' => '',
    ],
];

// Deterministic skills display for a clean, single-section recruiter-friendly layout.
$skillsData = [
    'Technical Skills' => [
        'PHP',
        'MySQL',
        'HTML5',
        'CSS3',
        'JavaScript',
        'ASP.NET',
        'Flutter',
        'SQL',
        'Git',
        'Web Development',
        'Web Design',
        'Responsive Web Design',
        'UI/UX Design (Basic)',
    ],
    'Professional Skills' => [
        'Business Development Executive',
        'Lead Generation',
        'Communication',
        'Problem Solving',
        'Team Collaboration',
        'Adaptability',
        'Client Communication',
        'Time Management',
    ],
];

$resumeCertificates = ['Soft Skills Training Certificate', '24-Hour CodeMind AI Hackathon Participation', 'AI Build-a-thon Participation'];

// Get SEO config
$seoTitle = $settings['seo_title'] ?? 'Mayuri Zala | Portfolio';
$seoDescription = $settings['seo_description'] ?? 'Web Developer Portfolio';
$seoKeywords = $settings['seo_keywords'] ?? 'Mayuri Zala, Web Developer, Portfolio';

// Pass the existing database-backed portfolio content to the React homepage.
$portfolioBuildDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'portfolio-ui';
$portfolioManifestPath = $portfolioBuildDir . DIRECTORY_SEPARATOR . '.vite' . DIRECTORY_SEPARATOR . 'manifest.json';
$portfolioManifest = is_file($portfolioManifestPath) ? json_decode((string)file_get_contents($portfolioManifestPath), true) : [];
$portfolioEntry = is_array($portfolioManifest) ? ($portfolioManifest['index.html'] ?? null) : null;
$portfolioAssetBase = rtrim(BASE_PATH, '/') . '/portfolio-ui/';
$frontendProjects = array_map(static function (array $project) use ($projectCategories, $projectTechnologies, $projectLinks): array {
    $id = (int)($project['id'] ?? 0);
    $categories = $projectCategories[$id] ?? [];
    $type = in_array('academic', $categories, true) ? 'Academic' : ((stripos((string)($project['title'] ?? ''), 'KRAFO') !== false) ? 'Internship' : 'Professional');
    $technologies = $projectTechnologies[$id] ?? [];
    $links = $projectLinks[$id] ?? [];
    return [
        'id' => $id,
        'name' => (string)($project['title'] ?? 'Project'),
        'type' => $type,
        'tag' => $technologies ? implode(' · ', $technologies) : str_replace([' | ', ', '], [' · ', ' · '], (string)($project['tagline'] ?? '')),
        'desc' => (string)($project['description'] ?? ''),
        'url' => !empty($project['link']) ? safeUrl((string)$project['link']) : '',
        'extraLinks' => $links,
        'detailsUrl' => rtrim(BASE_PATH, '/') . '/user/project.php?id=' . (int)($project['id'] ?? 0),
    ];
}, $projects ?? []);
$frontendSkillGroups = [];
$skillSource = !empty($groupedSkills) ? $groupedSkills : ($skillsData ?? []);
foreach ($skillSource as $category => $items) {
    $labels = array_map(static fn($item): string => is_array($item) ? (string)($item['name'] ?? '') : (string)$item, $items);
    $frontendSkillGroups[] = [(string)$category, implode(' · ', array_filter($labels, static fn(string $label): bool => $label !== ''))];
}
$frontendCertificates = array_map(static function (array $certificate): array {
    return [
        'title' => (string)($certificate['title'] ?? 'Certificate'),
        'issuer' => (string)($certificate['issuer'] ?? ''),
        'issueDate' => !empty($certificate['issue_date']) ? date('M Y', strtotime((string)$certificate['issue_date'])) : '',
        'description' => (string)($certificate['description'] ?? ''),
    ];
}, $certificates ?? []);
$portfolioBootstrap = [
    'name' => (string)($profile['name'] ?? 'Mayuri Zala'),
    'about' => (string)($profile['about_text'] ?? ''),
    'photo' => $profilePhotoPath,
    'resume' => !empty($profile['resume_path']) ? resolveAssetPath((string)$profile['resume_path']) : '',
    'csrfToken' => generateCSRFToken(),
    'contactEndpoint' => rtrim(BASE_PATH, '/') . '/index.php',
    'databaseError' => (string)($dbError ?? ''),
    'projects' => $frontendProjects,
    'skillGroups' => $frontendSkillGroups,
    'certificates' => $frontendCertificates,
    'links' => [
        'github' => safeUrl($settings['github_url'] ?? ''),
        'linkedin' => safeUrl($settings['linkedin_url'] ?? ''),
        'email' => $contactEmail,
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="keywords" content="<?= htmlspecialchars($seoKeywords, ENT_QUOTES, 'UTF-8') ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="twitter:description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>">

    <!-- FontAwesome & Style Sheets -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- AOS (Animate On Scroll) -->
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <?php if (is_array($portfolioEntry) && !empty($portfolioEntry['css'])): ?>
        <?php foreach ($portfolioEntry['css'] as $cssFile): ?>
            <link rel="stylesheet" href="<?= htmlspecialchars($portfolioAssetBase . ltrim((string)$cssFile, '/'), ENT_QUOTES, 'UTF-8') ?>">
        <?php endforeach; ?>
    <?php else: ?>
        <link rel="stylesheet" href="<?= rtrim(BASE_PATH, '/') ?>/user/style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
    <?php endif; ?>
</head>
<body>

    <?php if (is_array($portfolioEntry) && !empty($portfolioEntry['file'])): ?>
        <div id="root"></div>
        <script>window.portfolioData = <?= json_encode($portfolioBootstrap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;</script>
        <script type="module" src="<?= htmlspecialchars($portfolioAssetBase . ltrim((string)$portfolioEntry['file'], '/'), ENT_QUOTES, 'UTF-8') ?>"></script>
    </body>
    </html>
        <?php exit; ?>
    <?php endif; ?>

    <?php if ($dbError): ?>
        <div class="db-error-banner" role="alert">
            <i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Header / Navbar -->
    <header class="header">
        <div class="container navbar">
            <a href="#home" class="logo" aria-label="Portfolio Home Logo"><?= htmlspecialchars($profile['name'] ?? 'Mayuri Zala', ENT_QUOTES, 'UTF-8') ?></a>
            <ul class="nav-menu" id="navMenu">
                <li><a href="#home" class="nav-link active">Home</a></li>
                <li><a href="#about" class="nav-link">About</a></li>
                <li><a href="#skills" class="nav-link">Skills</a></li>
                <li><a href="#education" class="nav-link">Education</a></li>
                <li><a href="#projects" class="nav-link">Projects</a></li>
                <li><a href="#certificates" class="nav-link">Certificates</a></li>
                <li><a href="#contact" class="nav-link">Contact</a></li>
                <?php if (isAdminLoggedIn()): ?>
                    <li><a href="<?= htmlspecialchars(BASE_PATH . 'admin/dashboard.php', ENT_QUOTES, 'UTF-8') ?>" class="nav-link admin-link" aria-label="Access Admin Panel"><i class="fa-solid fa-gauge"></i> Admin</a></li>
                <?php endif; ?>
            </ul>
            
            <div class="header-actions">
                
                <button class="mobile-toggle" id="mobileToggle" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="navMenu" type="button">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    <!-- Home/Hero Section -->
    <section id="home" class="hero">
        <div class="hero-visuals" aria-hidden="true">
            <div class="hero-glow hero-glow-1"></div>
            <div class="hero-glow hero-glow-2"></div>
            <div class="hero-glow hero-glow-3"></div>
            <div class="hero-shape hero-shape-1"></div>
            <div class="hero-shape hero-shape-2"></div>
            <div class="hero-shape hero-shape-3"></div>
        </div>

        <div class="container hero-grid">
            <div class="hero-copy" data-aos="fade-right">
                <span class="hero-pill"><i class="fa-solid fa-circle-check"></i> Available for Opportunities</span>
                <h1 class="hero-title">Mayuri Zala</h1>
                <div class="hero-subtitle">
                    <span id="typing-text"></span><span class="typing-cursor">|</span>
                </div>
                <p class="hero-desc">Dedicated MCA student and passionate Web Developer based in Rajkot, Gujarat. Specializing in PHP, MySQL, and modern frontend interfaces, I combine clean programming logic with a results-oriented approach to build professional, industry-ready applications.</p>
                
                <div class="btn-group">
                    <?php 
                    $resumeUrl = !empty($profile['resume_path']) ? htmlspecialchars(resolveAssetPath($profile['resume_path']), ENT_QUOTES, 'UTF-8') : '#';
                    ?>
                    <a href="<?= $resumeUrl ?>" target="_blank" rel="noopener" class="btn btn-primary" aria-label="View Resume PDF in a new tab">
                        <i class="fa-solid fa-file-pdf"></i> View Resume
                    </a>
                    <a href="https://wa.me/919409654191"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-outline"
                        aria-label="Contact Me">
                        <i class="fa-brands fa-whatsapp"></i> Contact Me
                    </a>
                    <!-- <?php if ($resumeUrl !== '#'): ?>
                        <a href="<?= $resumeUrl ?>" download="Mayuri_Zala_Resume.pdf" class="btn btn-secondary" aria-label="Download CV">
                            <i class="fa-solid fa-download"></i> Download CV
                        </a>
                    <?php endif; ?> -->
                </div>
            </div>

            <div class="hero-visual-panel" aria-hidden="true" data-aos="fade-left">
                <div class="hero-avatar-card">
                    <div class="avatar-gradient-ring">
                        <?php if (!empty($profilePhotoPath) && fileExistsSafe($profilePhotoPath)): ?>
                            <?php $profilePhotoFile = resolveFilesystemPath('/websitepic.jpeg'); ?>
                            <?php $profilePhotoVersion = ($profilePhotoFile !== null && file_exists($profilePhotoFile)) ? filemtime($profilePhotoFile) : time(); ?>
                            <div class="avatar-inner-circle">
                                <img class="hero-avatar-photo" src="<?= htmlspecialchars(resolveAssetPath($profilePhotoPath) . '?v=' . $profilePhotoVersion, ENT_QUOTES, 'UTF-8') ?>" alt="Mayuri Zala profile photo" loading="eager">
                            </div>
                        <?php else: ?>
                            <div class="avatar-inner-circle avatar-inner-circle--empty"></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="about" data-aos="fade-up">
        <div class="container">
            <h2 class="section-title">About Me</h2>
            <p class="section-subtitle">Career focus, summary, and academic highlights</p>
            
            <div class="about-grid">
                <div class="about-card" data-aos="fade-up">
                    <div class="about-card-icon"><i class="fa-solid fa-user-tie"></i></div>
                    <h3>Professional Summary</h3>
                    <p>MCA student with core knowledge of PHP, MySQL, WordPress, and software development. Possesses strong communication, analytical problem-solving, and team collaboration skills. Combines technical capability with a focus on business value to construct reliable web portals and client solutions.</p>
                </div>

                <div class="about-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="about-card-icon"><i class="fa-solid fa-bullseye"></i></div>
                    <h3>Career Objective</h3>
                    <p>To leverage my academic foundations in computer applications and hands-on web development experience to secure an entry-level developer position. Committed to bringing high dedication, continuous learning, and clean coding practices to an engineering team.</p>
                </div>

                <div class="about-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="about-card-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                    <h3>Education Highlights</h3>
                    <p>Currently pursuing a Master of Computer Applications (MCA) at R K University with a strong academic standing. Completed Bachelor of Computer Applications (BCA) with 77% from Saurashtra University, displaying consistent commitment to technical excellence.</p>
                </div>

            </div>

        </div>
    </section>

    <!-- Projects Section -->
    <section id="projects" class="projects" data-aos="fade-up">
        <div class="container">
            <h2 class="section-title">Featured Projects</h2>
            <p class="section-subtitle">Software and web portals built during my studies and project work</p>

            <div class="projects-grid">
                <?php if (empty($projects)): ?>
                    <p style="text-align: center; grid-column: 1/-1; color: var(--text-muted);">No projects added yet.</p>
                <?php else: ?>
                    <?php foreach ($projects as $project): ?>
                        <?php
                            $images = $projectImages[$project['id']] ?? [];
                            if (!empty($project['image_path']) && !in_array($project['image_path'], $images, true)) {
                                array_unshift($images, $project['image_path']);
                            }
                        ?>
                        <div class="project-card" data-aos="fade-up">
                            <div class="project-media">
                                <?php if (!empty($images) && fileExistsSafe($images[0])): ?>
                                    <img src="<?= htmlspecialchars(resolveAssetPath($images[0]), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?>" class="project-img" loading="lazy">
                                <?php else: ?>
                                    <div class="project-placeholder">
                                        <i class="fa-solid fa-code"></i>
                                        <span>Preview Available in Details</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="project-info">
                                <span class="project-category">

                                </span>
                                <h3 class="project-title"><?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="project-desc"><?= htmlspecialchars($project['description'], ENT_QUOTES, 'UTF-8') ?></p>
                                <a class="project-link" href="<?= htmlspecialchars(rtrim(BASE_PATH, '/') . '/user/project.php?id=' . (int)$project['id'], ENT_QUOTES, 'UTF-8') ?>">View Details <span>→</span></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Education Section -->
    <section id="education" class="education" data-aos="fade-up">
        <div class="container">
            <h2 class="section-title">Education</h2>
            <p class="section-subtitle">Academic timeline and outcomes</p>

            <div class="education-timeline">
                <?php foreach ($educationItems as $index => $education): ?>
                    <article class="timeline-card<?= $index % 2 ? ' timeline-card--alt' : '' ?>">
                        <div class="timeline-card-marker"></div>
                        <div class="timeline-card-content">
                            <span class="timeline-card-period"><?= htmlspecialchars($education['period'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h3><?= htmlspecialchars($education['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="timeline-card-institution"><?= htmlspecialchars($education['institution'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="timeline-card-detail"><?= htmlspecialchars($education['details'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if (!empty($education['details_secondary'])): ?>
                                <p class="timeline-card-detail timeline-card-detail--secondary"><?= htmlspecialchars($education['details_secondary'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Resume Section -->
    <section id="resume" class="resume" data-aos="fade-up">
        <div class="container resume-panel">
            <div class="resume-card">
                <div>
                    <span class="resume-status"><?= htmlspecialchars($resumeProfileLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    <h2 class="resume-title">Mayuri Zala</h2>
                    <div class="resume-role-tags">
                        <span>Web Developer</span>
                        <span>Business Development Executive (BDE)</span>
                        <span>MCA Student</span>
                    </div>
                    <p class="resume-location"><?= htmlspecialchars($resumeLocation, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="resume-actions">
                    <?php if (!empty($profile['resume_path']) && fileExistsSafe($profile['resume_path'])): ?>
                        <a href="<?= htmlspecialchars(resolveAssetPath($profile['resume_path']), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-view-resume"><i class="fa-solid fa-eye"></i> View Resume</a>
                    <?php else: ?>
                        <a href="#contact" class="btn btn-primary"><i class="fa-solid fa-envelope"></i> Contact for Resume</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Skills Section -->
    <section id="skills" class="skills" data-aos="fade-up">
        <div class="container">
            <h2 class="section-title">Skills & Expertise</h2>
            <p class="section-subtitle">Core technologies and tools relevant to my web development profile</p>

            <div class="skills-grid">
                <?php foreach ($skillsData as $categoryLabel => $skillLabels): ?>
                    <div class="skill-category-card">
                        <h3 class="skill-category-title"><?= htmlspecialchars($categoryLabel, ENT_QUOTES, 'UTF-8') ?></h3>
                        <div class="skill-badges-container">
                            <?php foreach ($skillLabels as $skillLabel): ?>
                                <?php $skillIcon = getSkillIcon($skillLabel); ?>
                                <span class="skill-badge-card">
                                    <span class="skill-badge-icon"><i class="<?= htmlspecialchars($skillIcon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i></span>
                                    <span class="skill-badge-name"><?= htmlspecialchars($skillLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Certificates Section -->
    <section id="certificates" class="certificates" data-aos="fade-up">
        <div class="container">
            <h2 class="section-title">Certifications</h2>
            <p class="section-subtitle">Credentials and achievements earned through professional training and events.</p>

            <div class="cert-grid">
                <?php if (!empty($certificates)): ?>
                    <?php foreach ($certificates as $cert): ?>
                        <div class="cert-card" data-aos="fade-up">
                            <div class="cert-preview" aria-hidden="true">
                                <i class="fa-solid fa-certificate"></i>
                            </div>
                            <div class="cert-card-badge"><i class="fa-solid fa-award"></i></div>
                            <h3 class="cert-title"><?= htmlspecialchars($cert['title'] ?? 'Certification', ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="cert-issuer"><?= htmlspecialchars($cert['issuer'] ?? 'Issuer', ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if (!empty($cert['description'])): ?>
                                <p class="cert-description"><?= htmlspecialchars($cert['description'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                            <?php if (!empty($cert['issue_date'])): ?>
                                <span class="cert-date"><?= htmlspecialchars(date('M Y', strtotime($cert['issue_date'])), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="cert-card" data-aos="fade-up">
                        <div class="cert-preview" aria-hidden="true">
                            <i class="fa-solid fa-certificate"></i>
                        </div>
                        <div class="cert-card-badge"><i class="fa-solid fa-award"></i></div>
                        <h3 class="cert-title">Soft Skills Training Certificate</h3>
                        <p class="cert-issuer">Issued by: University / Training Department</p>
                        <p class="cert-description">Completed professional soft skills training covering communication, teamwork, leadership, time management, and workplace etiquette.</p>
                        <span class="cert-date">May 2026</span>
                    </div>
                    <div class="cert-card" data-aos="fade-up">
                        <div class="cert-preview" aria-hidden="true">
                            <i class="fa-solid fa-certificate"></i>
                        </div>
                        <div class="cert-card-badge"><i class="fa-solid fa-award"></i></div>
                        <h3 class="cert-title">24-Hour CodeMind AI Hackathon</h3>
                        <p class="cert-issuer">Organized by: CodeMind</p>
                        <p class="cert-description">Participated in an intensive 24-hour AI-focused hackathon, collaborating on real-world problem statements and building AI-driven solutions under time constraints.</p>
                        <span class="cert-date">March 2026</span>
                    </div>
                    <div class="cert-card" data-aos="fade-up">
                        <div class="cert-preview" aria-hidden="true">
                            <i class="fa-solid fa-certificate"></i>
                        </div>
                        <div class="cert-card-badge"><i class="fa-solid fa-award"></i></div>
                        <h3 class="cert-title">AI Build-a-thon</h3>
                        <p class="cert-issuer">Organized by: AI Build-a-thon Committee</p>
                        <p class="cert-description">Participated in an AI Build-a-thon event, working on innovative artificial intelligence projects and exploring emerging AI technologies and tools.</p>
                        <span class="cert-date">February 2026</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact" data-aos="fade-up">
        <div class="container">
            <h2 class="section-title">Get In Touch</h2>
            <p class="section-subtitle">Reach out through any of these professional channels or send a message directly</p>

            <div class="contact-grid">
                <div class="contact-left">
                    <div class="contact-card email-card" data-aos="fade-right">
                        <div class="email-card-icon" aria-hidden="true">✉️</div>
                        <span class="contact-card-title">Email</span>
                        <a href="mailto:<?= htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') ?>" class="email-card-value">
                            <?= htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <!-- <button type="button" class="copy-email-btn" onclick="copyEmail()" aria-label="Copy email address">
                            <span class="copy-email-btn-icon">📋</span>
                            <span class="copy-email-btn-label">Copy Email</span>
                        </button> -->
                    </div>

                    <script>
                    function fallbackCopy(text) {
                        const textArea = document.createElement('textarea');
                        textArea.value = text;
                        textArea.setAttribute('readonly', '');
                        textArea.style.position = 'fixed';
                        textArea.style.left = '-9999px';
                        document.body.appendChild(textArea);
                        textArea.select();
                        try {
                            document.execCommand('copy');
                        } catch (err) {
                            console.error('Copy failed', err);
                        }
                        document.body.removeChild(textArea);
                    }

                    function copyEmail() {
                        const email = <?= json_encode($contactEmail, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
                        const button = document.querySelector('.copy-email-btn');
                        if (!button) {
                            return;
                        }

                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(email).then(() => {
                                button.classList.add('is-copied');
                                const label = button.querySelector('.copy-email-btn-label');
                                if (label) {
                                    label.textContent = '✅ Copied!';
                                }
                                setTimeout(() => {
                                    button.classList.remove('is-copied');
                                    if (label) {
                                        label.textContent = 'Copy Email';
                                    }
                                }, 2000);
                            }).catch(() => {
                                fallbackCopy(email);
                                button.classList.add('is-copied');
                                const label = button.querySelector('.copy-email-btn-label');
                                if (label) {
                                    label.textContent = '✅ Copied!';
                                }
                                setTimeout(() => {
                                    button.classList.remove('is-copied');
                                    if (label) {
                                        label.textContent = 'Copy Email';
                                    }
                                }, 2000);
                            });
                        } else {
                            fallbackCopy(email);
                            button.classList.add('is-copied');
                            const label = button.querySelector('.copy-email-btn-label');
                            if (label) {
                                label.textContent = '✅ Copied!';
                            }
                            setTimeout(() => {
                                button.classList.remove('is-copied');
                                if (label) {
                                    label.textContent = 'Copy Email';
                                }
                            }, 2000);
                        }
                    }
                    </script>

                    
                    <?php if (!empty($settings['linkedin_url'])): ?>
                        <div class="contact-card" data-aos="fade-right" data-aos-delay="200">
                            <i class="fa-brands fa-linkedin-in contact-card-icon" aria-hidden="true"></i>
                            <span class="contact-card-title">LinkedIn</span>
                            <a href="<?= htmlspecialchars(safeUrl($settings['linkedin_url']), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="contact-card-link" aria-label="Connect on LinkedIn">Connect on LinkedIn</a>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($settings['github_url'])): ?>
                        <div class="contact-card" data-aos="fade-right" data-aos-delay="300">
                            <i class="fa-brands fa-github contact-card-icon" aria-hidden="true"></i>
                            <span class="contact-card-title">GitHub</span>
                            <a href="<?= htmlspecialchars(safeUrl($settings['github_url']), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="contact-card-link" aria-label="Follow on GitHub">Follow on GitHub</a>
                        </div>
                    <?php endif; ?>

                    
                </div>

                    <form id="contactForm" class="contact-form" action="<?= htmlspecialchars(rtrim(BASE_PATH, '/') . '/index.php', ENT_QUOTES, 'UTF-8') ?>" method="POST" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="contact_form" value="1">

                    <div id="contactStatus" class="contact-form-message<?= empty($contactSuccess) && empty($contactError) ? ' contact-form-hidden' : '' ?><?= !empty($contactSuccess) ? ' contact-form-success' : '' ?><?= !empty($contactError) ? ' contact-form-error' : '' ?>" role="status" aria-live="polite">
                        <?= htmlspecialchars($contactSuccess ?? $contactError ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <div class="form-card">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" class="form-input" value="<?= htmlspecialchars($contactForm['name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Enter your name" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" class="form-input" value="<?= htmlspecialchars($contactForm['email'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Enter your email" required>
                        </div>
                        <div class="form-group">
                            <label for="message">Message</label>
                            <textarea id="message" name="message" rows="6" class="form-textarea" placeholder="Tell me about your project or opportunity" required><?= htmlspecialchars($contactForm['message'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary form-submit">Send Message</button>
                        <div class="form-loading" id="contactLoading" aria-hidden="true">
                            <div class="spinner"></div>
                            <span>Sending message...</span>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-socials">
                <?php if (!empty($settings['linkedin_url'])): ?>
                    <a href="<?= htmlspecialchars(safeUrl($settings['linkedin_url']), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="footer-social-link" aria-label="LinkedIn profile"><i class="fa-brands fa-linkedin-in"></i></a>
                <?php endif; ?>
                <?php if (!empty($settings['github_url'])): ?>
                    <a href="<?= htmlspecialchars(safeUrl($settings['github_url']), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="footer-social-link" aria-label="GitHub profile"><i class="fa-brands fa-github"></i></a>
                <?php endif; ?>
            </div>
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($profile['name'] ?? 'Mayuri Zala', ENT_QUOTES, 'UTF-8') ?>. All rights reserved.</p>
        </div>
    </footer>

    <!-- Card Lightbox Modal -->
    <div class="lightbox-backdrop" id="cardLightbox" aria-hidden="true">
        <div class="lightbox-content">
            <button type="button" class="lightbox-close" id="cardLightboxClose" aria-label="Close image viewer">&times;</button>
            <img src="" alt="Project screenshot enlarged" id="cardLightboxImage">
            <div style="margin-top:12px; display:flex; gap:8px; justify-content:center;">
                <a href="#" id="cardOpenDetails" class="btn btn-primary">Open Details</a>
                <button type="button" id="cardPrev" class="btn btn-secondary" aria-label="Previous">Prev</button>
                <button type="button" id="cardNext" class="btn btn-secondary" aria-label="Next">Next</button>
            </div>
        </div>
    </div>

    <!-- Scroll-to-Top Button -->
    <button id="scrollTopBtn" class="scroll-to-top-btn" aria-label="Scroll to top" type="button">
        <i class="fa-solid fa-arrow-up"></i>
    </button>

    <!-- Deferred Custom Interactions JavaScript -->
    <script src="https://unpkg.com/aos@next/dist/aos.js" defer></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.AOS) {
            AOS.init({
                duration: 800,
                easing: 'ease-in-out-cubic',
                once: true,
                offset: 120
            });
        }
    });
    </script>
    <script src="<?= rtrim(BASE_PATH, '/') ?>/user/script.js" defer></script>
</body>
</html>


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
 * Resolves path so it functions in subdirectories relative to the user/ directory
 */
function resolveAssetPath(?string $path): string {
    if (empty($path)) {
        return '';
    }
    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }
    if (strpos($path, '/uploads/') === 0) {
        return '..' . $path;
    }
    if (strpos($path, 'uploads/') === 0) {
        return '../' . $path;
    }
    return $path;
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
    
    // Resolve relative path to root folder C:\xampp\htdocs\mywebsite
    $cleanPath = ltrim($webPath, '/');
    $baseDir = dirname(__DIR__); 
    
    $parsedUrl = parse_url($cleanPath, PHP_URL_PATH);
    if ($parsedUrl === false || $parsedUrl === null) {
        return false;
    }
    
    $realFilePath = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $parsedUrl);
    return file_exists($realFilePath) && is_file($realFilePath);
}

$dbError = null;
$contactSuccess = null;
$contactError = null;
$contactForm = [
    'name' => '',
    'email' => '',
    'message' => '',
];

try {
    $db = getDBConnection();
    ensureProjectImagesTable($db);

    // 1. Fetch Profile Data (About, Education, Internship, Resume)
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

                if (function_exists('mail')) {
                    @mail($recipientEmail, $subject, $messageBody, implode("\r\n", $headers));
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
        'about_text' => 'I am a passionate Web Developer and Front-End Developer currently pursuing my MCA at R K University. I am currently working as an intern at GrowPioneer, where I build robust and elegant web applications.',
        'education' => "BCA (2022 - 2025) - Saurashtra University (77%)\nMCA (2025 - 2027) - R K University",
        'internship' => 'Current 3-month Internship at GrowPioneer focusing on real-world client websites, business development, and frontend interfaces.',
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
            'image_path' => '/uploads/projects/suggestion_box.jpg',
            'link' => 'https://github.com/Mayurizala25',
            'technologies' => 'Flutter, Dart, Firebase, Material 3'
        ],
        [
            'id' => 2,
            'title' => 'HastkalaHub',
            'description' => 'A modern React-based platform showcasing handicraft items by local artisans to bring local treasures to global markets.',
            'image_path' => '/uploads/projects/hastkalahub.jpg',
            'link' => 'https://github.com/Mayurizala25',
            'technologies' => 'React, JavaScript, HTML5, CSS3, Tailwind CSS'
        ],
        [
            'id' => 3,
            'title' => 'Plant Nursery Website',
            'description' => 'A clean, responsive web application for browsing indoor/outdoor plants, managing seasonal care guides, and placing orders.',
            'image_path' => '/uploads/projects/plant_nursery.jpg',
            'link' => 'https://github.com/Mayurizala25',
            'technologies' => 'PHP, MySQL, HTML5, CSS3, JavaScript'
        ],
        [
            'id' => 4,
            'title' => 'Admin Dashboard CMS',
            'description' => 'A robust PHP & MySQL based backend administrative portal to manage website contents, upload media, and review contact messages.',
            'image_path' => '/uploads/projects/admin_dashboard.jpg',
            'link' => 'https://github.com/Mayurizala25',
            'technologies' => 'PHP, MySQL, Bootstrap, Chart.js'
        ],
        [
            'id' => 5,
            'title' => 'Portfolio CMS',
            'description' => 'A premium, dynamic portfolio platform with custom page customization, settings management, and SEO metadata control.',
            'image_path' => '/uploads/projects/portfolio_cms.jpg',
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
$resumeSummary = 'MCA student with basic knowledge of PHP, MySQL, WordPress, and software development. Strong communication, problem-solving, and teamwork skills with interest in both technical development and client support. Eager to learn, grow professionally, and contribute to organizational success through dedication and continuous improvement.';
$resumeProfileLabel = 'MCA Student';
$resumeLocation = 'Rajkot, Gujarat, India';
$resumeRole = 'Business Development Executive (BDE)';

// Make the resume PDF available from the project folder if the uploaded resume is missing
if (empty($profile['resume_path'])) {
    $fallbackResume = '/uploads/mayuri_zala_resume.pdf';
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

// Determine skills structure
if (!empty($groupedSkills)) {
    $skillsData = [];
    foreach ($groupedSkills as $category => $items) {
        $skillsData[$category] = [];
        foreach ($items as $item) {
            $skillsData[$category][] = [
                'label' => $item['name'],
                'level' => $item['proficiency'] >= 90 ? 'Advanced' : ($item['proficiency'] >= 75 ? 'Intermediate' : 'Basic'),
                'percent' => $item['proficiency']
            ];
        }
    }
} else {
    $skillsData = [
        'Technical Skills' => [
            ['label' => 'PHP', 'level' => 'Intermediate', 'percent' => 80],
            ['label' => 'MySQL', 'level' => 'Intermediate', 'percent' => 80],
            ['label' => 'HTML', 'level' => 'Advanced', 'percent' => 95],
            ['label' => 'CSS', 'level' => 'Advanced', 'percent' => 90],
            ['label' => 'JavaScript', 'level' => 'Intermediate', 'percent' => 85],
            ['label' => 'WordPress', 'level' => 'Intermediate', 'percent' => 80],
            ['label' => 'SQL', 'level' => 'Intermediate', 'percent' => 80],
        ],
        'Professional Skills' => [
            ['label' => 'Communication', 'level' => 'Advanced', 'percent' => 95],
            ['label' => 'Problem Solving', 'level' => 'Advanced', 'percent' => 90],
            ['label' => 'Team Collaboration', 'level' => 'Advanced', 'percent' => 90],
            ['label' => 'Adaptability', 'level' => 'Intermediate', 'percent' => 85],
            ['label' => 'Lead Generation', 'level' => 'Intermediate', 'percent' => 80],
        ],
        'Languages' => [
            ['label' => 'English', 'level' => 'Intermediate', 'percent' => 90],
            ['label' => 'Hindi', 'level' => 'Advanced', 'percent' => 95],
            ['label' => 'Gujarati', 'level' => 'Native', 'percent' => 100],
        ],
    ];
}

$resumeCertificates = ['Soft Skills Training Certificate', '24-Hour CodeMind AI Hackathon Participation', 'AI Build-a-thon Participation'];
$internshipCompany = 'GrowPioneer';
$internshipRole = 'Business Development Executive (BDE)';
$internshipDuration = 'Currently doing a 3-month internship (Ongoing)';
$internshipFocusAreas = ['Client Communication', 'Lead Generation', 'Business Development', 'Requirement Gathering', 'Working on Real Projects'];

// Get SEO config
$seoTitle = $settings['seo_title'] ?? 'Mayuri Zala | Portfolio';
$seoDescription = $settings['seo_description'] ?? 'Web Developer Portfolio';
$seoKeywords = $settings['seo_keywords'] ?? 'Mayuri Zala, Web Developer, Portfolio';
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
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
</head>
<body>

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
                <li><a href="#internship" class="nav-link">Internship</a></li>
                <li><a href="#projects" class="nav-link">Projects</a></li>
                <li><a href="#certificates" class="nav-link">Certificates</a></li>
                <li><a href="#contact" class="nav-link">Contact</a></li>
                <?php if (isAdminLoggedIn()): ?>
                    <li><a href="../admin/dashboard.php" class="nav-link admin-link" aria-label="Access Admin Panel"><i class="fa-solid fa-gauge"></i> Admin</a></li>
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
                    <a href="#contact" class="btn btn-outline" aria-label="Contact Me">
                        <i class="fa-solid fa-envelope"></i> Contact Me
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
                        <div class="avatar-inner-circle">
                            <svg viewBox="0 0 100 100" class="hero-avatar-svg" aria-label="Developer Graphic">
                                <defs>
                                    <linearGradient id="avatarGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#0B2E4F" />
                                        <stop offset="100%" stop-color="#164274" />
                                    </linearGradient>
                                    <linearGradient id="backGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#FFFFFF" />
                                        <stop offset="100%" stop-color="#F0F4F9" />
                                    </linearGradient>
                                </defs>
                                <circle cx="50" cy="50" r="48" fill="url(#backGrad)" stroke="#0B2E4F" stroke-width="2"/>
                                <circle cx="50" cy="38" r="16" fill="url(#avatarGrad)" />
                                <path d="M24 78 C 24 60, 76 60, 76 78 Z" fill="url(#avatarGrad)" />
                                <path d="M40 46 L43 54 L57 54 L60 46" fill="none" stroke="#0B2E4F" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>
                    </div>
                    <div class="hero-panel-badge">
                        <i class="fa-solid fa-code"></i>
                        <span>Web Developer</span>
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
                    <p>To leverage my academic foundations in computer applications and hands-on web development experience to secure an entry-level developer position or internship. Committed to bringing high dedication, continuous learning, and clean coding practices to an engineering team.</p>
                </div>

                <div class="about-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="about-card-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                    <h3>Education Highlights</h3>
                    <p>Currently pursuing a Master of Computer Applications (MCA) at R K University with a strong academic standing. Completed Bachelor of Computer Applications (BCA) with 77% from Saurashtra University, displaying consistent commitment to technical excellence.</p>
                </div>

                <div class="about-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="about-card-icon"><i class="fa-solid fa-briefcase"></i></div>
                    <h3>Internship Overview</h3>
                    <p>Currently undergoing an internship at GrowPioneer as a Business Development Executive (BDE) and Web Developer. Gaining valuable expertise in client requirement gathering, lead generation, communication, and contributing to real production codebases.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Projects Section -->
    <section id="projects" class="projects" data-aos="fade-up">
        <div class="container">
            <h2 class="section-title">Featured Projects</h2>
            <p class="section-subtitle">Software and web portals built during my studies and internship</p>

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
                                    <?= htmlspecialchars(!empty($project['category']) ? $project['category'] : (!empty($project['project_type']) ? $project['project_type'] : 'Web Project'), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <h3 class="project-title"><?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="project-desc"><?= htmlspecialchars($project['description'], ENT_QUOTES, 'UTF-8') ?></p>
                                <a class="project-link" href="project.php?id=<?= (int)$project['id'] ?>">View Details <span>→</span></a>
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

    <!-- Internship Section -->
    <section id="internship" class="internship" data-aos="fade-up">
        <div class="container">
            <h2 class="section-title">Internship Experience</h2>
            <p class="section-subtitle">Real-world training and development accomplishments</p>

            <div class="internship-grid">
                <div class="internship-card" data-aos="fade-up">
                    <div class="internship-header">
                        <div>
                            <h3><?= htmlspecialchars($internshipRole, ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="internship-company"><?= htmlspecialchars($internshipCompany, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <a href="https://growpioneer.com/" target="_blank" rel="noopener" class="company-link"><i class="fa-solid fa-arrow-up-right-from-square"></i> GrowPioneer Website</a>
                    </div>
                    <p class="internship-duration"><strong>Duration:</strong> <?= htmlspecialchars($internshipDuration, ENT_QUOTES, 'UTF-8') ?></p>
                    
                    <h4 style="margin-top: 20px; margin-bottom: 12px; color: var(--primary);">Responsibilities & Focus Areas</h4>
                    <ul class="internship-focus-list">
                        <?php foreach ($internshipFocusAreas as $focus): ?>
                            <li><i class="fa-solid fa-circle-check" style="color: var(--primary); margin-right: 8px;"></i> <?= htmlspecialchars($focus, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Skills Section -->
    <section id="skills" class="skills" data-aos="fade-up">
        <div class="container">
            <h2 class="section-title">Skills & Expertise</h2>
            <p class="section-subtitle">Technical capabilities, professional strengths, and languages</p>

            <div class="skills-grid">
                <?php foreach ($skillsData as $category => $items): ?>
                    <div class="skill-category-card" data-aos="fade-up">
                        <h3>
                            <?php 
                            if (strpos(strtolower($category), 'tech') !== false) {
                                echo '<i class="fa-solid fa-code"></i> ';
                            } elseif (strpos(strtolower($category), 'prof') !== false || strpos(strtolower($category), 'soft') !== false) {
                                echo '<i class="fa-solid fa-user-gear"></i> ';
                            } else {
                                echo '<i class="fa-solid fa-language"></i> ';
                            }
                            echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8');
                            ?>
                        </h3>
                        <div class="skill-badges-container">
                            <?php foreach ($items as $skill): ?>
                                <span class="skill-badge-card">
                                    <span class="skill-badge-name"><?= htmlspecialchars($skill['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if (!empty($skill['level'])): ?>
                                        <span class="skill-badge-level"><?= htmlspecialchars($skill['level'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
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
                        <div class="cert-card-badge"><i class="fa-solid fa-award"></i></div>
                        <h3 class="cert-title">Soft Skills Training Certificate</h3>
                        <p class="cert-issuer">Issued by: University / Training Department</p>
                        <p class="cert-description">Completed professional soft skills training covering communication, teamwork, leadership, time management, and workplace etiquette.</p>
                        <span class="cert-date">May 2026</span>
                    </div>
                    <div class="cert-card" data-aos="fade-up">
                        <div class="cert-card-badge"><i class="fa-solid fa-award"></i></div>
                        <h3 class="cert-title">24-Hour CodeMind AI Hackathon</h3>
                        <p class="cert-issuer">Organized by: CodeMind</p>
                        <p class="cert-description">Participated in an intensive 24-hour AI-focused hackathon, collaborating on real-world problem statements and building AI-driven solutions under time constraints.</p>
                        <span class="cert-date">March 2026</span>
                    </div>
                    <div class="cert-card" data-aos="fade-up">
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
                        const email = '<?= htmlspecialchars($contactEmail, ENT_QUOTES, 'JS') ?>';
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

                <form id="contactForm" class="contact-form" action="#contact" method="POST" novalidate>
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
    <script src="script.js" defer></script>
</body>
</html>

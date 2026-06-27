<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

$db = getDBConnection();
ensureProjectImagesTable($db);

$projectId = (int)($_GET['id'] ?? 0);
if ($projectId <= 0) {
    header('Location: index.php');
    exit;
}

$projectStmt = $db->prepare('SELECT * FROM projects WHERE id = :id LIMIT 1');
$projectStmt->execute(['id' => $projectId]);
$project = $projectStmt->fetch();
if (!$project) {
    header('Location: index.php');
    exit;
}

$imagesStmt = $db->prepare('SELECT image_path FROM project_images WHERE project_id = :project_id ORDER BY id ASC');
$imagesStmt->execute(['project_id' => $projectId]);
$projectImages = $imagesStmt->fetchAll(PDO::FETCH_COLUMN);

if (!empty($project['image_path']) && !in_array($project['image_path'], $projectImages, true)) {
    array_unshift($projectImages, $project['image_path']);
}

if (empty($projectImages) && !empty($project['image_path'])) {
    $projectImages[] = $project['image_path'];
}

$projectTitle = htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8');
$projectDescription = htmlspecialchars($project['description'], ENT_QUOTES, 'UTF-8');
$projectLink = htmlspecialchars((function (?string $url): string {
    if (empty($url)) {
        return '#';
    }
    $url = trim($url);
    if (preg_match('/^(https?:\/\/|mailto:|tel:|\/|#)/i', $url)) {
        return $url;
    }
    if (preg_match('/^[a-z0-9]+([\-\.]{1}[a-z0-9]+)*\.[a-z]{2,5}(:[0-9]{1,5})?(\/.*)?$/i', $url)) {
        return 'https://' . $url;
    }
    return '#';
})($project['link']), ENT_QUOTES, 'UTF-8');

$projectTech = '';
if (!empty($project['technologies'])) {
    $projectTech = htmlspecialchars($project['technologies'], ENT_QUOTES, 'UTF-8');
} elseif (!empty($project['tech_stack'])) {
    $projectTech = htmlspecialchars($project['tech_stack'], ENT_QUOTES, 'UTF-8');
}

$projectCategory = 'Web Development';
if (!empty($project['category'])) {
    $projectCategory = $project['category'];
} elseif (!empty($project['project_type'])) {
    $projectCategory = $project['project_type'];
} elseif (!empty($project['type'])) {
    $projectCategory = $project['type'];
}
$projectCategory = htmlspecialchars($projectCategory, ENT_QUOTES, 'UTF-8');

$projectTagline = 'A polished digital experience built for clarity, speed, and modern brand presence.';
if (!empty($project['tagline'])) {
    $projectTagline = $project['tagline'];
} elseif (!empty($project['subtitle'])) {
    $projectTagline = $project['subtitle'];
} elseif (!empty($project['summary'])) {
    $projectTagline = $project['summary'];
}
$projectTagline = htmlspecialchars($projectTagline, ENT_QUOTES, 'UTF-8');

$projectDate = '';
if (!empty($project['project_date'])) {
    $projectDate = $project['project_date'];
} elseif (!empty($project['date'])) {
    $projectDate = $project['date'];
} elseif (!empty($project['created_at'])) {
    $projectDate = date('M Y', strtotime($project['created_at']));
}
$projectDate = htmlspecialchars($projectDate, ENT_QUOTES, 'UTF-8');

$projectRole = '';
if (!empty($project['role'])) {
    $projectRole = $project['role'];
} elseif (!empty($project['my_role'])) {
    $projectRole = $project['my_role'];
}
$projectRole = htmlspecialchars($projectRole, ENT_QUOTES, 'UTF-8');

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

function fileExistsSafe(?string $webPath): bool {
    if (empty($webPath)) {
        return false;
    }
    if (preg_match('/^https?:\/\//i', $webPath)) {
        return true;
    }
    $cleanPath = ltrim($webPath, '/');
    $baseDir = dirname(__DIR__);
    $parsedUrl = parse_url($cleanPath, PHP_URL_PATH);
    if ($parsedUrl === false || $parsedUrl === null) {
        return false;
    }
    $realFilePath = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $parsedUrl);
    return file_exists($realFilePath) && is_file($realFilePath);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $projectTitle ?> | Project Details</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #12395B;
            --primary-light: #EEF4F9;
            --text: #1E293B;
            --text-muted: #64748B;
            --border: #E5E7EB;
            --bg: #FFFFFF;
            --card-bg: #F8FAFC;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            color: var(--text);
            background: var(--bg);
            line-height: 1.6;
        }

        a { color: inherit; text-decoration: none; }
        img { max-width: 100%; display: block; }
        button { font: inherit; }

        .case-study-page {
            background: var(--bg);
        }

        .container {
            width: min(1200px, calc(100% - 32px));
            margin: 0 auto;
        }

        .hero-section {
            padding: 80px 0;
            position: relative;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 48px;
            align-items: center;
        }

        .hero-copy {
            animation: fadeUp 0.8s ease both;
        }

        .case-study-badge {
            display: inline-flex;
            align-items: center;
            padding: 8px 14px;
            border-radius: 999px;
            background: var(--primary-light);
            color: var(--primary);
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            margin-bottom: 18px;
        }

        .hero-title {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(2.2rem, 5vw, 3.5rem);
            line-height: 1.05;
            margin: 0 0 14px;
            color: var(--text);
            font-weight: 700;
        }

        .hero-tagline {
            font-size: 1.125rem;
            color: var(--text-muted);
            margin: 0 0 16px;
            line-height: 1.7;
        }

        .hero-description {
            font-size: 1rem;
            color: var(--text);
            line-height: 1.8;
            margin: 0 0 24px;
        }

        .tech-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 24px;
        }

        .tech-chip {
            display: inline-flex;
            align-items: center;
            padding: 8px 14px;
            border-radius: 999px;
            border: 1px solid var(--primary);
            color: var(--primary);
            font-size: 0.92rem;
            font-weight: 600;
            transition: all 0.25s ease;
        }

        .tech-chip:hover {
            background: var(--primary);
            color: #fff;
            transform: translateY(-2px);
        }

        .meta-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 28px;
        }

        .meta-pill {
            min-width: 180px;
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: var(--card-bg);
        }

        .meta-label {
            display: block;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            color: var(--text-muted);
            margin-bottom: 4px;
        }

        .meta-value {
            font-weight: 700;
            color: var(--text);
        }

        .action-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            min-width: 140px;
            padding: 0 18px;
            border-radius: 12px;
            border: 1px solid var(--primary);
            font-weight: 600;
            transition: transform 0.25s ease, box-shadow 0.25s ease, background 0.25s ease, color 0.25s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(18, 57, 91, 0.2);
        }

        .btn-primary {
            background: var(--primary);
            color: #fff;
        }

        .btn-secondary {
            background: transparent;
            color: var(--primary);
        }

        .hero-visual {
            position: relative;
            animation: fadeUp 0.9s ease both, floatCard 4.5s ease-in-out infinite 1s;
        }

        .hero-image {
            width: 100%;
            max-width: 560px;
            margin-left: auto;
            border-radius: 20px;
            object-fit: cover;
            aspect-ratio: 4 / 3;
            box-shadow: 0 20px 60px rgba(18, 57, 91, 0.15);
        }

        .hero-empty {
            max-width: 560px;
            margin-left: auto;
            padding: 44px;
            border-radius: 20px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            text-align: center;
            color: var(--text-muted);
        }

        .section-shell {
            padding: 80px 0;
        }

        .gallery-card,
        .about-card,
        .tech-card,
        .feature-card,
        .info-card {
            animation: fadeUp 0.8s ease both;
        }

        .gallery-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 24px;
            animation-delay: 0.12s;
        }

        .gallery-stage {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 9;
            border-radius: 16px;
            overflow: hidden;
            background: #fff;
        }

        .gallery-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.35s ease, visibility 0.35s ease;
        }

        .gallery-slide.is-active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        .gallery-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .thumb-row {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            padding-top: 16px;
            scrollbar-width: none;
        }

        .thumb-row::-webkit-scrollbar {
            display: none;
        }

        .gallery-thumb {
            width: 100px;
            height: 70px;
            flex: 0 0 auto;
            padding: 0;
            border: 2px solid transparent;
            border-radius: 10px;
            overflow: hidden;
            background: transparent;
            cursor: pointer;
            transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        }

        .gallery-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .gallery-thumb:hover,
        .gallery-thumb.is-active {
            border-color: var(--primary);
            transform: scale(1.07);
            box-shadow: 0 8px 18px rgba(18, 57, 91, 0.15);
        }

        .about-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 32px;
            animation-delay: 0.2s;
        }

        .about-card h2 {
            font-size: 1.625rem;
            margin: 0 0 14px;
            font-weight: 600;
        }

        .about-card p {
            margin: 0;
            font-size: 1.0625rem;
            line-height: 1.9;
            color: var(--text);
        }

        .tech-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 32px;
            animation-delay: 0.28s;
        }

        .section-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            gap: 16px;
        }

        .section-title h3 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
        }

        .tech-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .tech-badge {
            display: inline-flex;
            align-items: center;
            padding: 10px 14px;
            border-radius: 999px;
            border: 1px solid var(--primary);
            color: var(--primary);
            font-size: 0.95rem;
            font-weight: 600;
            background: transparent;
            transition: all 0.25s ease;
        }

        .tech-badge:hover {
            background: var(--primary);
            color: #fff;
            transform: translateY(-2px);
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 28px;
        }

        .feature-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 28px;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
            animation-delay: 0.36s;
        }

        .feature-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(18, 57, 91, 0.10);
            border-color: var(--primary);
        }

        .feature-card h4 {
            margin: 0 0 8px;
            font-size: 1.05rem;
            font-weight: 700;
        }

        .feature-card p {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.96rem;
            line-height: 1.7;
        }

        .feature-icon {
            display: inline-flex;
            width: 42px;
            height: 42px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--primary-light);
            color: var(--primary);
            font-size: 1rem;
            margin-bottom: 14px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
        }

        .info-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 24px 20px;
            text-align: center;
            transition: border-color 0.25s ease, transform 0.25s ease;
            animation-delay: 0.44s;
        }

        .info-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .info-icon {
            display: inline-flex;
            width: 44px;
            height: 44px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--primary-light);
            color: var(--primary);
            font-size: 1rem;
            margin-bottom: 12px;
        }

        .info-card strong {
            display: block;
            color: var(--text);
            font-size: 0.95rem;
            margin-bottom: 8px;
        }

        .info-card span {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .back-bar {
            display: flex;
            justify-content: center;
            margin-top: 32px;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(24px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes floatCard {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }

        @media (max-width: 900px) {
            .hero-grid {
                grid-template-columns: 1fr;
                gap: 32px;
            }

            .hero-image,
            .hero-empty {
                margin-left: 0;
            }
        }

        @media (max-width: 640px) {
            .hero-section,
            .section-shell {
                padding: 64px 0;
            }

            .gallery-card,
            .about-card,
            .tech-card,
            .feature-card,
            .info-card {
                padding: 24px;
                border-radius: 18px;
            }

            .action-row,
            .btn {
                width: 100%;
            }

            .btn {
                min-width: 0;
            }

            .meta-pill {
                min-width: 0;
                width: 100%;
            }

            .thumb-row {
                padding-bottom: 4px;
            }
        }
    </style>
</head>
<body>
    <main class="case-study-page">
        <section class="hero-section">
            <div class="container hero-grid">
                <div class="hero-copy">
                    <span class="case-study-badge"><?= $projectCategory ?></span>
                    <h1 class="hero-title"><?= $projectTitle ?></h1>
                    <p class="hero-tagline"><?= $projectTagline ?></p>
                    <p class="hero-description"><?= nl2br($projectDescription) ?></p>

                    <?php
                        $heroTechTags = [];
                        if (!empty($projectTech)) {
                            foreach (preg_split('/[,;|\n]+\s*/', $projectTech) as $tag) {
                                $tagValue = trim($tag);
                                if ($tagValue !== '') {
                                    $heroTechTags[] = $tagValue;
                                }
                            }
                        }
                    ?>
                    <?php if (!empty($heroTechTags)): ?>
                        <div class="tech-row">
                            <?php foreach ($heroTechTags as $techTag): ?>
                                <span class="tech-chip"><?= htmlspecialchars($techTag, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="meta-grid">
                        <div class="meta-pill">
                            <span class="meta-label">Date</span>
                            <span class="meta-value"><?= $projectDate ?: 'TBD' ?></span>
                        </div>
                        <div class="meta-pill">
                            <span class="meta-label">Role</span>
                            <span class="meta-value"><?= $projectRole ?: 'Lead Developer' ?></span>
                        </div>
                    </div>

                    <div class="action-row">
                        <a href="index.php" class="btn btn-secondary">Back</a>
                        <?php if (!empty($project['link'])): ?>
                            <a href="<?= $projectLink ?>" target="_blank" rel="noopener" class="btn btn-primary">
                                <?= strpos(strtolower($projectLink), 'github.com') !== false ? 'GitHub' : 'Live Demo' ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="hero-visual">
                    <?php if (!empty($projectImages)): ?>
                        <?php foreach ($projectImages as $index => $imagePath): ?>
                            <?php if (fileExistsSafe($imagePath)): ?>
                                <img src="<?= htmlspecialchars(resolveAssetPath($imagePath), ENT_QUOTES, 'UTF-8') ?>" alt="<?= $projectTitle ?> showcase" class="hero-image" loading="lazy">
                                <?php break; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="hero-empty">
                            <h2>Preview Coming Soon</h2>
                            <p>High-quality screenshots will be added as soon as this project case study is ready.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="section-shell">
            <div class="container">
                <div class="gallery-card">
                    <?php if (!empty($projectImages)): ?>
                        <div class="gallery-stage" id="galleryStage">
                            <?php foreach ($projectImages as $index => $imagePath): ?>
                                <?php if (fileExistsSafe($imagePath)): ?>
                                    <div class="gallery-slide<?= $index === 0 ? ' is-active' : '' ?>" data-index="<?= $index ?>">
                                        <img src="<?= htmlspecialchars(resolveAssetPath($imagePath), ENT_QUOTES, 'UTF-8') ?>" alt="<?= $projectTitle ?> screenshot <?= $index + 1 ?>" loading="lazy">
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>

                        <?php if (count($projectImages) > 1): ?>
                            <div class="thumb-row" id="galleryThumbs">
                                <?php foreach ($projectImages as $index => $imagePath): ?>
                                    <?php if (fileExistsSafe($imagePath)): ?>
                                        <button type="button" class="gallery-thumb<?= $index === 0 ? ' is-active' : '' ?>" data-index="<?= $index ?>" aria-label="Show image <?= $index + 1 ?>">
                                            <img src="<?= htmlspecialchars(resolveAssetPath($imagePath), ENT_QUOTES, 'UTF-8') ?>" alt="<?= $projectTitle ?> thumbnail <?= $index + 1 ?>">
                                        </button>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="hero-empty" style="margin:0;max-width:none;">
                            <h2>Gallery Preview</h2>
                            <p>Visuals for this project will appear here once screenshots are available.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="section-shell">
            <div class="container">
                <div class="about-card">
                    <h2>About This Project</h2>
                    <p><?= nl2br($projectDescription) ?></p>
                </div>
            </div>
        </section>

        <?php if (!empty($heroTechTags)): ?>
            <section class="section-shell">
                <div class="container">
                    <div class="tech-card">
                        <div class="section-title">
                            <h3>Technologies Used</h3>
                        </div>
                        <div class="tech-grid">
                            <?php foreach ($heroTechTags as $techTag): ?>
                                <span class="tech-badge"><?= htmlspecialchars($techTag, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <!-- <section class="section-shell">
            <div class="container">
                <?php
                    $projectFeatureItems = [];
                    if (!empty($project['features'])) {
                        foreach (preg_split('/\r?\n/', $project['features']) as $feat) {
                            $f = trim($feat);
                            if ($f !== '') {
                                $projectFeatureItems[] = $f;
                            }
                        }
                    }
                    if (empty($projectFeatureItems)) {
                        $projectFeatureItems = [
                            ['title' => 'Responsive Design', 'text' => 'Crafted for desktop, tablet, and mobile audiences with effortless navigation.'],
                            ['title' => 'Performance Focused', 'text' => 'Clean structure and lightweight interactions keep the experience polished.'],
                            ['title' => 'Modern Interface', 'text' => 'Refined visual hierarchy and content layout built for clarity.'],
                            ['title' => 'Content Management', 'text' => 'Easy to update, extend, and present future improvements.']
                        ];
                    }
                ?>
                <div class="feature-grid">
                    <?php foreach ($projectFeatureItems as $feature): ?>
                        <article class="feature-card">
                            <div class="feature-icon">✦</div>
                            <?php if (is_array($feature)): ?>
                                <h4><?= htmlspecialchars($feature['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                                <p><?= htmlspecialchars($feature['text'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php else: ?>
                                <h4><?= htmlspecialchars($feature, ENT_QUOTES, 'UTF-8') ?></h4>
                                <p>Key outcome designed to elevate the project experience.</p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section> -->
<!-- 
        <section class="section-shell">
            <div class="container">
                <div class="info-grid">
                    <article class="info-card">
                        <div class="info-icon">◧</div>
                        <strong>Project Type</strong>
                        <span><?= $projectCategory ?: 'Web Project' ?></span>
                    </article>
                    <article class="info-card">
                        <div class="info-icon">⏱</div>
                        <strong>Duration</strong>
                        <span><?= $projectDate ?: 'Ongoing' ?></span>
                    </article>
                    <article class="info-card">
                        <div class="info-icon">◎</div>
                        <strong>Role</strong>
                        <span><?= $projectRole ?: 'Lead Developer' ?></span>
                    </article>
                    <article class="info-card">
                        <div class="info-icon">▣</div>
                        <strong>Platform</strong>
                        <span>Web / Responsive</span>
                    </article>
                    <article class="info-card">
                        <div class="info-icon">✓</div>
                        <strong>Status</strong>
                        <span>Completed</span>
                    </article>
                </div>

                <div class="back-bar">
                    <a href="index.php" class="btn btn-secondary">Back</a>
                </div>
            </div>
        </section> -->
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const slides = Array.from(document.querySelectorAll('.gallery-slide'));
            const thumbs = Array.from(document.querySelectorAll('.gallery-thumb'));

            if (!slides.length || !thumbs.length) {
                return;
            }

            const activateSlide = (index) => {
                slides.forEach((slide, slideIndex) => {
                    const isActive = slideIndex === index;
                    slide.classList.toggle('is-active', isActive);
                });

                thumbs.forEach((thumb, thumbIndex) => {
                    thumb.classList.toggle('is-active', thumbIndex === index);
                });
            };

            thumbs.forEach((thumb) => {
                thumb.addEventListener('click', () => {
                    activateSlide(Number(thumb.dataset.index));
                });
            });
        });
    </script>
</body>
</html>

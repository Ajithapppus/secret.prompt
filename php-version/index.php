<?php
/**
 * SECRET.AI - Public Luxury AI Before & After Showcase Homepage
 */
require_once __DIR__ . '/includes/bootstrap.php';

$settings = get_website_settings();
$dbState = db_status();
$projects = ($dbState['connected'] && $dbState['installed']) ? get_published_projects() : array();

$siteName = trim((string)$settings['website_name']) !== '' ? (string)$settings['website_name'] : 'SECRET.AI';
$tagline = (string)$settings['tagline'];
$logoUrl = asset_url((string)$settings['logo_path']);
$instagramUrl = trim((string)$settings['instagram_url']);
$hasInstagram = ($instagramUrl !== '' && is_safe_http_url($instagramUrl));
$waHref = whatsapp_url((string)$settings['whatsapp_number'], (string)$settings['whatsapp_message']);
$hasWhatsapp = ($waHref !== '');

$firstProject = !empty($projects) ? $projects[0] : null;
$projectsJson = array();
foreach ($projects as $p) {
    $projectsJson[] = array(
        'id'               => (int)$p['id'],
        'display_number'   => (int)$p['display_number'],
        'display_label'    => (string)$p['display_label'],
        'project_name'     => (string)$p['project_name'],
        'before_image_url' => asset_url((string)$p['before_image_path']),
        'after_image_url'  => asset_url((string)$p['after_image_path']),
        'ai_prompt'        => (string)$p['ai_prompt'],
        'description'      => (string)(isset($p['description']) ? $p['description'] : ''),
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($siteName); ?> — <?php echo e($tagline !== '' ? $tagline : 'AI Before & After Image Showcase'); ?></title>
    <meta name="description" content="<?php echo e(str_truncate((string)$settings['website_description'], 160)); ?>">
    <meta name="theme-color" content="#080808">
    <link rel="icon" type="image/png" href="<?php echo e(asset_url('assets/images/favicon.png')); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset_url('assets/css/style.css')); ?>">
</head>
<body>
    <!-- Ambient Gold Particle Canvas -->
    <canvas id="goldParticles" class="particles-canvas" aria-hidden="true"></canvas>

    <!-- Header / Navigation -->
    <header class="site-header" id="siteHeader">
        <div class="container header-inner">
            <a href="#home" class="brand-link" aria-label="<?php echo e($siteName); ?> Home">
                <img src="<?php echo e($logoUrl); ?>" alt="<?php echo e($siteName); ?> Logo" class="brand-logo" onerror="this.src='<?php echo e(asset_url('assets/images/secret-ai-logo.png')); ?>'">
                <span class="brand-wordmark"><?php echo e($siteName); ?></span>
            </a>

            <nav class="main-nav" id="mainNav" aria-label="Primary navigation">
                <a href="#home" class="nav-link active">Home</a>
                <a href="#transformations" class="nav-link">AI Transformations</a>
                <a href="#about" class="nav-link">About</a>
                <a href="#contact" class="nav-link">Contact</a>
                <div class="nav-mobile-actions">
                    <button type="button" class="btn btn-outline btn-sm js-admin-open">Admin Login</button>
                    <?php if ($hasInstagram): ?>
                        <a href="<?php echo e($instagramUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                            Instagram
                        </a>
                    <?php endif; ?>
                    <?php if ($hasWhatsapp): ?>
                        <a href="<?php echo e($waHref); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-gold btn-sm">
                            WhatsApp
                        </a>
                    <?php endif; ?>
                </div>
            </nav>

            <div class="header-actions">
                <?php if ($hasInstagram): ?>
                    <a href="<?php echo e($instagramUrl); ?>" target="_blank" rel="noopener noreferrer"
                       class="icon-btn icon-btn-ig" aria-label="Follow on Instagram" title="Follow on Instagram">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                            <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                        </svg>
                    </a>
                <?php endif; ?>

                <?php if ($hasWhatsapp): ?>
                    <a href="<?php echo e($waHref); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-gold btn-sm header-wa-btn">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.59 5.95L0 24l6.31-1.65a11.9 11.9 0 0 0 5.75 1.47h.01c6.55 0 11.89-5.34 11.89-11.9 0-3.18-1.24-6.17-3.44-8.44zM12.07 21.8h-.01a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.75.98 1-3.65-.24-.37a9.87 9.87 0 0 1-1.51-5.27c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 0 1 2.9 7c0 5.45-4.44 9.89-9.89 9.89zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.08-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.21 5.08 4.5.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35z"/>
                        </svg>
                        <span>WhatsApp</span>
                    </a>
                <?php endif; ?>

                <button type="button" class="btn btn-outline btn-sm header-admin-btn" id="adminLoginBtn" aria-haspopup="dialog" aria-controls="adminLoginModal">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <span>Admin</span>
                </button>

                <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle menu" aria-expanded="false" aria-controls="mainNav">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    <main>
        <!-- Hero Section -->
        <section class="hero" id="home">
            <div class="hero-backdrop" aria-hidden="true">
                <div class="hero-orb hero-orb-1"></div>
                <div class="hero-orb hero-orb-2"></div>
                <div class="hero-grid-lines"></div>
                <div class="hero-vignette"></div>
            </div>

            <div class="container hero-content">
                <div class="eyebrow reveal">
                    <span class="eyebrow-line"></span>
                    <span><?php echo e($siteName); ?> &bull; Luxury Visual Atelier</span>
                    <span class="eyebrow-line"></span>
                </div>

                <h1 class="hero-title reveal">
                    <?php echo e((string)$settings['hero_heading']); ?>
                </h1>

                <p class="hero-subtitle reveal">
                    <?php echo e((string)$settings['hero_subheading']); ?>
                </p>

                <div class="hero-cta reveal">
                    <a href="#transformations" class="btn btn-gold btn-lg">
                        <span>Explore Transformations</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </a>
                    <?php if ($hasInstagram): ?>
                        <a href="<?php echo e($instagramUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-lg">
                            <span>View Instagram</span>
                        </a>
                    <?php endif; ?>
                </div>

                <div class="hero-metrics reveal">
                    <div class="metric-item">
                        <span class="metric-value"><?php echo e(format_project_number(max(count($projects), 0))); ?></span>
                        <span class="metric-label">Published Showcases</span>
                    </div>
                    <div class="metric-divider" aria-hidden="true"></div>
                    <div class="metric-item">
                        <span class="metric-value">100%</span>
                        <span class="metric-label">Exact Prompts Included</span>
                    </div>
                    <div class="metric-divider" aria-hidden="true"></div>
                    <div class="metric-item">
                        <span class="metric-value">HD</span>
                        <span class="metric-label">Interactive Comparison</span>
                    </div>
                </div>
            </div>

            <a href="#transformations" class="scroll-indicator" aria-label="Scroll to transformations">
                <span class="scroll-line"></span>
            </a>
        </section>

        <!-- Before & After Comparison Showcase Section -->
        <section class="showcase-section" id="transformations">
            <div class="container">
                <div class="section-header reveal">
                    <div class="eyebrow">
                        <span class="eyebrow-line"></span>
                        <span>Interactive Showcase</span>
                        <span class="eyebrow-line"></span>
                    </div>
                    <h2 class="section-title">Before &amp; After <span class="gold-text">Transformations</span></h2>
                    <p class="section-subtitle">Drag the metallic gold slider across any project to reveal the transformation, then copy the exact AI prompt below.</p>
                </div>

                <?php if (!$firstProject): ?>
                    <div class="empty-showcase reveal">
                        <div class="empty-icon">✦</div>
                        <h3>No Published Transformations Yet</h3>
                        <p>Upload and publish your first Before &amp; After AI project from the admin dashboard to feature it here.</p>
                        <a href="<?php echo e(url('admin/login.php')); ?>" class="btn btn-outline">Admin Dashboard</a>
                    </div>
                <?php else: ?>
                    <!-- Dynamic Number Navigation Bar -->
                    <div class="number-nav-bar reveal" role="region" aria-label="Project navigation">
                        <button type="button" class="nav-arrow-btn" id="prevProjectBtn" aria-label="Previous project" title="Previous Project">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="15 18 9 12 15 6"></polyline>
                            </svg>
                            <span class="arrow-label">Prev</span>
                        </button>

                        <div class="number-pills-scroll" id="numberNavList" role="tablist" aria-label="Select project number">
                            <?php foreach ($projects as $index => $proj): ?>
                                <?php if ($index > 0): ?>
                                    <span class="number-sep" aria-hidden="true">|</span>
                                <?php endif; ?>
                                <button type="button"
                                        role="tab"
                                        class="number-pill <?php echo $index === 0 ? 'active' : ''; ?>"
                                        data-index="<?php echo (int)$index; ?>"
                                        data-project-id="<?php echo (int)$proj['id']; ?>"
                                        aria-selected="<?php echo $index === 0 ? 'true' : 'false'; ?>"
                                        aria-label="Show Project <?php echo e($proj['display_label']); ?>: <?php echo e($proj['project_name']); ?>">
                                    <?php echo e($proj['display_label']); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <button type="button" class="nav-arrow-btn" id="nextProjectBtn" aria-label="Next project" title="Next Project">
                            <span class="arrow-label">Next</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="9 18 15 12 9 6"></polyline>
                            </svg>
                        </button>
                    </div>

                    <!-- Active Project Title & Meta -->
                    <div class="project-header reveal" id="projectHeader">
                        <div class="project-badge">
                            <span>PROJECT</span>
                            <strong id="activeProjectNumber"><?php echo e($firstProject['display_label']); ?></strong>
                            <span class="project-total">/ <?php echo e(format_project_number(count($projects))); ?></span>
                        </div>
                        <h3 class="project-title" id="activeProjectTitle"><?php echo e($firstProject['project_name']); ?></h3>
                        <p class="project-description <?php echo trim((string)$firstProject['description']) === '' ? 'is-hidden' : ''; ?>" id="activeProjectDescription">
                            <?php echo e((string)$firstProject['description']); ?>
                        </p>
                    </div>

                    <!-- Interactive Before & After Comparison Slider Frame -->
                    <div class="comparison-frame reveal">
                        <div class="comparison-container" id="comparisonSlider" tabindex="0" role="slider"
                             aria-label="Before and After image comparison slider"
                             aria-valuemin="0" aria-valuemax="100" aria-valuenow="50">
                            <!-- AFTER Image (Right / Base Full Layer) -->
                            <img src="<?php echo e(asset_url((string)$firstProject['after_image_path'])); ?>"
                                 alt="After AI transformation — <?php echo e($firstProject['project_name']); ?>"
                                 class="comparison-img comparison-img-after"
                                 id="afterImage"
                                 draggable="false">

                            <!-- BEFORE Image (Left / Clipped Overlay Layer) -->
                            <div class="comparison-before-layer" id="beforeLayer">
                                <img src="<?php echo e(asset_url((string)$firstProject['before_image_path'])); ?>"
                                     alt="Before original — <?php echo e($firstProject['project_name']); ?>"
                                     class="comparison-img comparison-img-before"
                                     id="beforeImage"
                                     draggable="false">
                            </div>

                            <!-- Labels -->
                            <span class="comparison-label label-before" aria-hidden="true">BEFORE</span>
                            <span class="comparison-label label-after" aria-hidden="true">AFTER</span>

                            <!-- Draggable Vertical Divider & Handle -->
                            <div class="comparison-handle-line" id="sliderHandle" aria-hidden="true">
                                <div class="handle-knob">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="15 18 9 12 15 6"></polyline>
                                    </svg>
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="9 18 15 12 9 6"></polyline>
                                    </svg>
                                </div>
                            </div>

                            <!-- Subtle loading shimmer when switching projects -->
                            <div class="comparison-loader" id="comparisonLoader" aria-hidden="true">
                                <div class="loader-ring"></div>
                            </div>
                        </div>

                        <div class="comparison-hint">
                            <span>&#8592; Drag or swipe to compare &#8594;</span>
                            <div class="slider-quick-positions">
                                <button type="button" class="pos-btn" data-pos="0">After</button>
                                <button type="button" class="pos-btn active" data-pos="50">50 / 50</button>
                                <button type="button" class="pos-btn" data-pos="100">Before</button>
                            </div>
                        </div>
                    </div>

                    <!-- AI Prompt Display Card -->
                    <div class="prompt-card reveal">
                        <div class="prompt-card-header">
                            <div class="prompt-meta">
                                <span class="prompt-icon" aria-hidden="true">✦</span>
                                <div>
                                    <span class="prompt-kicker">AI Prompt</span>
                                    <h4 class="prompt-project-name" id="promptProjectName">
                                        Project <?php echo e($firstProject['display_label']); ?> — <?php echo e($firstProject['project_name']); ?>
                                    </h4>
                                </div>
                            </div>

                            <button type="button" class="btn btn-gold btn-copy" id="copyPromptBtn">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                </svg>
                                <span id="copyPromptLabel">Copy Prompt</span>
                            </button>
                        </div>

                        <div class="prompt-body">
                            <p id="activeProjectPrompt" class="prompt-text"><?php echo e((string)$firstProject['ai_prompt']); ?></p>
                        </div>

                        <div class="prompt-card-footer">
                            <span class="prompt-note">Exact prompt used to craft this transformation</span>
                            <div class="prompt-nav-inline">
                                <button type="button" class="text-nav-btn" id="prevInlineBtn">&larr; Previous</button>
                                <button type="button" class="text-nav-btn" id="nextInlineBtn">Next &rarr;</button>
                            </div>
                        </div>
                    </div>

                    <!-- Visual Project Gallery Strip -->
                    <div class="thumbnails-strip reveal" id="thumbnailsStrip" aria-label="All transformations">
                        <?php foreach ($projects as $index => $proj): ?>
                            <button type="button"
                                    class="thumb-card <?php echo $index === 0 ? 'active' : ''; ?>"
                                    data-index="<?php echo (int)$index; ?>"
                                    aria-label="Open Project <?php echo e($proj['display_label']); ?> — <?php echo e($proj['project_name']); ?>">
                                <div class="thumb-img-wrap">
                                    <img src="<?php echo e(asset_url((string)$proj['after_image_path'])); ?>"
                                         alt="<?php echo e($proj['project_name']); ?>"
                                         loading="lazy">
                                    <span class="thumb-num"><?php echo e($proj['display_label']); ?></span>
                                </div>
                                <span class="thumb-title"><?php echo e($proj['project_name']); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- About Section -->
        <section class="about-section" id="about">
            <div class="container about-grid">
                <div class="about-copy reveal">
                    <div class="eyebrow">
                        <span class="eyebrow-line"></span>
                        <span>About <?php echo e($siteName); ?></span>
                    </div>
                    <h2 class="section-title"><?php echo e((string)$settings['about_heading']); ?></h2>
                    <p class="about-text"><?php echo nl2br(e((string)$settings['about_body'])); ?></p>
                    <div class="about-features">
                        <div class="feature-card">
                            <span class="feature-num">01</span>
                            <h4>Precision Prompt Craft</h4>
                            <p>Every transformation is built with structured lighting, lens, and atmospheric direction.</p>
                        </div>
                        <div class="feature-card">
                            <span class="feature-num">02</span>
                            <h4>Editorial Color Grading</h4>
                            <p>We balance realism with luxury tonal depth so every frame feels gallery-ready.</p>
                        </div>
                        <div class="feature-card">
                            <span class="feature-num">03</span>
                            <h4>Transparent Prompts</h4>
                            <p>Explore every Before &amp; After result and copy the complete prompt in a single click.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Contact & Social Section -->
        <section class="contact-section" id="contact">
            <div class="container">
                <div class="contact-panel reveal">
                    <div class="contact-left">
                        <div class="eyebrow">
                            <span class="eyebrow-line"></span>
                            <span>Connect With Us</span>
                        </div>
                        <h2 class="section-title">Bring Your Next <span class="gold-text">Transformation</span> to Life</h2>
                        <p class="contact-intro">Follow our daily AI visual experiments on Instagram or start a direct conversation on WhatsApp for custom creative projects.</p>

                        <div class="contact-details">
                            <?php if (trim((string)$settings['contact_email']) !== ''): ?>
                                <div class="detail-row">
                                    <span class="detail-label">Email</span>
                                    <a href="mailto:<?php echo e((string)$settings['contact_email']); ?>" class="detail-value"><?php echo e((string)$settings['contact_email']); ?></a>
                                </div>
                            <?php endif; ?>
                            <?php if (trim((string)$settings['contact_phone']) !== ''): ?>
                                <div class="detail-row">
                                    <span class="detail-label">Phone / WhatsApp</span>
                                    <a href="tel:+<?php echo e(clean_whatsapp_number((string)$settings['contact_phone'])); ?>" class="detail-value"><?php echo e((string)$settings['contact_phone']); ?></a>
                                </div>
                            <?php endif; ?>
                            <?php if (trim((string)$settings['contact_location']) !== ''): ?>
                                <div class="detail-row">
                                    <span class="detail-label">Studio</span>
                                    <span class="detail-value"><?php echo e((string)$settings['contact_location']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="contact-right">
                        <?php if ($hasInstagram): ?>
                            <div class="social-card">
                                <div class="social-card-icon ig-icon">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                                        <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                                    </svg>
                                </div>
                                <h3>Instagram</h3>
                                <p>Daily AI transformations, reels, and prompt breakdowns.</p>
                                <div class="social-card-actions">
                                    <a href="<?php echo e($instagramUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-gold">
                                        Visit Instagram
                                    </a>
                                    <button type="button" class="btn btn-outline" id="copyInstagramBtn" data-url="<?php echo e($instagramUrl); ?>">
                                        Copy Link
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($hasWhatsapp): ?>
                            <div class="social-card">
                                <div class="social-card-icon wa-icon">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.59 5.95L0 24l6.31-1.65a11.9 11.9 0 0 0 5.75 1.47h.01c6.55 0 11.89-5.34 11.89-11.9 0-3.18-1.24-6.17-3.44-8.44zM12.07 21.8h-.01a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.75.98 1-3.65-.24-.37a9.87 9.87 0 0 1-1.51-5.27c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 0 1 2.9 7c0 5.45-4.44 9.89-9.89 9.89zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.08-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.21 5.08 4.5.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35z"/>
                                    </svg>
                                </div>
                                <h3>WhatsApp Direct</h3>
                                <p>Quick inquiries, custom image transformations &amp; collaborations.</p>
                                <div class="social-card-actions">
                                    <a href="<?php echo e($waHref); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-gold">
                                        Chat on WhatsApp
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="container footer-inner">
            <div class="footer-brand">
                <img src="<?php echo e($logoUrl); ?>" alt="<?php echo e($siteName); ?>" class="footer-logo" onerror="this.src='<?php echo e(asset_url('assets/images/secret-ai-logo.png')); ?>'">
                <div class="brand-wordmark footer-wordmark"><?php echo e($siteName); ?></div>
                <p><?php echo e(str_truncate((string)$settings['website_description'], 140)); ?></p>
            </div>
            <div class="footer-links">
                <a href="#home">Home</a>
                <a href="#transformations">AI Transformations</a>
                <a href="#about">About</a>
                <a href="#contact">Contact</a>
                <a href="<?php echo e(url('admin/login.php')); ?>" class="footer-admin-link">Admin</a>
            </div>
            <div class="footer-bottom">
                <span>&copy; <?php echo date('Y'); ?> <?php echo e($siteName); ?>. All rights reserved.</span>
                <span>Crafted in Black &amp; Gold</span>
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp Contact Button -->
    <?php if ($hasWhatsapp): ?>
        <a href="<?php echo e($waHref); ?>" target="_blank" rel="noopener noreferrer"
           class="floating-whatsapp" aria-label="Chat with <?php echo e($siteName); ?> on WhatsApp" title="Chat on WhatsApp">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.59 5.95L0 24l6.31-1.65a11.9 11.9 0 0 0 5.75 1.47h.01c6.55 0 11.89-5.34 11.89-11.9 0-3.18-1.24-6.17-3.44-8.44zM12.07 21.8h-.01a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.75.98 1-3.65-.24-.37a9.87 9.87 0 0 1-1.51-5.27c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 0 1 2.9 7c0 5.45-4.44 9.89-9.89 9.89zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.08-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.21 5.08 4.5.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35z"/>
            </svg>
            <span class="wa-pulse" aria-hidden="true"></span>
        </a>
    <?php endif; ?>


    <!-- Admin Login Panel -->
    <div class="admin-modal" id="adminLoginModal" role="dialog" aria-modal="true" aria-labelledby="adminLoginTitle" hidden data-endpoint="<?php echo e(url('admin/login-api.php')); ?>">
        <div class="admin-modal-card">
            <button type="button" class="admin-modal-close" id="adminLoginClose" aria-label="Close">&times;</button>
            <span class="admin-modal-badge">Admin Portal</span>
            <h2 id="adminLoginTitle">Admin Login</h2>
            <p class="admin-modal-sub">Sign in to edit projects, upload images and update prompts.</p>
            <form id="adminLoginForm" autocomplete="on" novalidate>
                <label for="adminUser">Username</label>
                <input type="text" id="adminUser" name="username" autocomplete="username" required>
                <label for="adminPass">Password</label>
                <div class="admin-pw">
                    <input type="password" id="adminPass" name="password" autocomplete="current-password" required>
                    <button type="button" id="adminPwToggle" aria-label="Show password">Show</button>
                </div>
                <p class="admin-modal-error" id="adminLoginError" role="alert" hidden></p>
                <button type="submit" class="btn btn-gold btn-block" id="adminLoginSubmit">Sign In</button>
            </form>
        </div>
    </div>

    <!-- Toast Notification Container -->
    <div id="toast" class="toast" role="status" aria-live="polite"></div>

    <script>
        window.SECRET_AI_PROJECTS = <?php echo json_encode($projectsJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
        window.SECRET_AI_API_URL = <?php echo json_encode(url('api/projects.php'), JSON_UNESCAPED_SLASHES); ?>;
        window.SECRET_AI_CHATBOT_CONFIG = <?php echo json_encode(array(
            'siteName'       => $siteName,
            'logoUrl'        => $logoUrl,
            'whatsappNumber' => clean_whatsapp_number((string)$settings['whatsapp_number']),
            'email'          => (string)$settings['contact_email'],
            'phone'          => (string)$settings['contact_phone'],
            'instagramUrl'   => $instagramUrl,
            'defaultMessage' => (string)$settings['whatsapp_message'],
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
    </script>
    <script src="<?php echo e(asset_url('assets/js/admin-login.js')); ?>" defer></script>
    <script src="<?php echo e(asset_url('assets/js/showcase.js')); ?>" defer></script>
    <script src="<?php echo e(asset_url('assets/js/chatbot.js')); ?>" defer></script>
</body>
</html>

<?php
/**
 * SECRET.AI - Admin Dashboard
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = require_admin();
$settings = get_website_settings();
$projects = get_all_projects();
$stats = get_project_stats();
$flashes = flash_pull_all();

$validTabs = array('overview', 'add', 'manage', 'logo', 'settings', 'security');
$activeTab = isset($_GET['tab']) && in_array($_GET['tab'], $validTabs, true) ? (string)$_GET['tab'] : 'overview';
$logoUrl = asset_url((string)$settings['logo_path']);
$siteName = (string)$settings['website_name'];
$waHref = whatsapp_url((string)$settings['whatsapp_number'], (string)$settings['whatsapp_message']);
$actionsUrl = url('admin/actions.php');

$tabTitles = array(
    'overview' => 'Dashboard Overview',
    'add'      => 'Add New Project',
    'manage'   => 'Manage Projects',
    'logo'     => 'Logo Management',
    'settings' => 'Website Settings',
    'security' => 'Security & Account',
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Admin Dashboard — <?php echo e($siteName); ?></title>
    <link rel="icon" type="image/png" href="<?php echo e(asset_url('assets/images/favicon.png')); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset_url('assets/css/admin.css')); ?>">
</head>
<body>
<div class="admin-shell">
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <a href="<?php echo e(url('')); ?>" title="View Live Website">
                <img src="<?php echo e($logoUrl); ?>" alt="<?php echo e($siteName); ?>" class="sidebar-logo" onerror="this.src='<?php echo e(asset_url('assets/images/secret-ai-logo.png')); ?>'">
            </a>
        </div>

        <nav class="sidebar-nav" aria-label="Admin sections">
            <button type="button" class="side-link <?php echo $activeTab === 'overview' ? 'active' : ''; ?>" data-tab-target="overview">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                <span>Overview</span>
            </button>
            <button type="button" class="side-link <?php echo $activeTab === 'add' ? 'active' : ''; ?>" data-tab-target="add">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                <span>Add New Project</span>
            </button>
            <button type="button" class="side-link <?php echo $activeTab === 'manage' ? 'active' : ''; ?>" data-tab-target="manage">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
                <span>Manage Projects (<?php echo (int)$stats['total']; ?>)</span>
            </button>
            <button type="button" class="side-link <?php echo $activeTab === 'logo' ? 'active' : ''; ?>" data-tab-target="logo">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="12 2 20 7 20 17 12 22 4 17 4 7 12 2"/><circle cx="12" cy="12" r="3"/></svg>
                <span>Logo Settings</span>
            </button>
            <button type="button" class="side-link <?php echo $activeTab === 'settings' ? 'active' : ''; ?>" data-tab-target="settings">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                <span>Website Settings</span>
            </button>
            <button type="button" class="side-link <?php echo $activeTab === 'security' ? 'active' : ''; ?>" data-tab-target="security">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>Security</span>
            </button>
        </nav>

        <div class="sidebar-footer">
            <div class="admin-user-chip">
                <strong><?php echo e($admin['username']); ?></strong>
                <span><?php echo e($admin['email']); ?></span>
            </div>
            <form method="post" action="<?php echo e(url('admin/logout.php')); ?>">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn btn-outline btn-block btn-sm">Sign Out</button>
            </form>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <h1 class="topbar-title" id="topbarTitle"><?php echo e($tabTitles[$activeTab]); ?></h1>
            </div>
            <div style="display:flex;gap:10px;align-items:center;">
                <a href="<?php echo e(url('')); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                    View Live Site &nearr;
                </a>
                <button type="button" class="btn btn-gold btn-sm" data-tab-target="add">+ New Project</button>
            </div>
        </header>

        <main class="admin-content">
            <?php foreach ($flashes as $f): ?>
                <div class="alert alert-<?php echo e($f['type']); ?>"><?php echo e($f['message']); ?></div>
            <?php endforeach; ?>

            <!-- TAB: OVERVIEW -->
            <section id="tab-overview" class="tab-panel <?php echo $activeTab === 'overview' ? 'active' : ''; ?>">
                <div class="stats-grid">
                    <div class="stat-card">
                        <span class="stat-label">Total Projects</span>
                        <span class="stat-value"><?php echo e(format_project_number($stats['total'])); ?></span>
                        <span class="stat-sub">Unlimited uploads supported</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label">Published</span>
                        <span class="stat-value"><?php echo e(format_project_number($stats['published'])); ?></span>
                        <span class="stat-sub">Visible on public homepage</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label">Drafts</span>
                        <span class="stat-value"><?php echo e(format_project_number($stats['draft'])); ?></span>
                        <span class="stat-sub">Hidden until published</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label">WhatsApp Link</span>
                        <span class="stat-value" style="font-size:1.3rem;line-height:2rem;"><?php echo $waHref !== '' ? 'Active' : 'Unset'; ?></span>
                        <span class="stat-sub"><?php echo e($settings['whatsapp_number'] !== '' ? '+' . clean_whatsapp_number((string)$settings['whatsapp_number']) : 'Add number in settings'); ?></span>
                    </div>
                </div>

                <div class="panel-card">
                    <div class="panel-header">
                        <div>
                            <h2>Quick Actions</h2>
                            <p>Manage every part of your SECRET.AI showcase from one place.</p>
                        </div>
                    </div>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;">
                        <button type="button" class="btn btn-gold" data-tab-target="add">+ Upload Before &amp; After Project</button>
                        <button type="button" class="btn btn-outline" data-tab-target="manage">Manage &amp; Reorder Projects</button>
                        <button type="button" class="btn btn-outline" data-tab-target="logo">Update Website Logo</button>
                        <button type="button" class="btn btn-outline" data-tab-target="settings">Instagram &amp; WhatsApp Settings</button>
                    </div>
                </div>

                <div class="panel-card">
                    <div class="panel-header">
                        <div>
                            <h2>Recent Showcase Projects</h2>
                            <p>Latest transformations in your sequential navigation bar.</p>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" data-tab-target="manage">View All</button>
                    </div>
                    <?php if (empty($projects)): ?>
                        <div class="admin-empty">No projects yet. Upload your first transformation!</div>
                    <?php else: ?>
                        <div class="projects-list">
                            <?php foreach (array_slice($projects, 0, 4) as $p): ?>
                                <div class="project-row" style="grid-template-columns:56px 160px minmax(0,1fr) auto;">
                                    <div class="row-number"><?php echo e(format_project_number((int)$p['project_number'])); ?></div>
                                    <div class="row-thumbs">
                                        <img src="<?php echo e(asset_url((string)$p['before_image_path'])); ?>" alt="Before">
                                        <img src="<?php echo e(asset_url((string)$p['after_image_path'])); ?>" alt="After">
                                    </div>
                                    <div class="row-info">
                                        <h3><?php echo e((string)$p['project_name']); ?></h3>
                                        <p><?php echo e(str_truncate((string)$p['ai_prompt'], 140)); ?></p>
                                    </div>
                                    <span class="status-badge <?php echo e((string)$p['status']); ?>"><?php echo e((string)$p['status']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- TAB: ADD NEW PROJECT -->
            <section id="tab-add" class="tab-panel <?php echo $activeTab === 'add' ? 'active' : ''; ?>">
                <div class="panel-card">
                    <div class="panel-header">
                        <div>
                            <h2>Add New Before &amp; After Project</h2>
                            <p>Each uploaded project automatically receives the next sequential number (<?php echo e(format_project_number($stats['total'] + 1)); ?>).</p>
                        </div>
                    </div>

                    <form method="post" action="<?php echo e($actionsUrl); ?>" enctype="multipart/form-data">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="add_project">

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="addProjectName">Project Name *</label>
                                <input type="text" id="addProjectName" name="project_name" required maxlength="200"
                                       placeholder="e.g. Ponmudi Sunrise Transformation">
                            </div>
                            <div class="form-group">
                                <label for="addStatus">Visibility Status</label>
                                <select id="addStatus" name="status">
                                    <option value="published" selected>Published (Visible immediately)</option>
                                    <option value="draft">Draft (Save privately)</option>
                                </select>
                            </div>
                        </div>

                        <div class="upload-grid">
                            <div class="dropzone" id="addBeforeZone">
                                <input type="file" name="before_image" accept="image/jpeg,image/png,image/webp" required>
                                <img class="dropzone-preview" alt="Before image preview">
                                <div class="dropzone-placeholder">
                                    <span class="dropzone-tag">Before Image *</span>
                                    <p>Drop image here or click to browse</p>
                                    <small>JPG, PNG, or WEBP &bull; Max 10 MB</small>
                                </div>
                            </div>

                            <div class="dropzone" id="addAfterZone">
                                <input type="file" name="after_image" accept="image/jpeg,image/png,image/webp" required>
                                <img class="dropzone-preview" alt="After image preview">
                                <div class="dropzone-placeholder">
                                    <span class="dropzone-tag">After Image *</span>
                                    <p>Drop image here or click to browse</p>
                                    <small>Match Before dimensions for best alignment</small>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="addPrompt">AI Prompt *</label>
                            <textarea id="addPrompt" name="ai_prompt" required rows="5"
                                      placeholder="Paste the exact AI prompt used for this transformation..."></textarea>
                            <p class="form-hint">Displayed verbatim below the comparison slider with a one-click Copy Prompt button.</p>
                        </div>

                        <div class="form-group">
                            <label for="addDesc">Project Description (Optional)</label>
                            <textarea id="addDesc" name="description" rows="2"
                                      placeholder="Brief artistic note displayed above the slider..."></textarea>
                        </div>

                        <div style="display:flex;gap:12px;flex-wrap:wrap;">
                            <button type="submit" class="btn btn-gold">Upload &amp; Publish Project</button>
                            <button type="reset" class="btn btn-outline">Clear Form</button>
                        </div>
                    </form>
                </div>
            </section>

            <!-- TAB: MANAGE PROJECTS -->
            <section id="tab-manage" class="tab-panel <?php echo $activeTab === 'manage' ? 'active' : ''; ?>">
                <div class="panel-card">
                    <div class="panel-header">
                        <div>
                            <h2>Manage Projects</h2>
                            <p>Drag the grip handle (&#x283F;) or use up/down arrows to reorder. Project numbers update automatically.</p>
                        </div>
                        <button type="button" class="btn btn-gold btn-sm" data-tab-target="add">+ Add Project</button>
                    </div>

                    <?php if (empty($projects)): ?>
                        <div class="admin-empty">
                            <p>No projects uploaded yet.</p>
                            <button type="button" class="btn btn-gold" data-tab-target="add">Upload Your First Project</button>
                        </div>
                    <?php else: ?>
                        <div class="projects-list" id="projectsList" data-actions-url="<?php echo e($actionsUrl); ?>">
                            <?php foreach ($projects as $idx => $p): ?>
                                <?php
                                $beforeUrl = asset_url((string)$p['before_image_path']);
                                $afterUrl = asset_url((string)$p['after_image_path']);
                                $numLabel = format_project_number((int)$p['project_number']);
                                ?>
                                <div class="project-row" draggable="true" data-id="<?php echo (int)$p['id']; ?>">
                                    <div class="drag-handle" title="Drag to reorder">&#x283F;</div>
                                    <div class="row-number"><?php echo e($numLabel); ?></div>
                                    <div class="row-thumbs">
                                        <img src="<?php echo e($beforeUrl); ?>" alt="Before" title="Before">
                                        <img src="<?php echo e($afterUrl); ?>" alt="After" title="After">
                                    </div>
                                    <div class="row-info">
                                        <h3><?php echo e((string)$p['project_name']); ?></h3>
                                        <p><?php echo e(str_truncate((string)$p['ai_prompt'], 150)); ?></p>
                                    </div>
                                    <div class="row-status">
                                        <span class="status-badge <?php echo e((string)$p['status']); ?>"><?php echo e((string)$p['status']); ?></span>
                                    </div>
                                    <div class="row-actions">
                                        <!-- Move Up -->
                                        <form method="post" action="<?php echo e($actionsUrl); ?>" style="display:inline;">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="move_project">
                                            <input type="hidden" name="project_id" value="<?php echo (int)$p['id']; ?>">
                                            <input type="hidden" name="direction" value="up">
                                            <button type="submit" class="btn-icon" title="Move Up" <?php echo $idx === 0 ? 'disabled' : ''; ?>>&uarr;</button>
                                        </form>
                                        <!-- Move Down -->
                                        <form method="post" action="<?php echo e($actionsUrl); ?>" style="display:inline;">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="move_project">
                                            <input type="hidden" name="project_id" value="<?php echo (int)$p['id']; ?>">
                                            <input type="hidden" name="direction" value="down">
                                            <button type="submit" class="btn-icon" title="Move Down" <?php echo $idx === count($projects) - 1 ? 'disabled' : ''; ?>>&darr;</button>
                                        </form>
                                        <!-- Toggle Publish -->
                                        <form method="post" action="<?php echo e($actionsUrl); ?>" style="display:inline;">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="project_id" value="<?php echo (int)$p['id']; ?>">
                                            <button type="submit" class="btn btn-outline btn-sm">
                                                <?php echo $p['status'] === 'published' ? 'Unpublish' : 'Publish'; ?>
                                            </button>
                                        </form>
                                        <!-- Edit -->
                                        <button type="button"
                                                class="btn btn-gold btn-sm js-edit-project"
                                                data-id="<?php echo (int)$p['id']; ?>"
                                                data-name="<?php echo e((string)$p['project_name']); ?>"
                                                data-prompt="<?php echo e((string)$p['ai_prompt']); ?>"
                                                data-description="<?php echo e((string)(isset($p['description']) ? $p['description'] : '')); ?>"
                                                data-status="<?php echo e((string)$p['status']); ?>"
                                                data-before-url="<?php echo e($beforeUrl); ?>"
                                                data-after-url="<?php echo e($afterUrl); ?>">
                                            Edit
                                        </button>
                                        <!-- Delete -->
                                        <form method="post" action="<?php echo e($actionsUrl); ?>" style="display:inline;" class="js-delete-form" data-name="<?php echo e((string)$p['project_name']); ?>">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="delete_project">
                                            <input type="hidden" name="project_id" value="<?php echo (int)$p['id']; ?>">
                                            <button type="submit" class="btn-icon danger" title="Delete Project">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- TAB: LOGO MANAGEMENT -->
            <section id="tab-logo" class="tab-panel <?php echo $activeTab === 'logo' ? 'active' : ''; ?>">
                <div class="panel-card">
                    <div class="panel-header">
                        <div>
                            <h2>Logo Management</h2>
                            <p>Upload or replace your custom brand logo. It updates automatically in the navigation bar, footer, and login pages.</p>
                        </div>
                    </div>

                    <div class="logo-preview-stage">
                        <span class="badge-gold">Live Header Preview</span>
                        <div class="logo-preview-mock-nav">
                            <img src="<?php echo e($logoUrl); ?>" id="logoLivePreview" alt="Website Logo Preview">
                            <div class="mock-links">
                                <span>Home</span>
                                <span>Transformations</span>
                                <span>About</span>
                                <span>Contact</span>
                            </div>
                        </div>
                        <small style="color:var(--text-muted);">Recommended: Transparent PNG, WEBP, or clean SVG (approx. 280&times;56 ratio).</small>
                    </div>

                    <form method="post" action="<?php echo e($actionsUrl); ?>" enctype="multipart/form-data">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="update_logo">
                        <div class="form-group">
                            <label for="logoFileInput">Upload New Logo File</label>
                            <input type="file" id="logoFileInput" name="logo_file" accept="image/png,image/jpeg,image/webp,image/svg+xml" required
                                   style="padding:12px;background:#0c0c0c;border:1px solid var(--gold-border);border-radius:10px;color:var(--text-primary);">
                            <p class="form-hint">Supported: PNG, JPG, WEBP, SVG (sanitized). Max size: 4 MB.</p>
                        </div>
                        <div style="display:flex;gap:12px;flex-wrap:wrap;">
                            <button type="submit" class="btn btn-gold">Save &amp; Replace Logo</button>
                        </div>
                    </form>

                    <?php if (str_starts_with_compat(ltrim((string)$settings['logo_path'], '/'), 'uploads/logo/')): ?>
                        <form method="post" action="<?php echo e($actionsUrl); ?>" style="margin-top:16px;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="reset_logo">
                            <button type="submit" class="btn btn-outline btn-sm">Reset to Default SECRET.AI Emblem</button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>

            <!-- TAB: WEBSITE SETTINGS -->
            <section id="tab-settings" class="tab-panel <?php echo $activeTab === 'settings' ? 'active' : ''; ?>">
                <div class="panel-card">
                    <div class="panel-header">
                        <div>
                            <h2>Website &amp; Integration Settings</h2>
                            <p>Every change updates the live public showcase immediately.</p>
                        </div>
                    </div>

                    <form method="post" action="<?php echo e($actionsUrl); ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="update_settings">

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="setWebsiteName">Website Name</label>
                                <input type="text" id="setWebsiteName" name="website_name" required maxlength="120"
                                       value="<?php echo e((string)$settings['website_name']); ?>">
                            </div>
                            <div class="form-group">
                                <label for="setTagline">Brand Tagline</label>
                                <input type="text" id="setTagline" name="tagline" maxlength="160"
                                       value="<?php echo e((string)$settings['tagline']); ?>">
                            </div>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="setInstagram">Instagram Profile URL</label>
                                <input type="url" id="setInstagram" name="instagram_url"
                                       value="<?php echo e((string)$settings['instagram_url']); ?>"
                                       placeholder="https://www.instagram.com/yourhandle/">
                            </div>
                            <div class="form-group">
                                <label for="setWhatsapp">WhatsApp Number (with Country Code)</label>
                                <input type="text" id="setWhatsapp" name="whatsapp_number"
                                       value="<?php echo e((string)$settings['whatsapp_number']); ?>"
                                       placeholder="e.g. 919876543210">
                                <p class="form-hint">Digits only with country code (no +, spaces, or dashes). Generates wa.me link automatically.</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="setWaMsg">Default WhatsApp Greeting Message</label>
                            <input type="text" id="setWaMsg" name="whatsapp_message" maxlength="300"
                                   value="<?php echo e((string)$settings['whatsapp_message']); ?>">
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="setEmail">Contact Email</label>
                                <input type="email" id="setEmail" name="contact_email"
                                       value="<?php echo e((string)$settings['contact_email']); ?>">
                            </div>
                            <div class="form-group">
                                <label for="setPhone">Display Phone</label>
                                <input type="text" id="setPhone" name="contact_phone"
                                       value="<?php echo e((string)$settings['contact_phone']); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="setLocation">Studio Location / Availability</label>
                            <input type="text" id="setLocation" name="contact_location"
                                   value="<?php echo e((string)$settings['contact_location']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="setHeroHeading">Hero Heading</label>
                            <input type="text" id="setHeroHeading" name="hero_heading"
                                   value="<?php echo e((string)$settings['hero_heading']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="setHeroSub">Hero Subheading</label>
                            <textarea id="setHeroSub" name="hero_subheading" rows="2"><?php echo e((string)$settings['hero_subheading']); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="setDesc">Website Description (SEO &amp; Footer)</label>
                            <textarea id="setDesc" name="website_description" rows="2"><?php echo e((string)$settings['website_description']); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="setAboutHeading">About Section Heading</label>
                            <input type="text" id="setAboutHeading" name="about_heading"
                                   value="<?php echo e((string)$settings['about_heading']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="setAboutBody">About Section Text</label>
                            <textarea id="setAboutBody" name="about_body" rows="4"><?php echo e((string)$settings['about_body']); ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-gold">Save All Settings</button>
                    </form>
                </div>
            </section>

            <!-- TAB: SECURITY -->
            <section id="tab-security" class="tab-panel <?php echo $activeTab === 'security' ? 'active' : ''; ?>">
                <div class="panel-card" style="max-width:640px;">
                    <div class="panel-header">
                        <div>
                            <h2>Admin Password &amp; Recovery Email</h2>
                            <p>Passwords are stored with strong cryptographic hashing via PHP <code>password_hash()</code>.</p>
                        </div>
                    </div>

                    <form method="post" action="<?php echo e($actionsUrl); ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="change_password">

                        <div class="form-group">
                            <label for="secEmail">Recovery Email Address</label>
                            <input type="email" id="secEmail" name="admin_email" required value="<?php echo e($admin['email']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="secCurrent">Current Password *</label>
                            <div class="password-field">
                                <input type="password" id="secCurrent" name="current_password" required autocomplete="current-password">
                                <button type="button" class="pw-toggle" data-target="secCurrent">Show</button>
                            </div>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="secNew">New Password (optional)</label>
                                <div class="password-field">
                                    <input type="password" id="secNew" name="new_password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep">
                                    <button type="button" class="pw-toggle" data-target="secNew">Show</button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="secConfirm">Confirm New Password</label>
                                <div class="password-field">
                                    <input type="password" id="secConfirm" name="confirm_password" minlength="8" autocomplete="new-password">
                                    <button type="button" class="pw-toggle" data-target="secConfirm">Show</button>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-gold">Update Security Settings</button>
                    </form>
                </div>
            </section>
        </main>
    </div>
</div>

<!-- Edit Project Modal -->
<div class="modal-backdrop" id="editProjectModal" role="dialog" aria-modal="true" aria-labelledby="editModalTitle">
    <div class="modal-card">
        <div class="modal-header">
            <h3 id="editModalTitle">Edit Project</h3>
            <button type="button" class="btn-icon" data-close-modal aria-label="Close modal">&times;</button>
        </div>

        <form method="post" action="<?php echo e($actionsUrl); ?>" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="update_project">
            <input type="hidden" name="project_id" id="editProjectId" value="">

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="editProjectName">Project Name *</label>
                    <input type="text" id="editProjectName" name="project_name" required maxlength="200">
                </div>
                <div class="form-group">
                    <label for="editProjectStatus">Status</label>
                    <select id="editProjectStatus" name="status">
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>
            </div>

            <div class="upload-grid">
                <div class="dropzone" id="editBeforeZone">
                    <input type="file" id="editBeforeFile" name="before_image" accept="image/jpeg,image/png,image/webp">
                    <img class="dropzone-preview" id="editBeforePreview" alt="Before preview">
                    <div class="dropzone-placeholder">
                        <span class="dropzone-tag">Replace Before</span>
                        <p>Click to replace Before image</p>
                    </div>
                </div>

                <div class="dropzone" id="editAfterZone">
                    <input type="file" id="editAfterFile" name="after_image" accept="image/jpeg,image/png,image/webp">
                    <img class="dropzone-preview" id="editAfterPreview" alt="After preview">
                    <div class="dropzone-placeholder">
                        <span class="dropzone-tag">Replace After</span>
                        <p>Click to replace After image</p>
                    </div>
                </div>
            </div>
            <p class="form-hint" style="margin:-10px 0 16px;">Click either image above to upload a replacement. Leave untouched to keep existing images.</p>

            <div class="form-group">
                <label for="editProjectPrompt">AI Prompt *</label>
                <textarea id="editProjectPrompt" name="ai_prompt" required rows="5"></textarea>
            </div>

            <div class="form-group">
                <label for="editProjectDescription">Description (Optional)</label>
                <textarea id="editProjectDescription" name="description" rows="2"></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                <button type="submit" class="btn btn-gold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<div class="admin-toast" id="adminToast" role="status" aria-live="polite"></div>
<script src="<?php echo e(asset_url('assets/js/admin.js')); ?>" defer></script>
</body>
</html>

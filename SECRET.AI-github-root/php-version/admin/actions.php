<?php
/**
 * SECRET.AI - Authenticated Admin Actions Controller
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if (!is_admin_logged_in()) {
    if ($isAjax) {
        json_response(array('ok' => false, 'error' => 'Session expired. Please log in again.'), 401);
    }
    redirect('admin/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/index.php');
}

if (!csrf_verify()) {
    if ($isAjax) {
        json_response(array('ok' => false, 'error' => 'Invalid security token.'), 403);
    }
    flash_set('error', 'Invalid or expired security token. Please try again.');
    redirect('admin/index.php');
}

$admin = current_admin();
$action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';
$pdo = get_db();

switch ($action) {
    /* --------------------------------------------------------------------
       A. Add New Project
       -------------------------------------------------------------------- */
    case 'add_project':
        $name = isset($_POST['project_name']) ? trim((string)$_POST['project_name']) : '';
        $prompt = isset($_POST['ai_prompt']) ? trim((string)$_POST['ai_prompt']) : '';
        $description = isset($_POST['description']) ? trim((string)$_POST['description']) : '';
        $status = (isset($_POST['status']) && $_POST['status'] === 'draft') ? 'draft' : 'published';

        if ($name === '' || $prompt === '') {
            flash_set('error', 'Project Name and AI Prompt are required.');
            redirect('admin/index.php?tab=add');
        }
        if (empty($_FILES['before_image']) || empty($_FILES['after_image'])) {
            flash_set('error', 'Please upload both a Before image and an After image.');
            redirect('admin/index.php?tab=add');
        }

        $beforeUpload = handle_image_upload($_FILES['before_image'], 'projects', false);
        if (!$beforeUpload['ok']) {
            flash_set('error', 'Before Image error: ' . $beforeUpload['error']);
            redirect('admin/index.php?tab=add');
        }

        $afterUpload = handle_image_upload($_FILES['after_image'], 'projects', false);
        if (!$afterUpload['ok']) {
            safe_delete_upload($beforeUpload['path']);
            flash_set('error', 'After Image error: ' . $afterUpload['error']);
            redirect('admin/index.php?tab=add');
        }

        try {
            $maxOrder = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM projects')->fetchColumn();
            $nextNum = $maxOrder + 1;
            $stmt = $pdo->prepare(
                'INSERT INTO projects (project_number, sort_order, project_name, before_image_path, after_image_path, ai_prompt, description, status, created_at)
                 VALUES (:num, :ord, :name, :before, :after, :prompt, :desc, :status, :now)'
            );
            $stmt->execute(array(
                ':num'    => $nextNum,
                ':ord'    => $nextNum,
                ':name'   => str_truncate($name, 200),
                ':before' => $beforeUpload['path'],
                ':after'  => $afterUpload['path'],
                ':prompt' => $prompt,
                ':desc'   => $description !== '' ? $description : null,
                ':status' => $status,
                ':now'    => gmdate('Y-m-d H:i:s'),
            ));
            renumber_projects();
            flash_set('success', 'Project "' . $name . '" uploaded successfully!');
            redirect('admin/index.php?tab=manage');
        } catch (Throwable $e) {
            safe_delete_upload($beforeUpload['path']);
            safe_delete_upload($afterUpload['path']);
            error_log('SECRET.AI add_project error: ' . $e->getMessage());
            flash_set('error', 'Could not save project to database. Please try again.');
            redirect('admin/index.php?tab=add');
        }
        break;

    /* --------------------------------------------------------------------
       B. Update Existing Project (with optional Before/After replacement)
       -------------------------------------------------------------------- */
    case 'update_project':
        $id = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
        $existing = get_project_by_id($id);
        if (!$existing) {
            flash_set('error', 'Project not found.');
            redirect('admin/index.php?tab=manage');
        }

        $name = isset($_POST['project_name']) ? trim((string)$_POST['project_name']) : '';
        $prompt = isset($_POST['ai_prompt']) ? trim((string)$_POST['ai_prompt']) : '';
        $description = isset($_POST['description']) ? trim((string)$_POST['description']) : '';
        $status = (isset($_POST['status']) && $_POST['status'] === 'draft') ? 'draft' : 'published';

        if ($name === '' || $prompt === '') {
            flash_set('error', 'Project Name and AI Prompt cannot be empty.');
            redirect('admin/index.php?tab=manage');
        }

        $beforePath = (string)$existing['before_image_path'];
        $afterPath = (string)$existing['after_image_path'];
        $newBeforePath = null;
        $newAfterPath = null;

        if (!empty($_FILES['before_image']) && (int)$_FILES['before_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = handle_image_upload($_FILES['before_image'], 'projects', false);
            if (!$up['ok']) {
                flash_set('error', 'Before Image error: ' . $up['error']);
                redirect('admin/index.php?tab=manage');
            }
            $newBeforePath = $up['path'];
            $beforePath = $newBeforePath;
        }

        if (!empty($_FILES['after_image']) && (int)$_FILES['after_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = handle_image_upload($_FILES['after_image'], 'projects', false);
            if (!$up['ok']) {
                if ($newBeforePath !== null) {
                    safe_delete_upload($newBeforePath);
                }
                flash_set('error', 'After Image error: ' . $up['error']);
                redirect('admin/index.php?tab=manage');
            }
            $newAfterPath = $up['path'];
            $afterPath = $newAfterPath;
        }

        try {
            $stmt = $pdo->prepare(
                'UPDATE projects
                 SET project_name = :name,
                     before_image_path = :before,
                     after_image_path = :after,
                     ai_prompt = :prompt,
                     description = :desc,
                     status = :status
                 WHERE id = :id'
            );
            $stmt->execute(array(
                ':name'   => str_truncate($name, 200),
                ':before' => $beforePath,
                ':after'  => $afterPath,
                ':prompt' => $prompt,
                ':desc'   => $description !== '' ? $description : null,
                ':status' => $status,
                ':id'     => $id,
            ));

            if ($newBeforePath !== null) {
                safe_delete_upload((string)$existing['before_image_path']);
            }
            if ($newAfterPath !== null) {
                safe_delete_upload((string)$existing['after_image_path']);
            }

            flash_set('success', 'Project "' . $name . '" updated successfully.');
        } catch (Throwable $e) {
            if ($newBeforePath !== null) {
                safe_delete_upload($newBeforePath);
            }
            if ($newAfterPath !== null) {
                safe_delete_upload($newAfterPath);
            }
            error_log('SECRET.AI update_project error: ' . $e->getMessage());
            flash_set('error', 'Database error while updating project.');
        }
        redirect('admin/index.php?tab=manage');
        break;

    /* --------------------------------------------------------------------
       C. Toggle Publish / Draft Status
       -------------------------------------------------------------------- */
    case 'toggle_status':
        $id = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
        $existing = get_project_by_id($id);
        if (!$existing) {
            flash_set('error', 'Project not found.');
            redirect('admin/index.php?tab=manage');
        }
        $nextStatus = ($existing['status'] === 'published') ? 'draft' : 'published';
        $pdo->prepare('UPDATE projects SET status = :status WHERE id = :id')->execute(array(
            ':status' => $nextStatus,
            ':id'     => $id,
        ));
        flash_set(
            'success',
            '"' . $existing['project_name'] . '" is now ' . ($nextStatus === 'published' ? 'Published on the live site.' : 'Unpublished (Draft).')
        );
        redirect('admin/index.php?tab=manage');
        break;

    /* --------------------------------------------------------------------
       D. Delete Project & Renumber Remaining Projects
       -------------------------------------------------------------------- */
    case 'delete_project':
        $id = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
        $existing = get_project_by_id($id);
        if (!$existing) {
            flash_set('error', 'Project not found.');
            redirect('admin/index.php?tab=manage');
        }

        $pdo->prepare('DELETE FROM projects WHERE id = :id')->execute(array(':id' => $id));
        safe_delete_upload((string)$existing['before_image_path']);
        safe_delete_upload((string)$existing['after_image_path']);
        renumber_projects();

        flash_set('success', 'Project "' . $existing['project_name'] . '" deleted and numbers updated.');
        redirect('admin/index.php?tab=manage');
        break;

    /* --------------------------------------------------------------------
       E. Move Project Up / Down
       -------------------------------------------------------------------- */
    case 'move_project':
        $id = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
        $direction = isset($_POST['direction']) ? trim((string)$_POST['direction']) : '';
        $all = get_all_projects();
        $ids = array();
        $pos = -1;
        foreach ($all as $i => $row) {
            $ids[] = (int)$row['id'];
            if ((int)$row['id'] === $id) {
                $pos = $i;
            }
        }
        if ($pos !== -1) {
            $swap = ($direction === 'up') ? $pos - 1 : $pos + 1;
            if ($swap >= 0 && $swap < count($ids)) {
                $tmp = $ids[$pos];
                $ids[$pos] = $ids[$swap];
                $ids[$swap] = $tmp;
                renumber_projects($ids);
                flash_set('success', 'Project order updated and renumbered.');
            }
        }
        redirect('admin/index.php?tab=manage');
        break;

    /* --------------------------------------------------------------------
       F. Drag-and-Drop Reorder Projects (AJAX JSON)
       -------------------------------------------------------------------- */
    case 'reorder_projects':
        $rawOrder = isset($_POST['order_json']) ? (string)$_POST['order_json'] : '[]';
        $decoded = json_decode($rawOrder, true);
        if (!is_array($decoded)) {
            json_response(array('ok' => false, 'error' => 'Invalid reorder payload.'), 400);
        }
        try {
            renumber_projects($decoded);
            json_response(array('ok' => true));
        } catch (Throwable $e) {
            error_log('SECRET.AI reorder_projects error: ' . $e->getMessage());
            json_response(array('ok' => false, 'error' => 'Could not save order.'), 500);
        }
        break;

    /* --------------------------------------------------------------------
       G. Logo Management (Upload / Replace / Reset)
       -------------------------------------------------------------------- */
    case 'update_logo':
        $currentSettings = get_website_settings();
        if (empty($_FILES['logo_file']) || (int)$_FILES['logo_file']['error'] === UPLOAD_ERR_NO_FILE) {
            flash_set('error', 'Please choose a logo image file (PNG, JPG, WEBP, or SVG).');
            redirect('admin/index.php?tab=logo');
        }

        $upload = handle_image_upload($_FILES['logo_file'], 'logo', true);
        if (!$upload['ok']) {
            flash_set('error', 'Logo upload failed: ' . $upload['error']);
            redirect('admin/index.php?tab=logo');
        }

        $oldLogo = (string)$currentSettings['logo_path'];
        update_website_settings(array('logo_path' => $upload['path']));

        if (str_starts_with_compat(ltrim($oldLogo, '/'), 'uploads/logo/')) {
            safe_delete_upload($oldLogo);
        }

        flash_set('success', 'Website logo updated! It is now live across the header, footer, and admin portal.');
        redirect('admin/index.php?tab=logo');
        break;

    case 'reset_logo':
        $currentSettings = get_website_settings();
        $oldLogo = (string)$currentSettings['logo_path'];
        update_website_settings(array('logo_path' => 'assets/images/secret-ai-logo.png'));
        if (str_starts_with_compat(ltrim($oldLogo, '/'), 'uploads/logo/')) {
            safe_delete_upload($oldLogo);
        }
        flash_set('success', 'Logo reset to the default SECRET.AI logo.');
        redirect('admin/index.php?tab=logo');
        break;

    /* --------------------------------------------------------------------
       H. Website Settings
       -------------------------------------------------------------------- */
    case 'update_settings':
        $websiteName = isset($_POST['website_name']) ? trim((string)$_POST['website_name']) : 'SECRET.AI';
        $tagline = isset($_POST['tagline']) ? trim((string)$_POST['tagline']) : '';
        $instagramUrl = isset($_POST['instagram_url']) ? trim((string)$_POST['instagram_url']) : '';
        $whatsappRaw = isset($_POST['whatsapp_number']) ? trim((string)$_POST['whatsapp_number']) : '';
        $whatsappMessage = isset($_POST['whatsapp_message']) ? trim((string)$_POST['whatsapp_message']) : '';
        $contactEmail = isset($_POST['contact_email']) ? trim((string)$_POST['contact_email']) : '';
        $contactPhone = isset($_POST['contact_phone']) ? trim((string)$_POST['contact_phone']) : '';
        $contactLocation = isset($_POST['contact_location']) ? trim((string)$_POST['contact_location']) : '';
        $description = isset($_POST['website_description']) ? trim((string)$_POST['website_description']) : '';
        $heroHeading = isset($_POST['hero_heading']) ? trim((string)$_POST['hero_heading']) : '';
        $heroSubheading = isset($_POST['hero_subheading']) ? trim((string)$_POST['hero_subheading']) : '';
        $aboutHeading = isset($_POST['about_heading']) ? trim((string)$_POST['about_heading']) : '';
        $aboutBody = isset($_POST['about_body']) ? trim((string)$_POST['about_body']) : '';

        if ($websiteName === '') {
            flash_set('error', 'Website name cannot be empty.');
            redirect('admin/index.php?tab=settings');
        }
        if ($instagramUrl !== '' && !is_safe_http_url($instagramUrl)) {
            flash_set('error', 'Please enter a valid Instagram URL starting with https://');
            redirect('admin/index.php?tab=settings');
        }
        if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            flash_set('error', 'Please enter a valid contact email address.');
            redirect('admin/index.php?tab=settings');
        }

        $whatsappDigits = clean_whatsapp_number($whatsappRaw);

        update_website_settings(array(
            'website_name'        => $websiteName,
            'tagline'             => $tagline,
            'instagram_url'       => $instagramUrl,
            'whatsapp_number'     => $whatsappDigits,
            'whatsapp_message'    => $whatsappMessage,
            'contact_email'       => $contactEmail,
            'contact_phone'       => $contactPhone,
            'contact_location'    => $contactLocation,
            'website_description' => $description,
            'hero_heading'        => $heroHeading !== '' ? $heroHeading : 'See The Power of AI Transformation',
            'hero_subheading'     => $heroSubheading,
            'about_heading'       => $aboutHeading !== '' ? $aboutHeading : 'Where Vision Meets Artificial Intelligence',
            'about_body'          => $aboutBody,
        ));

        flash_set('success', 'Website settings saved! All updates are now live on the public website.');
        redirect('admin/index.php?tab=settings');
        break;

    /* --------------------------------------------------------------------
       I. Change Admin Password & Recovery Email
       -------------------------------------------------------------------- */
    case 'change_password':
        $currentPw = isset($_POST['current_password']) ? (string)$_POST['current_password'] : '';
        $newPw = isset($_POST['new_password']) ? (string)$_POST['new_password'] : '';
        $confirmPw = isset($_POST['confirm_password']) ? (string)$_POST['confirm_password'] : '';
        $newEmail = isset($_POST['admin_email']) ? strtolower(trim((string)$_POST['admin_email'])) : '';

        $stmt = $pdo->prepare('SELECT id, password_hash, email FROM admins WHERE id = :id LIMIT 1');
        $stmt->execute(array(':id' => $admin['id']));
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPw, (string)$row['password_hash'])) {
            flash_set('error', 'Current password is incorrect.');
            redirect('admin/index.php?tab=security');
        }
        if ($newEmail !== '' && !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            flash_set('error', 'Please enter a valid recovery email address.');
            redirect('admin/index.php?tab=security');
        }

        if ($newPw !== '') {
            if (strlen($newPw) < 8) {
                flash_set('error', 'New password must be at least 8 characters long.');
                redirect('admin/index.php?tab=security');
            }
            if ($newPw !== $confirmPw) {
                flash_set('error', 'New passwords do not match.');
                redirect('admin/index.php?tab=security');
            }
            $pdo->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id')->execute(array(
                ':hash' => password_hash($newPw, PASSWORD_DEFAULT),
                ':id'   => $admin['id'],
            ));
        }

        if ($newEmail !== '' && $newEmail !== (string)$row['email']) {
            $dup = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE email = :e AND id != :id');
            $dup->execute(array(':e' => $newEmail, ':id' => $admin['id']));
            if ((int)$dup->fetchColumn() > 0) {
                flash_set('error', 'That email address is already in use.');
                redirect('admin/index.php?tab=security');
            }
            $pdo->prepare('UPDATE admins SET email = :e WHERE id = :id')->execute(array(
                ':e'  => $newEmail,
                ':id' => $admin['id'],
            ));
            $_SESSION['admin_email'] = $newEmail;
        }

        session_regenerate_id(true);
        flash_set('success', 'Security settings updated successfully.');
        redirect('admin/index.php?tab=security');
        break;

    default:
        flash_set('error', 'Unknown admin action.');
        redirect('admin/index.php');
}

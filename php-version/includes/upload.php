<?php
/**
 * SECRET.AI - Secure Image & Logo Upload Handler
 */

function upload_error_message(int $errorCode): string
{
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'The uploaded file exceeds the maximum allowed file size.';
        case UPLOAD_ERR_PARTIAL:
            return 'The file was only partially uploaded. Please try again.';
        case UPLOAD_ERR_NO_FILE:
            return 'No file was selected for upload.';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Server temporary folder is missing.';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Failed to write file to disk. Check folder permissions.';
        case UPLOAD_ERR_EXTENSION:
            return 'A server extension stopped the file upload.';
        default:
            return 'An unknown error occurred during file upload.';
    }
}

function sanitize_svg_content(string $svg): ?string
{
    if (stripos($svg, '<svg') === false) {
        return null;
    }

    // Reject script/dangerous constructs immediately
    $forbidden = array(
        '/<script\b/i',
        '/<foreignObject\b/i',
        '/<iframe\b/i',
        '/<object\b/i',
        '/<embed\b/i',
        '/<applet\b/i',
        '/<!ENTITY\b/i',
        '/<!DOCTYPE\b/i',
        '/\bon[a-z]+\s*=/i',
        '/javascript\s*:/i',
        '/vbscript\s*:/i',
        '/data\s*:\s*text\/html/i',
    );
    foreach ($forbidden as $pattern) {
        if (preg_match($pattern, $svg)) {
            return null;
        }
    }

    // Remove XML prolog and any PHP tags cleanly
    $svg = preg_replace('/<\?xml[^>]*\?>/i', '', $svg);
    $svg = preg_replace('/<\?(?:php|=)?[\s\S]*?\?>/i', '', (string)$svg);
    $svg = str_ireplace(array('<?php', '<?=', '<?'), '', (string)$svg);

    return trim($svg);
}

/**
 * Validate and move an uploaded project image or logo into uploads/.
 *
 * @return array{ok:bool, path?:string, error?:string}
 */
function handle_image_upload(array $file, string $subDir = 'projects', bool $allowSvg = false, ?int $maxBytes = null): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return array('ok' => false, 'error' => 'Invalid file upload payload.');
    }

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        return array('ok' => false, 'error' => upload_error_message((int)$file['error']));
    }

    if ($maxBytes === null) {
        $maxBytes = ($subDir === 'logo')
            ? (defined('MAX_LOGO_BYTES') ? MAX_LOGO_BYTES : 4 * 1024 * 1024)
            : (defined('MAX_PROJECT_IMAGE_BYTES') ? MAX_PROJECT_IMAGE_BYTES : 10 * 1024 * 1024);
    }

    $size = isset($file['size']) ? (int)$file['size'] : 0;
    if ($size <= 0 || $size > $maxBytes) {
        $mb = round($maxBytes / (1024 * 1024), 1);
        return array('ok' => false, 'error' => 'File must be smaller than ' . $mb . ' MB.');
    }

    $tmpPath = (string)$file['tmp_name'];
    if (!is_uploaded_file($tmpPath)) {
        return array('ok' => false, 'error' => 'Invalid uploaded file source.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = strtolower((string)$finfo->file($tmpPath));

    $allowed = array(
        'image/jpeg' => 'jpg',
        'image/jpg'  => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    );
    if ($allowSvg) {
        $allowed['image/svg+xml'] = 'svg';
        $allowed['text/xml'] = 'svg';
        $allowed['text/plain'] = 'svg';
    }

    if (!isset($allowed[$mime])) {
        $formats = $allowSvg ? 'JPG, PNG, WEBP, or SVG' : 'JPG, PNG, or WEBP';
        return array('ok' => false, 'error' => 'Unsupported image type. Please upload ' . $formats . '.');
    }

    $ext = $allowed[$mime];
    $origExt = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if ($ext === 'svg' && $origExt !== 'svg') {
        return array('ok' => false, 'error' => 'Unsupported image type. Please upload JPG, PNG, WEBP, or SVG.');
    }

    $targetFolder = ($subDir === 'logo') ? 'uploads/logo' : 'uploads/projects';
    $absFolder = SECRETAI_ROOT . '/' . $targetFolder;
    if (!is_dir($absFolder)) {
        if (!mkdir($absFolder, 0755, true) && !is_dir($absFolder)) {
            return array('ok' => false, 'error' => 'Could not create upload directory on server.');
        }
    }

    $filename = ($subDir === 'logo' ? 'logo-' : 'img-') . bin2hex(random_bytes(12)) . '.' . $ext;
    $absTarget = $absFolder . '/' . $filename;
    $relTarget = $targetFolder . '/' . $filename;

    if ($ext === 'svg') {
        $rawSvg = file_get_contents($tmpPath);
        if ($rawSvg === false) {
            return array('ok' => false, 'error' => 'Could not read uploaded SVG file.');
        }
        $cleanSvg = sanitize_svg_content($rawSvg);
        if ($cleanSvg === null) {
            return array('ok' => false, 'error' => 'SVG file contains disallowed elements or is invalid.');
        }
        if (file_put_contents($absTarget, $cleanSvg) === false) {
            return array('ok' => false, 'error' => 'Failed to save uploaded logo file.');
        }
        @chmod($absTarget, 0644);
        return array('ok' => true, 'path' => $relTarget);
    }

    // Verify genuine raster image data
    $imageInfo = @getimagesize($tmpPath);
    if ($imageInfo === false) {
        return array('ok' => false, 'error' => 'The uploaded file is not a valid image.');
    }

    if (!move_uploaded_file($tmpPath, $absTarget)) {
        return array('ok' => false, 'error' => 'Failed to move uploaded file into storage.');
    }
    @chmod($absTarget, 0644);

    return array('ok' => true, 'path' => $relTarget);
}

/**
 * Safely delete an uploaded file inside uploads/ (never deletes outside uploads/).
 */
function safe_delete_upload(string $relativePath): void
{
    $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
    if ($clean === '' || !str_starts_with_compat($clean, 'uploads/')) {
        return;
    }
    if (strpos($clean, '..') !== false) {
        return;
    }
    // Never delete bundled seed assets if user replaces one? Actually allow deleting replaced uploads freely,
    // except let's keep seed files safely protected? Better: only skip if file doesn't exist.
    $abs = SECRETAI_ROOT . '/' . $clean;
    if (is_file($abs)) {
        @unlink($abs);
    }
}

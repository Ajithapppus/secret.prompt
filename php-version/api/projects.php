<?php
/**
 * SECRET.AI - Public Projects JSON Endpoint
 * Returns published projects with dynamic sequential numbering.
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

$status = db_status();
if (!$status['connected'] || !$status['installed']) {
    json_response(array('ok' => false, 'error' => 'Database is not initialized yet.', 'projects' => array()), 503);
}

$projects = get_published_projects();
$payload = array();
foreach ($projects as $p) {
    $payload[] = array(
        'id'                => (int)$p['id'],
        'display_number'    => (int)$p['display_number'],
        'display_label'     => (string)$p['display_label'],
        'project_number'    => (int)$p['project_number'],
        'project_name'      => (string)$p['project_name'],
        'before_image_url'  => asset_url((string)$p['before_image_path']),
        'after_image_url'   => asset_url((string)$p['after_image_path']),
        'ai_prompt'         => (string)$p['ai_prompt'],
        'description'       => (string)(isset($p['description']) ? $p['description'] : ''),
        'updated_at'        => (string)$p['updated_at'],
    );
}

json_response(array(
    'ok'       => true,
    'count'    => count($payload),
    'projects' => $payload,
));

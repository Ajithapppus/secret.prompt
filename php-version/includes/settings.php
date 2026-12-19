<?php
/**
 * SECRET.AI - Website Settings Repository
 */

function default_settings(): array
{
    return array(
        'id'                  => 1,
        'website_name'        => 'SECRET.AI',
        'tagline'             => 'Luxury AI Image Atelier',
        'logo_path'           => 'assets/images/secret-ai-logo.png',
        'instagram_url'       => 'https://www.instagram.com/secret_tech.ai?fqnt=MW93MXI0MXRmenVtOA==',
        'whatsapp_number'     => '917736707073',
        'whatsapp_message'    => 'Hello SECRET.AI, I would like to inquire about an AI image transformation.',
        'contact_email'       => 'ajithappus207@gmail.com',
        'contact_phone'       => '+91 77367 07073',
        'contact_location'    => 'Kerala, India — Worldwide Commissions',
        'website_description' => 'SECRET.AI is a luxury creative showcase dedicated to high-craft AI image transformations, editorial retouching, and prompt-driven visual artistry.',
        'hero_heading'        => 'See The Power of AI Transformation',
        'hero_subheading'     => 'Explore stunning AI transformations. Compare the Before and After results with interactive image sliders.',
        'about_heading'       => 'Where Vision Meets Artificial Intelligence',
        'about_body'          => 'Every image holds hidden atmosphere, light, and drama. At SECRET.AI, we transform everyday photographs into museum-grade visuals through precision prompt engineering, custom AI workflows, and artistic color direction — then share the exact prompts behind the transformation.',
    );
}

function get_website_settings(): array
{
    $defaults = default_settings();
    try {
        $pdo = get_db();
        $row = $pdo->query('SELECT * FROM website_settings WHERE id = 1 LIMIT 1')->fetch();
        if (!$row) {
            return $defaults;
        }
        return array_merge($defaults, $row);
    } catch (Throwable $e) {
        error_log('SECRET.AI settings load error: ' . $e->getMessage());
        return $defaults;
    }
}

function update_website_settings(array $data): bool
{
    $pdo = get_db();
    $allowedFields = array(
        'website_name',
        'tagline',
        'logo_path',
        'instagram_url',
        'whatsapp_number',
        'whatsapp_message',
        'contact_email',
        'contact_phone',
        'contact_location',
        'website_description',
        'hero_heading',
        'hero_subheading',
        'about_heading',
        'about_body',
    );

    $sets = array();
    $params = array();
    foreach ($allowedFields as $field) {
        if (array_key_exists($field, $data)) {
            $sets[] = "`$field` = :$field";
            $params[":$field"] = $data[$field];
        }
    }

    if (empty($sets)) {
        return true;
    }

    // Ensure singleton row exists
    $exists = (int)$pdo->query('SELECT COUNT(*) FROM website_settings WHERE id = 1')->fetchColumn();
    if ($exists === 0) {
        $pdo->prepare('INSERT INTO website_settings (id, website_name, website_description, hero_subheading, about_body) VALUES (1, :name, :desc, :hero, :about)')
            ->execute(array(
                ':name'  => 'SECRET.AI',
                ':desc'  => default_settings()['website_description'],
                ':hero'  => default_settings()['hero_subheading'],
                ':about' => default_settings()['about_body'],
            ));
    }

    $sql = 'UPDATE website_settings SET ' . implode(', ', $sets) . ' WHERE id = 1';
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}

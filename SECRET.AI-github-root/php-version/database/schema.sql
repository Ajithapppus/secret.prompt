-- ============================================================================
-- SECRET.AI - MySQL Database Schema
-- Compatible with MySQL 5.7+, MySQL 8.0+, and MariaDB 10.3+ (GoDaddy cPanel)
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ----------------------------------------------------------------------------
-- 1. Admins Table
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'admin',
  `last_login_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admins_username` (`username`),
  UNIQUE KEY `uniq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Projects Table
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `projects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_number` INT UNSIGNED NOT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `project_name` VARCHAR(200) NOT NULL,
  `before_image_path` VARCHAR(500) NOT NULL,
  `after_image_path` VARCHAR(500) NOT NULL,
  `ai_prompt` LONGTEXT NOT NULL,
  `description` TEXT NULL,
  `status` ENUM('published', 'draft') NOT NULL DEFAULT 'published',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_projects_status_sort` (`status`, `sort_order`, `id`),
  KEY `idx_projects_number` (`project_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Website Settings Table (singleton row id = 1)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `website_settings` (
  `id` TINYINT UNSIGNED NOT NULL,
  `website_name` VARCHAR(120) NOT NULL DEFAULT 'SECRET.AI',
  `tagline` VARCHAR(160) NOT NULL DEFAULT 'Luxury AI Image Transformations',
  `logo_path` VARCHAR(500) NOT NULL DEFAULT 'assets/images/secret-ai-logo.png',
  `instagram_url` VARCHAR(500) NOT NULL DEFAULT 'https://www.instagram.com/secret_tech.ai?fqnt=MW93MXI0MXRmenVtOA==',
  `whatsapp_number` VARCHAR(30) NOT NULL DEFAULT '917736707073',
  `whatsapp_message` VARCHAR(300) NOT NULL DEFAULT 'Hello SECRET.AI, I would like to inquire about an AI image transformation.',
  `contact_email` VARCHAR(191) NOT NULL DEFAULT 'ajithappus207@gmail.com',
  `contact_phone` VARCHAR(40) NOT NULL DEFAULT '+91 77367 07073',
  `contact_location` VARCHAR(160) NOT NULL DEFAULT 'Kerala, India — Working Worldwide',
  `website_description` TEXT NOT NULL,
  `hero_heading` VARCHAR(200) NOT NULL DEFAULT 'See The Power of AI Transformation',
  `hero_subheading` TEXT NOT NULL,
  `about_heading` VARCHAR(200) NOT NULL DEFAULT 'Where Vision Meets Artificial Intelligence',
  `about_body` TEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Password Resets Table (secure hashed single-use recovery tokens)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_password_resets_token` (`token_hash`),
  KEY `idx_password_resets_admin` (`admin_id`),
  CONSTRAINT `fk_password_resets_admin`
    FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Login Attempts Table (rate limiting / brute-force protection)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(45) NOT NULL,
  `username` VARCHAR(100) NOT NULL DEFAULT '',
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_ip_time` (`ip_address`, `attempted_at`),
  KEY `idx_login_attempts_user_time` (`username`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Default Website Settings
-- ----------------------------------------------------------------------------
INSERT INTO `website_settings` (
  `id`,
  `website_name`,
  `tagline`,
  `logo_path`,
  `instagram_url`,
  `whatsapp_number`,
  `whatsapp_message`,
  `contact_email`,
  `contact_phone`,
  `contact_location`,
  `website_description`,
  `hero_heading`,
  `hero_subheading`,
  `about_heading`,
  `about_body`
) VALUES (
  1,
  'SECRET.AI',
  'Luxury AI Image Atelier',
  'assets/images/secret-ai-logo.png',
  'https://www.instagram.com/secret_tech.ai?fqnt=MW93MXI0MXRmenVtOA==',
  '917736707073',
  'Hello SECRET.AI, I would like to inquire about an AI image transformation.',
  'ajithappus207@gmail.com',
  '+91 77367 07073',
  'Kerala, India — Worldwide Commissions',
  'SECRET.AI is a luxury creative showcase dedicated to high-craft AI image transformations, editorial retouching, and prompt-driven visual artistry.',
  'See The Power of AI Transformation',
  'Explore stunning AI transformations. Compare the Before and After results with interactive image sliders.',
  'Where Vision Meets Artificial Intelligence',
  'Every image holds hidden atmosphere, light, and drama. At SECRET.AI, we transform everyday photographs into museum-grade visuals through precision prompt engineering, custom AI workflows, and artistic color direction — then share the exact prompts behind the transformation.'
) ON DUPLICATE KEY UPDATE `id` = `id`;

-- ----------------------------------------------------------------------------
-- Starter Showcase Projects (only inserted if projects table is empty)
-- NOTE: Admin account is created securely through install.php (no hardcoded password).
-- ----------------------------------------------------------------------------
INSERT INTO `projects` (`project_number`, `sort_order`, `project_name`, `before_image_path`, `after_image_path`, `ai_prompt`, `description`, `status`)
SELECT * FROM (
  SELECT
    1 AS `project_number`,
    1 AS `sort_order`,
    'Ponmudi Sunrise Transformation' AS `project_name`,
    'uploads/projects/seed-01-before.jpg' AS `before_image_path`,
    'uploads/projects/seed-01-after.jpg' AS `after_image_path`,
    'Transform this misty Ponmudi mountain road into a breathtaking golden-hour sunrise scene. Preserve exact hill contours, road curve, and vegetation. Replace the flat overcast sky with warm glowing amber, honey gold, and soft rose clouds breaking over the horizon. Add volumetric golden sunbeams cutting through low valley mist, rich cinematic contrast, natural emerald highlights on the hills, ultra-detailed editorial landscape photography, 8K RAW look.' AS `ai_prompt`,
    'Flat pre-dawn overcast smartphone shot elevated into a radiant golden-hour editorial landscape over the hills of Ponmudi, Kerala.' AS `description`,
    'published' AS `status`
  UNION ALL
  SELECT
    2, 2,
    'AI Fashion Photography',
    'uploads/projects/seed-02-before.jpg',
    'uploads/projects/seed-02-after.jpg',
    'Convert this studio portrait into a luxury high-fashion editorial campaign photograph. Keep the exact model pose, facial identity, expression, and tailored black blazer. Replace the plain light-gray backdrop with a deep obsidian charcoal studio background illuminated by subtle warm metallic gold rim light and sculpted directional key lighting. Add crisp magazine-grade fabric texture, subtle film grain, refined luminous skin tones, Vogue luxury aesthetic.' AS `ai_prompt`,
    'Everyday flat studio lighting reimagined as an editorial black-and-gold luxury fashion campaign.' ,
    'published'
  UNION ALL
  SELECT
    3, 3,
    'Mountain Landscape Enhancement',
    'uploads/projects/seed-03-before.jpg',
    'uploads/projects/seed-03-after.jpg',
    'Enhance this overcast alpine lake photograph into a dramatic luxury nature masterpiece while keeping the exact mountain peak, shoreline, pine trees, and lake reflection geometry. Introduce warm sunset alpenglow striking the snow-capped summit, deep sapphire-and-gold twilight sky with textured clouds, glassy mirror reflection on the calm water, micro-contrast across rocky ridges, rich natural color grading, National Geographic quality.' AS `ai_prompt`,
    'Midday overcast alpine snapshot transformed into dramatic alpenglow perfection with razor-sharp reflections.',
    'published'
  UNION ALL
  SELECT
    4, 4,
    'Professional Product Photography',
    'uploads/projects/seed-04-before.jpg',
    'uploads/projects/seed-04-after.jpg',
    'Transform this plain perfume bottle snapshot into an ultra-luxury commercial studio product photograph. Preserve the exact square smoked-glass bottle shape and matte black cap with no text. Place it on wet black obsidian stone with crisp mirror reflections, sculpted warm metallic gold backlighting, delicate floating golden mist and subtle light flares, dramatic chiaroscuro shadows, high-end luxury fragrance campaign photography.' AS `ai_prompt`,
    'A simple concrete tabletop shot elevated to a flagship luxury fragrance studio commercial.',
    'published'
  UNION ALL
  SELECT
    5, 5,
    'AI Image Enhancement',
    'uploads/projects/seed-05-before.jpg',
    'uploads/projects/seed-05-after.jpg',
    'Upgrade this overcast dusk automotive photo into a breathtaking cinematic night showcase. Keep the exact sports car silhouette, angle, wheels, and city buildings. Transform the sky into deep moody twilight blue-black, add warm amber-gold architectural reflections across the sleek matte body and glossy wet asphalt, sharp LED headlight glow, subtle atmospheric haze, ultra-crisp 8K automotive magazine finish.' AS `ai_prompt`,
    'Dim overcast street frame enhanced into a gleaming cinematic luxury automotive night portrait.',
    'published'
  UNION ALL
  SELECT
    6, 6,
    'Travel Photography Transformation',
    'uploads/projects/seed-06-before.jpg',
    'uploads/projects/seed-06-after.jpg',
    'Reimagine this hazy Mediterranean cliffside village photo as a stunning golden-hour postcard photograph. Preserve the exact terraced white and terracotta houses, coastline, and cliffs. Bath the hillside in warm luminous late-afternoon sunlight, turn the sea into rich deep turquoise with sparkling golden sun highlights, add glowing warm amber window lights starting to twinkle across the village, vibrant pastel sunset sky, sharp luxury travel editorial style.' AS `ai_prompt`,
    'Washed-out coastal travel snapshot revived with warm Mediterranean sunset light and luminous water.',
    'published'
) AS seed_data
WHERE NOT EXISTS (SELECT 1 FROM `projects` LIMIT 1);

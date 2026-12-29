-- FlowCheck: apply the database updates from migrations 2026_12_05 to 2026_12_31
-- by hand (phpMyAdmin > SQL). Only adds what is missing; safe to run again.

ALTER TABLE organisations MODIFY industry VARCHAR(40) NOT NULL DEFAULT 'other';

ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login_at TIMESTAMP NULL AFTER remember_token;

ALTER TABLE vendors
  ADD COLUMN IF NOT EXISTS pacra_number VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS ownership_category VARCHAR(30) NOT NULL DEFAULT 'local',
  ADD COLUMN IF NOT EXISTS citizen_ownership_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS supplier_category VARCHAR(20) NOT NULL DEFAULT 'core',
  ADD COLUMN IF NOT EXISTS province VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS ncc_grade VARCHAR(255) NULL;

ALTER TABLE purchase_requests ADD COLUMN IF NOT EXISTS site VARCHAR(255) NULL;
ALTER TABLE boq_items ADD COLUMN IF NOT EXISTS category VARCHAR(255) NOT NULL DEFAULT 'General';
ALTER TABLE tender_submissions
  ADD COLUMN IF NOT EXISTS bid_amount DECIMAL(15,2) NULL,
  ADD COLUMN IF NOT EXISTS status VARCHAR(20) NOT NULL DEFAULT 'submitted';

CREATE TABLE IF NOT EXISTS waitlist_signups (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL,
  phone VARCHAR(255) NULL,
  company VARCHAR(255) NOT NULL,
  role VARCHAR(255) NULL,
  sector VARCHAR(40) NULL,
  company_size VARCHAR(40) NULL,
  pain_point TEXT NULL,
  source VARCHAR(60) NULL,
  wants_demo TINYINT(1) NOT NULL DEFAULT 0,
  demo_date DATE NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  KEY waitlist_signups_email_index (email)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE waitlist_signups ADD COLUMN IF NOT EXISTS demo_date DATE NULL AFTER wants_demo;

CREATE TABLE IF NOT EXISTS site_visits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  visitor_hash CHAR(64) NOT NULL,
  path VARCHAR(255) NOT NULL,
  referrer_host VARCHAR(120) NULL,
  utm_source VARCHAR(60) NULL,
  device VARCHAR(10) NOT NULL,
  browser VARCHAR(30) NULL,
  country VARCHAR(2) NULL,
  user_id CHAR(36) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY site_visits_created_at_index (created_at),
  KEY site_visits_visitor_hash_created_at_index (visitor_hash, created_at)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  queue VARCHAR(255) NOT NULL,
  payload LONGTEXT NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL,
  reserved_at INT UNSIGNED NULL,
  available_at INT UNSIGNED NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  KEY jobs_queue_index (queue)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS failed_jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  uuid VARCHAR(255) NOT NULL,
  connection TEXT NOT NULL,
  queue TEXT NOT NULL,
  payload LONGTEXT NOT NULL,
  exception LONGTEXT NOT NULL,
  failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY failed_jobs_uuid_unique (uuid)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_access_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tokenable_type VARCHAR(255) NOT NULL,
  tokenable_id CHAR(36) NOT NULL,
  name VARCHAR(255) NOT NULL,
  token VARCHAR(64) NOT NULL,
  abilities TEXT NULL,
  last_used_at TIMESTAMP NULL,
  expires_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY personal_access_tokens_token_unique (token),
  KEY personal_access_tokens_tokenable_type_tokenable_id_index (tokenable_type, tokenable_id)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Budget step: remembers which budget line Finance reserved.
ALTER TABLE purchase_requests ADD COLUMN IF NOT EXISTS budget_line_id CHAR(36) NULL;

-- Password resets, Smart Invoice Mark ID, and the staff "requester" role.
CREATE TABLE IF NOT EXISTS password_reset_tokens (
  email VARCHAR(255) NOT NULL PRIMARY KEY,
  token VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE invoices ADD COLUMN IF NOT EXISTS smart_invoice_mark_id VARCHAR(100) NULL;
INSERT INTO roles (name, guard_name, created_at, updated_at)
SELECT 'requester', 'web', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'requester' AND guard_name = 'web');
INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT p.id, r.id FROM permissions p JOIN roles r ON r.name = 'requester' AND r.guard_name = 'web'
WHERE p.name IN ('create_purchase_requests','view_purchase_requests','update_purchase_requests','submit_purchase_requests');
DELETE FROM cache WHERE `key` LIKE '%spatie.permission.cache%';

-- Record them as applied so a later "php artisan migrate" skips them.
INSERT INTO migrations (migration, batch)
SELECT m.name, (SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations)
FROM (SELECT '2026_12_05_000001_create_infrastructure_tables' AS name
      UNION ALL SELECT '2026_12_05_000002_align_schema_with_application'
      UNION ALL SELECT '2026_12_06_000001_create_site_visits_table'
      UNION ALL SELECT '2026_12_29_000001_add_demo_date_to_waitlist_signups'
      UNION ALL SELECT '2026_12_30_000001_add_budget_line_to_purchase_requests'
      UNION ALL SELECT '2026_12_31_000001_mvp_readiness') m
WHERE m.name NOT IN (SELECT migration FROM migrations);

-- ============================================================
-- Add a NEW CLIENT COMPANY and its administrator (phpMyAdmin)
-- ============================================================
-- 1. In phpMyAdmin, select the FlowCheck database and open the SQL tab.
-- 2. Change the five values below, paste the whole script, click Go.
-- 3. Copy the activation link from the result and send it to the
--    administrator (email or WhatsApp). They open it, choose a password
--    and are logged in. They can then invite their own staff from
--    Settings -> Users.
-- ============================================================

SET @company  = 'Kafue Forge & Engineering Ltd';   -- registered company name
SET @industry = 'mining';      -- mining, construction, logistics, energy, manufacturing, agriculture, other
SET @plan     = 'Professional'; -- Starter, Professional or Enterprise
SET @name     = 'Mary Banda';   -- administrator's full name
SET @email    = 'mary@kafueforge.co.zm';

SET @site     = 'https://flowcheck.site';

-- ---- nothing to change below this line ----------------------------------
SET @org_id  = UUID();
SET @user_id = UUID();
SET @token   = SHA2(CONCAT(UUID(), RAND(), NOW(6)), 256);
SET @slug    = CONCAT(TRIM(BOTH '-' FROM LOWER(REGEXP_REPLACE(@company, '[^A-Za-z0-9]+', '-'))), '-', LEFT(REPLACE(@org_id, '-', ''), 6));

INSERT INTO organisations (id, name, slug, plan_id, industry, country, currency, settings, created_at, updated_at)
VALUES (@org_id, @company, @slug, (SELECT id FROM plans WHERE name = @plan LIMIT 1), @industry, 'ZM', 'ZMW',
        '{"local_content_target_pct":20,"local_preference_margin":15,"match_tolerance_pct":2}', NOW(), NOW());

INSERT INTO users (id, organisation_id, name, email, password, mfa_enabled, is_active, invitation_token, created_at, updated_at)
VALUES (@user_id, @org_id, @name, LOWER(TRIM(@email)), '!not-set-use-activation-link', 0, 0, @token, NOW(), NOW());

INSERT INTO model_has_roles (role_id, model_type, model_id)
SELECT id, 'App\\Models\\User', @user_id FROM roles WHERE name = 'org_admin' AND guard_name = 'web';

-- Result: check "role" says org_admin, then send the activation link.
SELECT o.name AS company, u.name AS administrator, u.email,
       (SELECT r.name FROM model_has_roles m JOIN roles r ON r.id = m.role_id WHERE m.model_id = u.id LIMIT 1) AS role,
       CONCAT(@site, '/accept-invitation/', @token) AS activation_link
FROM users u JOIN organisations o ON o.id = u.organisation_id
WHERE u.id = @user_id;

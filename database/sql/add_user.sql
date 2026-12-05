-- ============================================================
-- Add a USER to an EXISTING company (phpMyAdmin)
-- ============================================================
-- Easier way: the company's admin logs in and uses Settings -> Users ->
-- Invite User. Use this script only when nobody at the company can log in.
--
-- 1. In phpMyAdmin, select the FlowCheck database and open the SQL tab.
-- 2. Change the values below, paste the whole script, click Go.
-- 3. Send the activation link from the result to the user.
--
-- Roles: org_admin, procurement_manager, procurement_officer,
--        department_head, finance_officer, cfo
-- ============================================================

SET @company_email_domain = 'kafueforge.co.zm'; -- OR leave this and set @company below
SET @company = '';                               -- exact company name, if you prefer
SET @name    = 'John Phiri';
SET @email   = 'john@kafueforge.co.zm';
SET @role    = 'procurement_officer';

SET @site    = 'https://flowcheck.site';

-- ---- nothing to change below this line ----------------------------------
SET @org_id = (
    SELECT id FROM organisations
    WHERE (@company <> '' AND name = @company)
       OR (@company = '' AND id IN (SELECT organisation_id FROM users WHERE email LIKE CONCAT('%@', @company_email_domain)))
    LIMIT 1);
SET @user_id = UUID();
SET @token   = SHA2(CONCAT(UUID(), RAND(), NOW(6)), 256);

INSERT INTO users (id, organisation_id, name, email, password, mfa_enabled, is_active, invitation_token, created_at, updated_at)
SELECT @user_id, @org_id, @name, LOWER(TRIM(@email)), '!not-set-use-activation-link', 0, 0, @token, NOW(), NOW()
FROM DUAL WHERE @org_id IS NOT NULL;

INSERT INTO model_has_roles (role_id, model_type, model_id)
SELECT id, 'App\\Models\\User', @user_id FROM roles
WHERE name = @role AND guard_name = 'web' AND @org_id IS NOT NULL;

-- Result: if this returns no row, the company was not found.
SELECT o.name AS company, u.name, u.email,
       (SELECT r.name FROM model_has_roles m JOIN roles r ON r.id = m.role_id WHERE m.model_id = u.id LIMIT 1) AS role,
       CONCAT(@site, '/accept-invitation/', @token) AS activation_link
FROM users u JOIN organisations o ON o.id = u.organisation_id
WHERE u.id = @user_id;

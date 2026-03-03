-- Migration: Add IT Support role with manage_companies permission
-- Date: 2025-11-28

\c auth_db;

-- Add manage_companies permission if it doesn't exist
INSERT INTO permissions (name, description)
VALUES ('manage_companies', 'Create, update, and delete companies')
ON CONFLICT (name) DO NOTHING;

-- Add IT Support role if it doesn't exist
INSERT INTO roles (name, description)
VALUES ('it_support', 'IT Support - Manage companies and system configurations')
ON CONFLICT (name) DO NOTHING;

-- Assign manage_companies permission to IT Support role
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r, permissions p
WHERE r.name = 'it_support' AND p.name = 'manage_companies'
ON CONFLICT (role_id, permission_id) DO NOTHING;

-- Also assign manage_companies permission to super_admin (if not already)
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r, permissions p
WHERE r.name = 'super_admin' AND p.name = 'manage_companies'
ON CONFLICT (role_id, permission_id) DO NOTHING;

-- Also assign manage_companies permission to compliance_manager (if not already)
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r, permissions p
WHERE r.name = 'compliance_manager' AND p.name = 'manage_companies'
ON CONFLICT (role_id, permission_id) DO NOTHING;

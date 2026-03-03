-- Migration: Add Companies and Reporter Types Tables
-- Date: 2025-11-02
-- Description: Create companies and reporter_types tables in settings_db and add references in reports table

-- ============================================
-- SETTINGS DATABASE - Companies
-- ============================================
\c settings_db;

-- Companies table
CREATE TABLE IF NOT EXISTS companies (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    is_active BOOLEAN DEFAULT true,
    display_order INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed companies from existing form options
INSERT INTO companies (code, name, display_order) VALUES
('ACME', 'ACME-Acme Corporation', 1),
('BETA', 'BETA-Beta Industries LLC', 2),
('GAMMA', 'GAMMA-Gamma Solutions Inc', 3),
('DELTA', 'DELTA-Delta Capital Investment LLC', 4),
('EPSI', 'EPSI-Epsilon Engineering LLC', 5),
('ZETA', 'ZETA-Zeta Medical Services LLC', 6),
('ETA', 'ETA-Eta Paper Industries LLC', 7),
('THETA', 'THETA-Theta Pipeline Services', 8),
('IOTA', 'IOTA-Iota Transport', 9),
('KAPPA', 'KAPPA-Kappa Facility Management', 10),
('LAMDA', 'LAMDA-Lambda Decor Factory', 11),
('MU', 'MU-Mu Recruitment LLC', 12),
('NU', 'NU-Nu Medical Supplies LLC', 13),
('XI', 'XI-Xi Cleaning & Environmental', 14),
('OMICR', 'OMICR-Omicron Holdings', 15),
('PI', 'PI-Pi Landscape Contracting LLC', 16),
('RHO', 'RHO-Rho Cement Factory LLC', 17),
('SIGMA', 'SIGMA-Sigma Chemicals Factory LLC', 18),
('TAU', 'TAU-Tau Rebar Factory L.L.C.', 19),
('UPSI', 'UPSI-Upsilon Facilities Management LLC', 20),
('OTHER', 'Other', 21),
('PREFER_NOT_TO_SAY', 'Prefer not to say', 22)
ON CONFLICT (code) DO NOTHING;

-- Create indexes
CREATE INDEX IF NOT EXISTS idx_companies_is_active ON companies(is_active);
CREATE INDEX IF NOT EXISTS idx_companies_display_order ON companies(display_order);

-- Update trigger for companies
CREATE TRIGGER update_companies_updated_at
BEFORE UPDATE ON companies
FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- ============================================
-- SETTINGS DATABASE - Reporter Types
-- ============================================

-- Reporter types table
CREATE TABLE IF NOT EXISTS reporter_types (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    is_active BOOLEAN DEFAULT true,
    display_order INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed reporter types from existing form options
INSERT INTO reporter_types (code, name, display_order) VALUES
('EMPLOYEE', 'An Employee', 1),
('SUBCONTRACTOR', 'A Sub-contracted staff', 2),
('VENDOR', 'A Vendor / Supplier', 3),
('CUSTOMER', 'A Customer', 4),
('OTHER', 'Other', 5)
ON CONFLICT (code) DO NOTHING;

-- Create indexes
CREATE INDEX IF NOT EXISTS idx_reporter_types_is_active ON reporter_types(is_active);
CREATE INDEX IF NOT EXISTS idx_reporter_types_display_order ON reporter_types(display_order);

-- Update trigger for reporter_types
CREATE TRIGGER update_reporter_types_updated_at
BEFORE UPDATE ON reporter_types
FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- ============================================
-- REPORT DATABASE - Add References
-- ============================================
\c report_db;

-- Add company_id and reporter_type_id columns to reports table
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.columns
                   WHERE table_name = 'reports' AND column_name = 'company_id') THEN
        ALTER TABLE reports ADD COLUMN company_id INTEGER;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM information_schema.columns
                   WHERE table_name = 'reports' AND column_name = 'reporter_type_id') THEN
        ALTER TABLE reports ADD COLUMN reporter_type_id INTEGER;
    END IF;
END $$;

-- Create indexes for filtering performance
CREATE INDEX IF NOT EXISTS idx_reports_company_id ON reports(company_id);
CREATE INDEX IF NOT EXISTS idx_reports_reporter_type_id ON reports(reporter_type_id);

-- Add comments for documentation
COMMENT ON COLUMN reports.company_id IS 'Reference to companies.id in settings_db (application-level FK)';
COMMENT ON COLUMN reports.reporter_type_id IS 'Reference to reporter_types.id in settings_db (application-level FK)';

-- Note: PostgreSQL doesn't support cross-database foreign keys
-- Referential integrity will be enforced at the application level

-- Settings Database Schema
\c settings_db;

-- Platform settings table
CREATE TABLE settings (
    id SERIAL PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type VARCHAR(50) DEFAULT 'string',
    description TEXT,
    is_public BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, setting_type, description, is_public) VALUES
('org_name', 'Your Organization', 'string', 'Organization name', true),
('platform_name', 'SpeakUp', 'string', 'Platform name', true),
('default_language', 'en', 'string', 'Default language', true),
('supported_languages', '["en","ar","fr","es"]', 'json', 'Supported languages', true),
('report_number_length', '8', 'integer', 'Report number length', false),
('max_file_size', '10485760', 'integer', 'Maximum file size in bytes', true),
('allowed_file_types', '["pdf","jpg","jpeg","png","doc","docx"]', 'json', 'Allowed file types', true),
('response_time_sla', '168', 'integer', 'Response time SLA in hours', false),
('enable_email_notifications', 'true', 'boolean', 'Enable email notifications', false),
('enable_anonymous_reports', 'true', 'boolean', 'Allow anonymous reporting', true);

-- Languages table
CREATE TABLE languages (
    id SERIAL PRIMARY KEY,
    code VARCHAR(10) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    native_name VARCHAR(100) NOT NULL,
    is_active BOOLEAN DEFAULT true,
    is_rtl BOOLEAN DEFAULT false,
    order_index INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert supported languages
INSERT INTO languages (code, name, native_name, is_active, is_rtl, order_index) VALUES
('en', 'English', 'English', true, false, 1),
('ar', 'Arabic', 'العربية', true, true, 2),
('fr', 'French', 'Français', true, false, 3),
('es', 'Spanish', 'Español', true, false, 4),
('de', 'German', 'Deutsch', true, false, 5);

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Trigger
CREATE TRIGGER update_settings_updated_at BEFORE UPDATE ON settings
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

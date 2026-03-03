-- Create settings table for storing system configuration
CREATE TABLE IF NOT EXISTS settings (
    id SERIAL PRIMARY KEY,
    key VARCHAR(255) UNIQUE NOT NULL,
    value TEXT,
    category VARCHAR(100) DEFAULT 'general',
    type VARCHAR(50) DEFAULT 'string',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INTEGER REFERENCES users(id),
    updated_by INTEGER REFERENCES users(id)
);

-- Create index for faster lookups
CREATE INDEX idx_settings_key ON settings(key);
CREATE INDEX idx_settings_category ON settings(category);

-- Insert default settings
INSERT INTO settings (key, value, category, type, description) VALUES
    ('platform_name', 'SpeakUp', 'general', 'string', 'Platform display name'),
    ('organization_name', 'Your Organization', 'general', 'string', 'Organization name'),
    ('support_email', 'support@example.com', 'general', 'string', 'Support email address'),
    ('max_file_size', '10485760', 'general', 'integer', 'Maximum file upload size in bytes'),
    ('session_timeout', '3600', 'security', 'integer', 'Session timeout in seconds'),
    ('password_min_length', '8', 'security', 'integer', 'Minimum password length'),
    ('max_login_attempts', '5', 'security', 'integer', 'Maximum failed login attempts'),
    ('lockout_duration', '30', 'security', 'integer', 'Account lockout duration in minutes')
ON CONFLICT (key) DO NOTHING;
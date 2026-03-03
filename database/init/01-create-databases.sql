-- Create all databases for microservices
-- This script runs automatically when PostgreSQL container starts

-- Auth Database
CREATE DATABASE auth_db;

-- Report Database
CREATE DATABASE report_db;

-- Message Database
CREATE DATABASE message_db;

-- File Database
CREATE DATABASE file_db;

-- Notification Database
CREATE DATABASE notification_db;

-- Settings Database
CREATE DATABASE settings_db;

-- Form Builder Database
CREATE DATABASE form_db;

-- Grant privileges
GRANT ALL PRIVILEGES ON DATABASE auth_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE report_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE message_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE file_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE notification_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE settings_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE form_db TO postgres;

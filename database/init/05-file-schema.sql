-- File Database Schema
\c file_db;

-- Files table
CREATE TABLE files (
    id SERIAL PRIMARY KEY,
    report_id INTEGER NOT NULL,
    original_name VARCHAR(500) NOT NULL,
    stored_name VARCHAR(500) NOT NULL,
    file_path TEXT NOT NULL,
    mime_type VARCHAR(100),
    file_size BIGINT,
    file_extension VARCHAR(10),
    uploaded_by_type VARCHAR(20),
    uploaded_by_id INTEGER,
    is_scanned BOOLEAN DEFAULT false,
    scan_result VARCHAR(50),
    scan_date TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Indexes
CREATE INDEX idx_files_report_id ON files(report_id);
CREATE INDEX idx_files_created_at ON files(created_at);

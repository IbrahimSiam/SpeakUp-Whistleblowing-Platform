-- Message Database Schema
\c message_db;

-- Messages table
CREATE TABLE messages (
    id SERIAL PRIMARY KEY,
    report_id INTEGER NOT NULL,
    sender_type VARCHAR(20) NOT NULL,
    sender_id INTEGER,
    sender_name VARCHAR(255),
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT false,
    read_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Message templates table
CREATE TABLE message_templates (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    subject VARCHAR(500),
    body TEXT NOT NULL,
    category VARCHAR(100),
    is_active BOOLEAN DEFAULT true,
    created_by INTEGER,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default templates
INSERT INTO message_templates (name, subject, body, category) VALUES
('Acknowledgment', 'Report Received', 'Thank you for submitting your report. We have received it and will review it shortly.', 'general'),
('Request Info', 'Additional Information Needed', 'We need additional information regarding your report. Please provide more details about...', 'investigation'),
('Update', 'Report Status Update', 'We want to update you on the status of your report. The investigation is currently...', 'status'),
('Closure', 'Report Closed', 'Your report has been reviewed and closed. Here are the findings...', 'closure');

-- Indexes
CREATE INDEX idx_messages_report_id ON messages(report_id);
CREATE INDEX idx_messages_sender_type ON messages(sender_type);
CREATE INDEX idx_messages_is_read ON messages(is_read);
CREATE INDEX idx_messages_created_at ON messages(created_at);

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Trigger
CREATE TRIGGER update_message_templates_updated_at BEFORE UPDATE ON message_templates
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

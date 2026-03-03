-- Report Database Schema
\c report_db;

-- Categories table
CREATE TABLE categories (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    color VARCHAR(7),
    is_active BOOLEAN DEFAULT true,
    order_index INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default categories
INSERT INTO categories (name, description, icon, color, order_index) VALUES
('Fraud or Corruption', 'Financial fraud, bribery, corruption', '💰', '#e74c3c', 1),
('Harassment or Discrimination', 'Workplace harassment, discrimination', '👥', '#9b59b6', 2),
('Safety Violation', 'Health and safety concerns', '⚠️', '#f39c12', 3),
('Environmental Violation', 'Environmental concerns and violations', '🌍', '#27ae60', 4),
('Conflict of Interest', 'Conflicts of interest', '⚖️', '#3498db', 5),
('Theft or Misuse of Assets', 'Asset theft or misuse', '🔒', '#e67e22', 6),
('Data Privacy Breach', 'Data protection violations', '🛡️', '#c0392b', 7),
('Other', 'Other concerns', '📋', '#95a5a6', 8);

-- Reports table
CREATE TABLE reports (
    id SERIAL PRIMARY KEY,
    report_number VARCHAR(8) UNIQUE NOT NULL,
    category_id INTEGER REFERENCES categories(id),
    status VARCHAR(50) DEFAULT 'pending',
    priority VARCHAR(20) DEFAULT 'medium',
    assigned_to INTEGER,
    form_id INTEGER,
    form_version INTEGER,
    language VARCHAR(10) DEFAULT 'en',
    is_anonymous BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    due_date TIMESTAMP,
    closed_at TIMESTAMP
);

-- Report answers table (dynamic form responses)
CREATE TABLE report_answers (
    id SERIAL PRIMARY KEY,
    report_id INTEGER REFERENCES reports(id) ON DELETE CASCADE,
    question_id INTEGER,
    question_key VARCHAR(100) NOT NULL,
    answer TEXT,
    answer_json JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Report timeline table (audit log)
CREATE TABLE report_timeline (
    id SERIAL PRIMARY KEY,
    report_id INTEGER REFERENCES reports(id) ON DELETE CASCADE,
    event_type VARCHAR(50) NOT NULL,
    user_id INTEGER,
    user_name VARCHAR(255),
    description TEXT NOT NULL,
    old_value TEXT,
    new_value TEXT,
    metadata JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Internal notes table (compliance team only)
CREATE TABLE internal_notes (
    id SERIAL PRIMARY KEY,
    report_id INTEGER REFERENCES reports(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL,
    user_name VARCHAR(255) NOT NULL,
    note TEXT NOT NULL,
    is_important BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Report assignments table
CREATE TABLE report_assignments (
    id SERIAL PRIMARY KEY,
    report_id INTEGER REFERENCES reports(id) ON DELETE CASCADE,
    assigned_to INTEGER NOT NULL,
    assigned_by INTEGER NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unassigned_at TIMESTAMP,
    is_active BOOLEAN DEFAULT true
);

-- Report tags table
CREATE TABLE tags (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    color VARCHAR(7) DEFAULT '#95a5a6',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Report tags mapping
CREATE TABLE report_tags (
    report_id INTEGER REFERENCES reports(id) ON DELETE CASCADE,
    tag_id INTEGER REFERENCES tags(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (report_id, tag_id)
);

-- Insert default tags
INSERT INTO tags (name, color) VALUES
('Urgent', '#e74c3c'),
('Financial', '#f39c12'),
('Procurement', '#3498db'),
('HR Related', '#9b59b6'),
('Legal', '#1abc9c'),
('Requires Investigation', '#e67e22');

-- Indexes
CREATE INDEX idx_reports_report_number ON reports(report_number);
CREATE INDEX idx_reports_category_id ON reports(category_id);
CREATE INDEX idx_reports_status ON reports(status);
CREATE INDEX idx_reports_assigned_to ON reports(assigned_to);
CREATE INDEX idx_reports_created_at ON reports(created_at);
CREATE INDEX idx_reports_form_id ON reports(form_id);
CREATE INDEX idx_report_answers_report_id ON report_answers(report_id);
CREATE INDEX idx_report_answers_question_key ON report_answers(question_key);
CREATE INDEX idx_report_timeline_report_id ON report_timeline(report_id);
CREATE INDEX idx_report_timeline_event_type ON report_timeline(event_type);
CREATE INDEX idx_report_timeline_created_at ON report_timeline(created_at);
CREATE INDEX idx_internal_notes_report_id ON internal_notes(report_id);
CREATE INDEX idx_report_assignments_report_id ON report_assignments(report_id);
CREATE INDEX idx_report_assignments_assigned_to ON report_assignments(assigned_to);

-- Triggers
CREATE TRIGGER update_reports_updated_at BEFORE UPDATE ON reports
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_report_answers_updated_at BEFORE UPDATE ON report_answers
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_internal_notes_updated_at BEFORE UPDATE ON internal_notes
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_categories_updated_at BEFORE UPDATE ON categories
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

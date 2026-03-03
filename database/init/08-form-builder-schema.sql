-- Form Builder Database Schema
\c form_db;

-- Forms table
CREATE TABLE forms (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    version INTEGER DEFAULT 1,
    is_active BOOLEAN DEFAULT false,
    status VARCHAR(50) DEFAULT 'draft',
    created_by INTEGER,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    published_at TIMESTAMP
);

-- Only one form can be active at a time
CREATE UNIQUE INDEX idx_active_form ON forms(is_active) WHERE is_active = true;

-- Form sections table (multi-step forms)
CREATE TABLE form_sections (
    id SERIAL PRIMARY KEY,
    form_id INTEGER REFERENCES forms(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    order_index INTEGER NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Form questions table
CREATE TABLE form_questions (
    id SERIAL PRIMARY KEY,
    form_id INTEGER REFERENCES forms(id) ON DELETE CASCADE,
    section_id INTEGER REFERENCES form_sections(id) ON DELETE CASCADE,
    question_key VARCHAR(100) NOT NULL,
    question_type VARCHAR(50) NOT NULL,
    label TEXT NOT NULL,
    placeholder TEXT,
    help_text TEXT,
    is_required BOOLEAN DEFAULT false,
    order_index INTEGER NOT NULL,
    validation_rules JSONB,
    conditional_logic JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(form_id, question_key)
);

-- Question options table (for dropdown, radio, checkbox)
CREATE TABLE form_question_options (
    id SERIAL PRIMARY KEY,
    question_id INTEGER REFERENCES form_questions(id) ON DELETE CASCADE,
    option_value VARCHAR(255) NOT NULL,
    option_label TEXT NOT NULL,
    order_index INTEGER NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Question translations table
CREATE TABLE form_question_translations (
    id SERIAL PRIMARY KEY,
    question_id INTEGER REFERENCES form_questions(id) ON DELETE CASCADE,
    language_code VARCHAR(10) NOT NULL,
    label TEXT NOT NULL,
    placeholder TEXT,
    help_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(question_id, language_code)
);

-- Option translations table
CREATE TABLE form_option_translations (
    id SERIAL PRIMARY KEY,
    option_id INTEGER REFERENCES form_question_options(id) ON DELETE CASCADE,
    language_code VARCHAR(10) NOT NULL,
    option_label TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(option_id, language_code)
);

-- Form version history table
CREATE TABLE form_versions (
    id SERIAL PRIMARY KEY,
    form_id INTEGER REFERENCES forms(id) ON DELETE CASCADE,
    version_number INTEGER NOT NULL,
    snapshot JSONB NOT NULL,
    created_by INTEGER,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(form_id, version_number)
);

-- Indexes
CREATE INDEX idx_forms_is_active ON forms(is_active);
CREATE INDEX idx_forms_status ON forms(status);
CREATE INDEX idx_form_sections_form_id ON form_sections(form_id);
CREATE INDEX idx_form_questions_form_id ON form_questions(form_id);
CREATE INDEX idx_form_questions_section_id ON form_questions(section_id);
CREATE INDEX idx_form_questions_question_key ON form_questions(question_key);
CREATE INDEX idx_question_options_question_id ON form_question_options(question_id);
CREATE INDEX idx_question_translations_question_id ON form_question_translations(question_id);
CREATE INDEX idx_question_translations_language ON form_question_translations(language_code);

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Triggers
CREATE TRIGGER update_forms_updated_at BEFORE UPDATE ON forms
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_form_sections_updated_at BEFORE UPDATE ON form_sections
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_form_questions_updated_at BEFORE UPDATE ON form_questions
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_question_translations_updated_at BEFORE UPDATE ON form_question_translations
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- No default form inserted - forms are created via the Form Builder interface

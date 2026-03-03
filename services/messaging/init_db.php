<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Database\Database;

// Initialize database connection
$db = Database::getConnection();

// Create messages table
$sql = "CREATE TABLE IF NOT EXISTS messages (
    id SERIAL PRIMARY KEY,
    report_id INTEGER NOT NULL,
    sender_type VARCHAR(50) NOT NULL, -- 'reporter' or 'compliance'
    sender_id INTEGER,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

$db->exec($sql);
echo "Messages table created successfully.\n";

// Create message_templates table
$sql = "CREATE TABLE IF NOT EXISTS message_templates (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    body TEXT NOT NULL,
    variables JSON,
    created_by INTEGER,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

$db->exec($sql);
echo "Message templates table created successfully.\n";

// Create indexes
$db->exec("CREATE INDEX IF NOT EXISTS idx_messages_report_id ON messages(report_id)");
$db->exec("CREATE INDEX IF NOT EXISTS idx_messages_sender_type ON messages(sender_type)");
$db->exec("CREATE INDEX IF NOT EXISTS idx_messages_is_read ON messages(is_read)");
echo "Indexes created successfully.\n";

echo "Database initialization completed!\n";
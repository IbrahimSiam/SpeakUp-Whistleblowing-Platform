<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class MessageTemplate
{
    /**
     * Get all templates
     */
    public static function getAll(): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM message_templates WHERE is_active = true ORDER BY name ASC";

        $stmt = $db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Find template by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM message_templates WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find template by name
     */
    public static function findByName(string $name): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM message_templates WHERE name = :name AND is_active = true";

        $stmt = $db->prepare($sql);
        $stmt->execute([':name' => $name]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Create template
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO message_templates (name, subject, body, created_at, updated_at)
                VALUES (:name, :subject, :body, NOW(), NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':name' => $data['name'],
            ':subject' => $data['subject'] ?? null,
            ':body' => $data['body'],
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Update template
     */
    public static function update(int $id, array $data): bool
    {
        $db = Database::getConnection();

        $fields = [];
        $params = [':id' => $id];

        if (isset($data['name'])) {
            $fields[] = "name = :name";
            $params[':name'] = $data['name'];
        }

        if (isset($data['subject'])) {
            $fields[] = "subject = :subject";
            $params[':subject'] = $data['subject'];
        }

        if (isset($data['body'])) {
            $fields[] = "body = :body";
            $params[':body'] = $data['body'];
        }

        if (isset($data['is_active'])) {
            $fields[] = "is_active = :is_active";
            $params[':is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "updated_at = NOW()";

        $sql = "UPDATE message_templates SET " . implode(', ', $fields) . " WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete template (soft delete)
     */
    public static function delete(int $id): bool
    {
        return self::update($id, ['is_active' => false]);
    }

    /**
     * Render template with variables
     */
    public static function render(string $template, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $template = str_replace('{{' . $key . '}}', $value, $template);
        }

        return $template;
    }

    /**
     * Get template by category
     */
    public static function getByCategory(string $category): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM message_templates WHERE category = :category AND is_active = true ORDER BY name ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':category' => $category]);

        return $stmt->fetchAll();
    }
}

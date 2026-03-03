<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Setting
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Get all settings
     */
    public function getAll(): array
    {
        $sql = "SELECT * FROM settings ORDER BY setting_key";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get settings as key-value pairs
     */
    public function getAllAsKeyValue(): array
    {
        $sql = "SELECT setting_key, setting_value, data_type FROM settings";
        $stmt = $this->db->query($sql);
        $results = $stmt->fetchAll();

        $settings = [];
        foreach ($results as $row) {
            $settings[$row['setting_key']] = $this->castValue($row['setting_value'], $row['data_type']);
        }

        return $settings;
    }

    /**
     * Get setting by key
     */
    public function getByKey(string $key): ?array
    {
        $sql = "SELECT * FROM settings WHERE setting_key = :key";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['key' => $key]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Get setting value by key
     */
    public function getValue(string $key, $default = null)
    {
        $setting = $this->getByKey($key);

        if (!$setting) {
            return $default;
        }

        return $this->castValue($setting['setting_value'], $setting['data_type']);
    }

    /**
     * Get settings by category
     */
    public function getByCategory(string $category): array
    {
        $sql = "SELECT * FROM settings WHERE category = :category ORDER BY setting_key";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['category' => $category]);
        return $stmt->fetchAll();
    }

    /**
     * Create or update setting
     */
    public function set(string $key, $value, string $dataType = 'string', string $category = 'general', ?string $description = null): array
    {
        $stringValue = $this->valueToString($value, $dataType);

        $sql = "INSERT INTO settings (setting_key, setting_value, data_type, category, description)
                VALUES (:key, :value, :data_type, :category, :description)
                ON CONFLICT (setting_key) DO UPDATE SET
                    setting_value = EXCLUDED.setting_value,
                    data_type = EXCLUDED.data_type,
                    category = EXCLUDED.category,
                    description = EXCLUDED.description,
                    updated_at = CURRENT_TIMESTAMP
                RETURNING *";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'key' => $key,
            'value' => $stringValue,
            'data_type' => $dataType,
            'category' => $category,
            'description' => $description
        ]);

        return $stmt->fetch();
    }

    /**
     * Update setting
     */
    public function update(string $key, $value): bool
    {
        $setting = $this->getByKey($key);

        if (!$setting) {
            return false;
        }

        $stringValue = $this->valueToString($value, $setting['data_type']);

        $sql = "UPDATE settings
                SET setting_value = :value,
                    updated_at = CURRENT_TIMESTAMP
                WHERE setting_key = :key";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'key' => $key,
            'value' => $stringValue
        ]);
    }

    /**
     * Delete setting
     */
    public function delete(string $key): bool
    {
        $sql = "DELETE FROM settings WHERE setting_key = :key";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['key' => $key]);
    }

    /**
     * Bulk update settings
     */
    public function bulkUpdate(array $settings): bool
    {
        $this->db->beginTransaction();

        try {
            foreach ($settings as $setting) {
                // Handle both associative array format and object format
                $key = is_array($setting) ? $setting['key'] : (isset($setting->key) ? $setting->key : null);
                $value = is_array($setting) ? $setting['value'] : (isset($setting->value) ? $setting->value : null);
                $category = is_array($setting) ? ($setting['category'] ?? 'general') : (isset($setting->category) ? $setting->category : 'general');
                $type = is_array($setting) ? ($setting['type'] ?? 'string') : (isset($setting->type) ? $setting->type : 'string');

                if (!$key) {
                    continue;
                }

                // Try to update existing setting first
                $existingSetting = $this->getByKey($key);

                if ($existingSetting) {
                    $this->update($key, $value);
                } else {
                    // Create new setting if it doesn't exist
                    $this->set($key, $value, $type, $category);
                }
            }

            $this->db->commit();
            return true;

        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log('Bulk update error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all categories
     */
    public function getCategories(): array
    {
        $sql = "SELECT DISTINCT category FROM settings ORDER BY category";
        $stmt = $this->db->query($sql);
        return array_column($stmt->fetchAll(), 'category');
    }

    /**
     * Cast value to appropriate type
     */
    private function castValue($value, string $dataType)
    {
        return match($dataType) {
            'integer' => (int) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'float' => (float) $value,
            'json' => json_decode($value, true),
            default => $value
        };
    }

    /**
     * Convert value to string for storage
     */
    private function valueToString($value, string $dataType): string
    {
        return match($dataType) {
            'boolean' => $value ? 'true' : 'false',
            'json' => json_encode($value),
            default => (string) $value
        };
    }
}

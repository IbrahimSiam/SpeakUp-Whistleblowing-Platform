<?php

namespace App\Controllers;

use App\Models\Setting;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class SettingController
{
    private Setting $settingModel;

    public function __construct()
    {
        $this->settingModel = new Setting();
    }

    /**
     * Get all settings
     */
    public function getAll(Request $request, Response $response): Response
    {
        try {
            $settings = $this->settingModel->getAll();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $settings
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get all settings error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve settings']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get settings as key-value pairs
     */
    public function getAllKeyValue(Request $request, Response $response): Response
    {
        try {
            $settings = $this->settingModel->getAllAsKeyValue();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $settings
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get settings key-value error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve settings']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get setting by key
     */
    public function getByKey(Request $request, Response $response, array $args): Response
    {
        try {
            $setting = $this->settingModel->getByKey($args['key']);

            if (!$setting) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Setting not found']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $setting
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get setting error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve setting']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get settings by category
     */
    public function getByCategory(Request $request, Response $response, array $args): Response
    {
        try {
            $settings = $this->settingModel->getByCategory($args['category']);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $settings
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get settings by category error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve settings']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Create or update setting
     */
    public function set(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();

            if (empty($data['setting_key'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Setting key is required']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $setting = $this->settingModel->set(
                $data['setting_key'],
                $data['setting_value'] ?? '',
                $data['data_type'] ?? 'string',
                $data['category'] ?? 'general',
                $data['description'] ?? null
            );

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $setting
            ]));
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Set setting error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to set setting']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Update setting
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $request->getParsedBody();

            if (!isset($data['setting_value'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Setting value is required']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $success = $this->settingModel->update($args['key'], $data['setting_value']);

            if (!$success) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Setting not found or update failed']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $setting = $this->settingModel->getByKey($args['key']);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $setting
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Update setting error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to update setting']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Bulk update settings
     */
    public function bulkUpdate(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();

            if (empty($data['settings']) || !is_array($data['settings'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Settings array is required']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $success = $this->settingModel->bulkUpdate($data['settings']);

            if (!$success) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Bulk update failed']
                ]));
                return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => 'Settings updated successfully'
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Bulk update error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to update settings']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Delete setting
     */
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $success = $this->settingModel->delete($args['key']);

            if (!$success) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Setting not found']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => 'Setting deleted successfully'
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Delete setting error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to delete setting']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get all categories
     */
    public function getCategories(Request $request, Response $response): Response
    {
        try {
            $categories = $this->settingModel->getCategories();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $categories
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get categories error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve categories']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Health check
     */
    public function health(Request $request, Response $response): Response
    {
        $response->getBody()->write(json_encode([
            'success' => true,
            'service' => 'settings-service',
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s')
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }
}

<?php

namespace App\Controllers;

use App\Models\Language;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class LanguageController
{
    private Language $languageModel;

    public function __construct()
    {
        $this->languageModel = new Language();
    }

    /**
     * Get all languages
     */
    public function getAll(Request $request, Response $response): Response
    {
        try {
            $languages = $this->languageModel->getAll();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $languages
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get all languages error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve languages']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get active languages
     */
    public function getActive(Request $request, Response $response): Response
    {
        try {
            $languages = $this->languageModel->getActive();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $languages
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get active languages error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve active languages']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get language by ID
     */
    public function getById(Request $request, Response $response, array $args): Response
    {
        try {
            $language = $this->languageModel->findById((int) $args['id']);

            if (!$language) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Language not found']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $language
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get language error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve language']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Create language
     */
    public function create(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();

            if (empty($data['code']) || empty($data['name']) || empty($data['native_name'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Code, name, and native_name are required']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $language = $this->languageModel->create($data);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $language
            ]));
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Create language error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to create language']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Update language
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $request->getParsedBody();
            $success = $this->languageModel->update((int) $args['id'], $data);

            if (!$success) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Language not found or update failed']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $language = $this->languageModel->findById((int) $args['id']);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $language
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Update language error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to update language']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Toggle language active status
     */
    public function toggleActive(Request $request, Response $response, array $args): Response
    {
        try {
            $success = $this->languageModel->toggleActive((int) $args['id']);

            if (!$success) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Language not found']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $language = $this->languageModel->findById((int) $args['id']);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $language
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Toggle language error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to toggle language status']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Delete language
     */
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $success = $this->languageModel->delete((int) $args['id']);

            if (!$success) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Language not found']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => 'Language deleted successfully'
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Delete language error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to delete language']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }
}

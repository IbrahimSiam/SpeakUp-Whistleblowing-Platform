<?php

namespace App\Controllers;

use App\Models\MessageTemplate;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class TemplateController
{
    /**
     * Get all templates
     */
    public function getAll(Request $request, Response $response): Response
    {
        try {
            $templates = MessageTemplate::getAll();

            $payload = json_encode([
                'success' => true,
                'data' => ['templates' => $templates],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getAll: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve templates'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get template by ID
     */
    public function getById(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $template = MessageTemplate::findById($id);

            if (!$template) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Template not found'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            $payload = json_encode([
                'success' => true,
                'data' => ['template' => $template],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getById: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve template'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Create template
     */
    public function create(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();

            if (empty($data['name']) || empty($data['body'])) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'name and body are required'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            $templateId = MessageTemplate::create($data);

            if (!$templateId) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to create template'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }

            $template = MessageTemplate::findById($templateId);

            $payload = json_encode([
                'success' => true,
                'data' => ['template' => $template],
                'message' => 'Template created successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
        } catch (\Exception $e) {
            error_log("Error in create: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to create template'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Update template
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $data = $request->getParsedBody();

            $template = MessageTemplate::findById($id);
            if (!$template) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Template not found'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            $updated = MessageTemplate::update($id, $data);

            if (!$updated) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to update template'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }

            $updatedTemplate = MessageTemplate::findById($id);

            $payload = json_encode([
                'success' => true,
                'data' => ['template' => $updatedTemplate],
                'message' => 'Template updated successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in update: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to update template'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Delete template
     */
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];

            $template = MessageTemplate::findById($id);
            if (!$template) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Template not found'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            $deleted = MessageTemplate::delete($id);

            if (!$deleted) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to delete template'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Template deleted successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in delete: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to delete template'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }
}

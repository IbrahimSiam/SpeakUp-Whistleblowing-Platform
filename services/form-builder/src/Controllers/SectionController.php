<?php

namespace App\Controllers;

use App\Models\FormSection;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class SectionController
{
    /**
     * Get all sections for a form
     */
    public function getByFormId(Request $request, Response $response, array $args): Response
    {
        try {
            $formId = (int)$args['formId'];

            $sections = FormSection::getByFormId($formId);

            $payload = json_encode([
                'success' => true,
                'data' => [
                    'sections' => $sections,
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getByFormId: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve sections'],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Create new section
     */
    public function create(Request $request, Response $response, array $args): Response
    {
        try {
            $formId = (int)$args['formId'];
            $data = $request->getParsedBody();
            $data['form_id'] = $formId;

            // Get next order index if not provided
            if (!isset($data['order_index'])) {
                $data['order_index'] = FormSection::getNextOrderIndex($formId);
            }

            // Create section
            $sectionId = FormSection::create($data);

            if (!$sectionId) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to create section'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            // Get created section
            $section = FormSection::findById($sectionId);

            $payload = json_encode([
                'success' => true,
                'data' => ['section' => $section],
                'message' => 'Section created successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(201);
        } catch (\Exception $e) {
            error_log("Error in create: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to create section'],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Update section
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $formId = (int)$args['formId'];
            $sectionId = (int)$args['sectionId'];
            $data = $request->getParsedBody();

            // Check if section exists
            $section = FormSection::findById($sectionId);
            if (!$section || $section['form_id'] !== $formId) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Section not found'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(404);
            }

            // Update section
            $updated = FormSection::update($sectionId, $data);

            if (!$updated) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to update section'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            // Get updated section
            $updatedSection = FormSection::findById($sectionId);

            $payload = json_encode([
                'success' => true,
                'data' => ['section' => $updatedSection],
                'message' => 'Section updated successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in update: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to update section'],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Delete section
     */
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $formId = (int)$args['formId'];
            $sectionId = (int)$args['sectionId'];

            // Check if section exists
            $section = FormSection::findById($sectionId);
            if (!$section || $section['form_id'] !== $formId) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Section not found'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(404);
            }

            // Delete section
            $deleted = FormSection::delete($sectionId);

            if (!$deleted) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to delete section'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Section deleted successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in delete: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to delete section'],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Reorder sections
     */
    public function reorder(Request $request, Response $response, array $args): Response
    {
        try {
            $formId = (int)$args['formId'];
            $data = $request->getParsedBody();

            if (empty($data['sections']) || !is_array($data['sections'])) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Invalid sections data'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(400);
            }

            // Reorder sections
            $reordered = FormSection::reorder($data['sections']);

            if (!$reordered) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to reorder sections'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Sections reordered successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in reorder: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to reorder sections'],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }
}

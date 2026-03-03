<?php

namespace App\Controllers;

use App\Models\Form;
use App\Services\FormService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class FormController
{
    private FormService $formService;

    public function __construct(FormService $formService)
    {
        $this->formService = $formService;
    }

    /**
     * Get all forms
     */
    public function getAll(Request $request, Response $response): Response
    {
        try {
            $params = $request->getQueryParams();

            $filters = [
                'status' => $params['status'] ?? null,
                'language_code' => $params['language'] ?? null,
                'is_active' => $params['is_active'] ?? null,
                'limit' => $params['limit'] ?? 50,
                'offset' => $params['offset'] ?? 0,
            ];

            $forms = Form::getAll($filters);
            $total = Form::count($filters);

            $payload = json_encode([
                'success' => true,
                'data' => [
                    'forms' => $forms,
                    'total' => $total,
                    'limit' => (int)$filters['limit'],
                    'offset' => (int)$filters['offset'],
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getAll: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Failed to retrieve forms',
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Get form by ID with full structure
     */
    public function getById(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];

            $form = $this->formService->getFormStructure($id);

            if (!$form) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'message' => 'Form not found',
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(404);
            }

            $payload = json_encode([
                'success' => true,
                'data' => [
                    'form' => $form,
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getById: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Failed to retrieve form',
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Get active form (with optional language filter)
     * GET /api/forms/active?language=ar
     */
    public function getActive(Request $request, Response $response): Response
    {
        try {
            // Get language from query parameter (default to English)
            $queryParams = $request->getQueryParams();
            $languageCode = $queryParams['language'] ?? 'en';

            // Validate language code (basic validation)
            if (!in_array($languageCode, ['en', 'ar', 'ur'])) {
                $languageCode = 'en'; // Fallback to English for invalid codes
            }

            $form = $this->formService->getActiveFormStructure($languageCode);

            if (!$form) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'message' => 'No active form found for language: ' . $languageCode,
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(404);
            }

            $payload = json_encode([
                'success' => true,
                'data' => [
                    'form' => $form,
                    'language' => $languageCode,
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getActive: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Failed to retrieve active form',
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Create new form
     */
    public function create(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();
            $userId = $request->getAttribute('user_id');

            // Check if user_id is available
            if (!$userId) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'MISSING_USER_ID',
                        'message' => 'User ID not found in authentication token',
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(400);
            }

            // Validate
            $errors = $this->formService->validateFormData($data);
            if (!empty($errors)) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'message' => 'Validation failed',
                        'details' => $errors,
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(400);
            }

            // Create form
            $form = $this->formService->createFormWithStructure($data, $userId);

            if (!$form) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'message' => 'Failed to create form',
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'data' => [
                    'form' => $form,
                ],
                'message' => 'Form created successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(201);
        } catch (\Exception $e) {
            error_log("Error in create: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Failed to create form',
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Update form
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $data = $request->getParsedBody();

            // Check if form exists
            $form = Form::findById($id);
            if (!$form) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'message' => 'Form not found',
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(404);
            }

            // Update form basic info
            $updated = Form::update($id, $data);

            if (!$updated) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'message' => 'Failed to update form',
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            // If sections data is provided, update sections and questions
            if (!empty($data['sections'])) {
                // Delete existing sections and questions
                $db = \App\Database\Database::getConnection();

                // Delete questions first (foreign key constraint)
                $db->prepare("DELETE FROM form_questions WHERE form_id = :form_id")
                   ->execute([':form_id' => $id]);

                // Delete sections
                $db->prepare("DELETE FROM form_sections WHERE form_id = :form_id")
                   ->execute([':form_id' => $id]);

                // Create new sections and questions
                foreach ($data['sections'] as $sectionData) {
                    $sectionId = \App\Models\FormSection::create([
                        'form_id' => $id,
                        'name' => $sectionData['name'],
                        'description' => $sectionData['description'] ?? null,
                        'order_index' => $sectionData['order_index'] ?? 0,
                    ]);

                    // Create questions for this section
                    if (!empty($sectionData['questions']) && $sectionId) {
                        foreach ($sectionData['questions'] as $questionData) {
                            $questionId = \App\Models\FormQuestion::create([
                                'form_id' => $id,
                                'section_id' => $sectionId,
                                'question_key' => $questionData['question_key'],
                                'question_type' => $questionData['question_type'],
                                'label' => $questionData['label'],
                                'placeholder' => $questionData['placeholder'] ?? null,
                                'help_text' => $questionData['help_text'] ?? null,
                                'is_required' => $questionData['is_required'] ?? false,
                                'order_index' => $questionData['order_index'] ?? 0,
                                'validation_rules' => $questionData['validation_rules'] ?? null,
                                'conditional_logic' => $questionData['conditional_logic'] ?? null,
                            ]);

                            if ($questionId && !empty($questionData['options'])) {
                                \App\Models\QuestionOption::bulkCreate($questionId, $questionData['options']);
                            }
                        }
                    }
                }
            }

            // Get updated form with full structure
            $updatedForm = $this->formService->getFormStructure($id);

            $payload = json_encode([
                'success' => true,
                'data' => [
                    'form' => $updatedForm,
                ],
                'message' => 'Form updated successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in update: " . $e->getMessage());
            error_log("Error trace: " . $e->getTraceAsString());

            $payload = json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Failed to update form: ' . $e->getMessage(),
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Delete form
     */
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];

            // Check if form exists
            $form = Form::findById($id);
            if (!$form) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'message' => 'Form not found',
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(404);
            }

            // Delete form (soft delete)
            $deleted = Form::delete($id);

            if (!$deleted) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'message' => 'Failed to delete form',
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Form deleted successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in delete: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Failed to delete form',
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Publish form (make active)
     */
    public function publish(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];

            // Check if form exists
            $form = Form::findById($id);
            if (!$form) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'message' => 'Form not found',
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(404);
            }

            // Publish form
            $published = Form::publish($id);

            if (!$published) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'message' => 'Failed to publish form',
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Form published successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in publish: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Failed to publish form',
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Duplicate form
     */
    public function duplicate(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $userId = $request->getAttribute('user_id');

            // Duplicate form
            $newForm = $this->formService->duplicateForm($id, $userId);

            if (!$newForm) {
                $payload = json_encode([
                    'success' => false,
                    'error' => [
                        'message' => 'Failed to duplicate form',
                    ],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'data' => [
                    'form' => $newForm,
                ],
                'message' => 'Form duplicated successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(201);
        } catch (\Exception $e) {
            error_log("Error in duplicate: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Failed to duplicate form',
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }
}

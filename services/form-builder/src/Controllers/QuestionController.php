<?php

namespace App\Controllers;

use App\Models\FormQuestion;
use App\Models\QuestionOption;
use App\Services\FormService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class QuestionController
{
    private FormService $formService;

    public function __construct(FormService $formService)
    {
        $this->formService = $formService;
    }

    /**
     * Get all questions for a form
     */
    public function getByFormId(Request $request, Response $response, array $args): Response
    {
        try {
            $formId = (int)$args['formId'];

            $questions = FormQuestion::getByFormId($formId);

            // Load options for each question
            foreach ($questions as &$question) {
                $question['options'] = QuestionOption::getByQuestionId($question['id']);
            }

            $payload = json_encode([
                'success' => true,
                'data' => [
                    'questions' => $questions,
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
                'error' => ['message' => 'Failed to retrieve questions'],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Create new question
     */
    public function create(Request $request, Response $response, array $args): Response
    {
        try {
            $formId = (int)$args['formId'];
            $data = $request->getParsedBody();
            $data['form_id'] = $formId;

            // Validate
            $errors = $this->formService->validateQuestionData($data, $formId);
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

            // Get next order index if not provided
            if (!isset($data['order_index'])) {
                $data['order_index'] = FormQuestion::getNextOrderIndex($formId, $data['section_id'] ?? null);
            }

            // Create question
            $questionId = FormQuestion::create($data);

            if (!$questionId) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to create question'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            // Create options if provided
            if (!empty($data['options'])) {
                QuestionOption::bulkCreate($questionId, $data['options']);
            }

            // Get created question
            $question = FormQuestion::findById($questionId);
            $question['options'] = QuestionOption::getByQuestionId($questionId);

            $payload = json_encode([
                'success' => true,
                'data' => ['question' => $question],
                'message' => 'Question created successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(201);
        } catch (\Exception $e) {
            error_log("Error in create: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to create question'],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Update question
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $formId = (int)$args['formId'];
            $questionId = (int)$args['questionId'];
            $data = $request->getParsedBody();

            // Check if question exists
            $question = FormQuestion::findById($questionId);
            if (!$question || $question['form_id'] !== $formId) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Question not found'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(404);
            }

            // Validate
            $data['id'] = $questionId;
            $errors = $this->formService->validateQuestionData($data, $formId);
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

            // Update question
            $updated = FormQuestion::update($questionId, $data);

            if (!$updated) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to update question'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            // Update options if provided
            if (isset($data['options'])) {
                QuestionOption::bulkCreate($questionId, $data['options']);
            }

            // Get updated question
            $updatedQuestion = FormQuestion::findById($questionId);
            $updatedQuestion['options'] = QuestionOption::getByQuestionId($questionId);

            $payload = json_encode([
                'success' => true,
                'data' => ['question' => $updatedQuestion],
                'message' => 'Question updated successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in update: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to update question'],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Delete question
     */
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $formId = (int)$args['formId'];
            $questionId = (int)$args['questionId'];

            // Check if question exists
            $question = FormQuestion::findById($questionId);
            if (!$question || $question['form_id'] !== $formId) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Question not found'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(404);
            }

            // Delete question
            $deleted = FormQuestion::delete($questionId);

            if (!$deleted) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to delete question'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Question deleted successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in delete: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to delete question'],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }

    /**
     * Reorder questions
     */
    public function reorder(Request $request, Response $response, array $args): Response
    {
        try {
            $formId = (int)$args['formId'];
            $data = $request->getParsedBody();

            if (empty($data['questions']) || !is_array($data['questions'])) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Invalid questions data'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(400);
            }

            // Reorder questions
            $reordered = FormQuestion::reorder($data['questions']);

            if (!$reordered) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to reorder questions'],
                ]);

                $response->getBody()->write($payload);
                return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Questions reordered successfully',
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in reorder: " . $e->getMessage());

            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to reorder questions'],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(500);
        }
    }
}

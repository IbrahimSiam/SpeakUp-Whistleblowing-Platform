<?php

namespace App\Controllers;

use App\Models\ReporterType;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ReporterTypeController
{
    private ReporterType $reporterTypeModel;

    public function __construct()
    {
        $this->reporterTypeModel = new ReporterType();
    }

    /**
     * GET /api/reporter-types
     */
    public function getAll(Request $request, Response $response): Response
    {
        try {
            $params = $request->getQueryParams();
            $includeInactive = isset($params['include_inactive']) && $params['include_inactive'] === 'true';

            $types = $this->reporterTypeModel->getAll($includeInactive);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $types,
                'meta' => [
                    'timestamp' => date('c')
                ]
            ]));

            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log('Get reporter types error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'FETCH_FAILED',
                    'message' => 'Failed to retrieve reporter types'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * GET /api/reporter-types/{id}
     */
    public function getById(Request $request, Response $response, array $args): Response
    {
        try {
            $type = $this->reporterTypeModel->getById((int)$args['id']);

            if (!$type) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'REPORTER_TYPE_NOT_FOUND',
                        'message' => 'Reporter type not found'
                    ]
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $type
            ]));

            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log('Get reporter type by ID error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'FETCH_FAILED',
                    'message' => 'Failed to retrieve reporter type'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * POST /api/reporter-types
     */
    public function create(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();

            // Validation
            if (empty($data['code']) || empty($data['name'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'Code and name are required'
                    ]
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $type = $this->reporterTypeModel->create($data);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $type,
                'message' => 'Reporter type created successfully'
            ]));

            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
        } catch (\PDOException $e) {
            // Handle unique constraint violation
            if (strpos($e->getMessage(), 'unique') !== false || strpos($e->getMessage(), 'duplicate') !== false) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'DUPLICATE_CODE',
                        'message' => 'A reporter type with this code already exists'
                    ]
                ]));
                return $response->withStatus(409)->withHeader('Content-Type', 'application/json');
            }

            error_log('Create reporter type error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'CREATE_FAILED',
                    'message' => 'Failed to create reporter type'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log('Create reporter type error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'CREATE_FAILED',
                    'message' => $e->getMessage()
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * PUT /api/reporter-types/{id}
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $request->getParsedBody();

            // Validation
            if (empty($data['code']) || empty($data['name'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'Code and name are required'
                    ]
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $success = $this->reporterTypeModel->update((int)$args['id'], $data);

            if (!$success) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'UPDATE_FAILED',
                        'message' => 'Failed to update reporter type'
                    ]
                ]));
                return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => 'Reporter type updated successfully'
            ]));

            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log('Update reporter type error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'UPDATE_FAILED',
                    'message' => $e->getMessage()
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * DELETE /api/reporter-types/{id}
     */
    public function deactivate(Request $request, Response $response, array $args): Response
    {
        try {
            $success = $this->reporterTypeModel->deactivate((int)$args['id']);

            if (!$success) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'DEACTIVATE_FAILED',
                        'message' => 'Failed to deactivate reporter type'
                    ]
                ]));
                return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => 'Reporter type deactivated successfully'
            ]));

            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log('Deactivate reporter type error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'DEACTIVATE_FAILED',
                    'message' => $e->getMessage()
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }
}

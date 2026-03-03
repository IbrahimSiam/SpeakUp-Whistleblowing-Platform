<?php

namespace App\Controllers;

use App\Models\Company;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class CompanyController
{
    private Company $companyModel;

    public function __construct()
    {
        $this->companyModel = new Company();
    }

    /**
     * GET /api/companies
     */
    public function getAll(Request $request, Response $response): Response
    {
        try {
            $params = $request->getQueryParams();
            $includeInactive = isset($params['include_inactive']) && $params['include_inactive'] === 'true';

            $companies = $this->companyModel->getAll($includeInactive);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $companies,
                'meta' => [
                    'timestamp' => date('c')
                ]
            ]));

            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log('Get companies error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'FETCH_FAILED',
                    'message' => 'Failed to retrieve companies'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * GET /api/companies/{id}
     */
    public function getById(Request $request, Response $response, array $args): Response
    {
        try {
            $company = $this->companyModel->getById((int)$args['id']);

            if (!$company) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'COMPANY_NOT_FOUND',
                        'message' => 'Company not found'
                    ]
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $company
            ]));

            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log('Get company by ID error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'FETCH_FAILED',
                    'message' => 'Failed to retrieve company'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * POST /api/companies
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

            $company = $this->companyModel->create($data);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $company,
                'message' => 'Company created successfully'
            ]));

            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
        } catch (\PDOException $e) {
            // Handle unique constraint violation
            if (strpos($e->getMessage(), 'unique') !== false || strpos($e->getMessage(), 'duplicate') !== false) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'DUPLICATE_CODE',
                        'message' => 'A company with this code already exists'
                    ]
                ]));
                return $response->withStatus(409)->withHeader('Content-Type', 'application/json');
            }

            error_log('Create company error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'CREATE_FAILED',
                    'message' => 'Failed to create company'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log('Create company error: ' . $e->getMessage());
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
     * PUT /api/companies/{id}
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

            $success = $this->companyModel->update((int)$args['id'], $data);

            if (!$success) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'UPDATE_FAILED',
                        'message' => 'Failed to update company'
                    ]
                ]));
                return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => 'Company updated successfully'
            ]));

            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log('Update company error: ' . $e->getMessage());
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
     * DELETE /api/companies/{id}
     */
    public function deactivate(Request $request, Response $response, array $args): Response
    {
        try {
            $success = $this->companyModel->deactivate((int)$args['id']);

            if (!$success) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'DEACTIVATE_FAILED',
                        'message' => 'Failed to deactivate company'
                    ]
                ]));
                return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => 'Company deactivated successfully'
            ]));

            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log('Deactivate company error: ' . $e->getMessage());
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

<?php

namespace App\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

class AuthMiddleware
{
    private string $jwtSecret;

    public function __construct()
    {
        $config = require __DIR__ . '/../../config/config.php';
        $this->jwtSecret = $config['jwt']['secret'];
    }

    public function __invoke(Request $request, RequestHandler $handler): Response
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (empty($authHeader)) {
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Authorization header missing'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }

        if (!preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Invalid authorization header format'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }

        $token = $matches[1];

        try {
            $decoded = JWT::decode($token, new Key($this->jwtSecret, 'HS256'));

            // Handle both admin and reporter tokens
            // Check if data is wrapped in a 'data' field (auth service format)
            if (isset($decoded->data)) {
                $data = $decoded->data;
                $request = $request
                    ->withAttribute('user_id', $data->user_id ?? null)
                    ->withAttribute('email', $data->email ?? null)
                    ->withAttribute('role', $data->role ?? null)
                    ->withAttribute('report_number', $data->report_number ?? null)
                    ->withAttribute('report_id', $data->report_id ?? null)
                    ->withAttribute('report_credential_id', $data->report_credential_id ?? null)
                    ->withAttribute('type', $data->type ?? 'compliance');
            } else {
                // Handle tokens without data wrapper
                $request = $request
                    ->withAttribute('user_id', $decoded->user_id ?? null)
                    ->withAttribute('email', $decoded->email ?? null)
                    ->withAttribute('role', $decoded->role ?? null)
                    ->withAttribute('report_number', $decoded->report_number ?? null)
                    ->withAttribute('report_id', $decoded->report_id ?? null)
                    ->withAttribute('report_credential_id', $decoded->report_credential_id ?? null)
                    ->withAttribute('type', $decoded->type ?? 'admin');
            }

            return $handler->handle($request);
        } catch (\Exception $e) {
            error_log("JWT decode error: " . $e->getMessage());
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Invalid or expired token'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }
    }
}

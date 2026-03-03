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
        // Get Authorization header
        $authHeader = $request->getHeaderLine('Authorization');

        if (empty($authHeader)) {
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Authorization header missing',
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(401);
        }

        // Extract token
        if (!preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Invalid authorization header format',
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(401);
        }

        $token = $matches[1];

        try {
            // Decode and validate token
            $decoded = JWT::decode($token, new Key($this->jwtSecret, 'HS256'));

            // Get user_id from token (check multiple possible locations)
            // Auth service wraps data in a 'data' object
            $userId = $decoded->user_id ?? $decoded->data->user_id ?? $decoded->sub ?? null;
            $email = $decoded->email ?? $decoded->data->email ?? null;
            $role = $decoded->role ?? $decoded->data->role ?? null;

            if (!$userId) {
                error_log("JWT token missing user_id. Token payload: " . json_encode($decoded));
            }

            // Add user info to request attributes
            $request = $request
                ->withAttribute('user_id', $userId)
                ->withAttribute('email', $email)
                ->withAttribute('role', $role);

            return $handler->handle($request);
        } catch (\Exception $e) {
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Invalid or expired token',
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(401);
        }
    }
}

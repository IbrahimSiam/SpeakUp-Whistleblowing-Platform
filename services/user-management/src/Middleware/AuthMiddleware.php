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

    public function __construct(string $jwtSecret)
    {
        $this->jwtSecret = $jwtSecret;
    }

    public function __invoke(Request $request, RequestHandler $handler): Response
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (empty($authHeader)) {
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Authorization header missing'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }

        // Extract token from "Bearer <token>"
        $token = null;
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = $matches[1];
        }

        if (!$token) {
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Invalid authorization header format'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }

        try {
            // Decode JWT token
            $decoded = JWT::decode($token, new Key($this->jwtSecret, 'HS256'));

            // Add user data to request attributes - data is nested in 'data' property
            $userData = $decoded->data ?? $decoded;
            $request = $request->withAttribute('user_id', $userData->user_id ?? null);
            $request = $request->withAttribute('email', $userData->email ?? null);
            $request = $request->withAttribute('role', $userData->role ?? null);
            $request = $request->withAttribute('permissions', $userData->permissions ?? []);

            // Continue to next middleware/route
            return $handler->handle($request);
        } catch (\Firebase\JWT\ExpiredException $e) {
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Token has expired'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        } catch (\Exception $e) {
            error_log("JWT validation error: " . $e->getMessage());
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Invalid token'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }
    }
}

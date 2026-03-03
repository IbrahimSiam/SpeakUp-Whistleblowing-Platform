<?php

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

class AuthMiddleware
{
    public function __invoke(Request $request, RequestHandler $handler): Response
    {
        // Allow internal service requests (from other microservices)
        $internalServiceHeader = $request->getHeaderLine('X-Internal-Service');
        if (!empty($internalServiceHeader)) {
            // Verify it's from a trusted internal service
            $allowedServices = ['report-service', 'messaging-service', 'analytics-service'];
            if (in_array($internalServiceHeader, $allowedServices)) {
                // Mark request as internal and allow it
                $request = $request->withAttribute('internal_service', $internalServiceHeader);
                return $handler->handle($request);
            }
        }

        // Regular user authentication with JWT
        $authHeader = $request->getHeaderLine('Authorization');

        if (empty($authHeader)) {
            $response = new \Slim\Psr7\Response();
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Authorization header required']
            ]));
            return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
        }

        // Extract token
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = $matches[1];
            // In production, verify JWT token here
            // For now, just check if token exists
            if (empty($token)) {
                $response = new \Slim\Psr7\Response();
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Invalid token']
                ]));
                return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
            }

            // Add token to request attributes for use in controllers
            $request = $request->withAttribute('token', $token);
        }

        return $handler->handle($request);
    }
}

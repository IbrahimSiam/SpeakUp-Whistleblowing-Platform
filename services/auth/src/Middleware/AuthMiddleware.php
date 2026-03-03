<?php

namespace App\Middleware;

use App\Services\JWTService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

class AuthMiddleware
{
    private JWTService $jwtService;

    public function __construct()
    {
        $this->jwtService = new JWTService();
    }

    /**
     * Invoke middleware
     */
    public function __invoke(Request $request, RequestHandler $handler): Response
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $this->unauthorizedResponse('Authorization token is required');
        }

        $token = $matches[1];

        try {
            $payload = $this->jwtService->validateToken($token);

            if (!$payload) {
                return $this->unauthorizedResponse('Invalid or expired token');
            }

            // Add payload to request attribute for use in controllers
            $request = $request->withAttribute('auth', $payload);

            return $handler->handle($request);

        } catch (\Exception $e) {
            error_log("Auth middleware error: " . $e->getMessage());
            return $this->unauthorizedResponse('Authentication failed');
        }
    }

    /**
     * Unauthorized response
     */
    private function unauthorizedResponse(string $message): Response
    {
        $response = new SlimResponse();
        $response->getBody()->write(json_encode([
            'success' => false,
            'error' => [
                'code' => 'UNAUTHORIZED',
                'message' => $message
            ]
        ]));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(401);
    }
}

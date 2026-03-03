<?php

namespace App\Middleware;

use App\Models\Permission;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

class AdminMiddleware
{
    private array $requiredPermissions;

    /**
     * @param array $requiredPermissions List of permission names required (any of them will pass)
     */
    public function __construct(array $requiredPermissions = ['manage_users'])
    {
        $this->requiredPermissions = $requiredPermissions;
    }

    public function __invoke(Request $request, RequestHandler $handler): Response
    {
        $userId = $request->getAttribute('user_id');
        $permissions = $request->getAttribute('permissions', []);

        if (!$userId) {
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Authentication required'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }

        // Check if user has any of the required permissions
        $hasPermission = false;

        // If permissions are in JWT token
        if (!empty($permissions)) {
            foreach ($this->requiredPermissions as $requiredPerm) {
                if (in_array($requiredPerm, $permissions)) {
                    $hasPermission = true;
                    break;
                }
            }
        } else {
            // Fallback: Check database for permissions
            foreach ($this->requiredPermissions as $requiredPerm) {
                if (Permission::userHasPermission($userId, $requiredPerm)) {
                    $hasPermission = true;
                    break;
                }
            }
        }

        if (!$hasPermission) {
            $response = new \Slim\Psr7\Response();
            $payload = json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Insufficient permissions',
                    'required' => $this->requiredPermissions,
                ],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
        }

        // User has required permission, continue
        return $handler->handle($request);
    }
}

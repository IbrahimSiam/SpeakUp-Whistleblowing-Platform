<?php

namespace App\Controllers;

use App\Models\Tag;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class TagController
{
    /**
     * Get all tags
     */
    public function getAllTags(Request $request, Response $response): Response
    {
        try {
            $tags = Tag::getAll();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => ['tags' => $tags]
            ]));

            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log("Error getting tags: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to get tags']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get tags for a specific report
     */
    public function getReportTags(Request $request, Response $response, array $args): Response
    {
        try {
            $reportId = (int) $args['id'];
            $tags = Tag::getByReportId($reportId);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => ['tags' => $tags]
            ]));

            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            error_log("Error getting report tags: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to get report tags']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Add a tag to a report
     */
    public function addTagToReport(Request $request, Response $response, array $args): Response
    {
        try {
            $reportId = (int) $args['id'];
            $data = json_decode((string) $request->getBody(), true);

            if (!isset($data['tag_id'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'tag_id is required']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $tagId = (int) $data['tag_id'];
            $result = Tag::addToReport($reportId, $tagId);

            if ($result) {
                $tags = Tag::getByReportId($reportId);
                $response->getBody()->write(json_encode([
                    'success' => true,
                    'data' => ['tags' => $tags]
                ]));
                return $response->withHeader('Content-Type', 'application/json');
            } else {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to add tag']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }
        } catch (\Exception $e) {
            error_log("Error adding tag to report: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to add tag to report']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Remove a tag from a report
     */
    public function removeTagFromReport(Request $request, Response $response, array $args): Response
    {
        try {
            $reportId = (int) $args['id'];
            $tagId = (int) $args['tag_id'];

            $result = Tag::removeFromReport($reportId, $tagId);

            if ($result) {
                $tags = Tag::getByReportId($reportId);
                $response->getBody()->write(json_encode([
                    'success' => true,
                    'data' => ['tags' => $tags]
                ]));
                return $response->withHeader('Content-Type', 'application/json');
            } else {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to remove tag']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }
        } catch (\Exception $e) {
            error_log("Error removing tag from report: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to remove tag from report']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Create a new tag
     */
    public function createTag(Request $request, Response $response): Response
    {
        try {
            $data = json_decode((string) $request->getBody(), true);

            if (!isset($data['name'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Tag name is required']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $name = $data['name'];
            $color = $data['color'] ?? '#95a5a6';

            $tag = Tag::create($name, $color);

            if ($tag) {
                $response->getBody()->write(json_encode([
                    'success' => true,
                    'data' => ['tag' => $tag]
                ]));
                return $response->withHeader('Content-Type', 'application/json');
            } else {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to create tag']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }
        } catch (\Exception $e) {
            error_log("Error creating tag: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to create tag']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Update a tag
     */
    public function updateTag(Request $request, Response $response, array $args): Response
    {
        try {
            $tagId = (int) $args['id'];
            $data = json_decode((string) $request->getBody(), true);

            if (!isset($data['name'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Tag name is required']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $name = $data['name'];
            $color = $data['color'] ?? '#95a5a6';

            $result = Tag::update($tagId, $name, $color);

            if ($result) {
                $response->getBody()->write(json_encode([
                    'success' => true,
                    'data' => ['message' => 'Tag updated successfully']
                ]));
                return $response->withHeader('Content-Type', 'application/json');
            } else {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to update tag']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }
        } catch (\Exception $e) {
            error_log("Error updating tag: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to update tag']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Delete a tag
     */
    public function deleteTag(Request $request, Response $response, array $args): Response
    {
        try {
            $tagId = (int) $args['id'];

            $result = Tag::delete($tagId);

            if ($result) {
                $response->getBody()->write(json_encode([
                    'success' => true,
                    'data' => ['message' => 'Tag deleted successfully']
                ]));
                return $response->withHeader('Content-Type', 'application/json');
            } else {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to delete tag']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }
        } catch (\Exception $e) {
            error_log("Error deleting tag: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to delete tag']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }
}
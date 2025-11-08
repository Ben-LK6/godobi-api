<?php

require_once __DIR__ . '/../Models/Story.php';
require_once __DIR__ . '/../Utils/Response.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';

class StoryController {
    private $storyModel;
    private $authMiddleware;

    public function __construct() {
        $this->storyModel = new Story();
        $this->authMiddleware = new \App\Middleware\AuthMiddleware();
    }

    // Créer une nouvelle story
    public function createStory($request) {
        try {
            $user = $this->authMiddleware->authenticate();
            if (!$user) return;
            
            $userId = $user['id'];
            
            if (!isset($_FILES['media']) || $_FILES['media']['error'] !== UPLOAD_ERR_OK) {
                return Response::json([
                    'success' => false,
                    'message' => 'Aucun fichier fourni'
                ], 400);
            }

            // Upload simple du fichier
            $uploadDir = __DIR__ . '/../../public/uploads/stories/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $file = $_FILES['media'];
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '_' . time() . '.' . $extension;
            $targetPath = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $mediaUrl = 'http://localhost:8000/uploads/stories/' . $filename;
                $mediaType = strpos($file['type'], 'image/') === 0 ? 'image' : 'video';

                // Créer la story
                $storyData = [
                    'user_id' => $userId,
                    'media_url' => $mediaUrl,
                    'media_type' => $mediaType
                ];

                $storyId = $this->storyModel->create($storyData);

                return Response::json([
                    'success' => true,
                    'message' => 'Story créée avec succès',
                    'story_id' => $storyId
                ]);
            } else {
                return Response::json([
                    'success' => false,
                    'message' => 'Erreur lors de l\'upload'
                ], 500);
            }

        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }

    // Récupérer toutes les stories des amis
    public function getAllStories($request) {
        try {
            $user = $this->authMiddleware->authenticate();
            if (!$user) return;
            
            $userId = $user['id'];
            $stories = $this->storyModel->getFriendsStories($userId);
            
            return Response::json([
                'success' => true,
                'stories' => $stories
            ]);
        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des stories'
            ], 500);
        }
    }

    // Récupérer mes stories
    public function getMyStories($request) {
        try {
            $user = $this->authMiddleware->authenticate();
            if (!$user) return;
            
            $userId = $user['id'];
            $stories = $this->storyModel->getUserStories($userId);
            
            return Response::json([
                'success' => true,
                'stories' => $stories
            ]);
        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Erreur lors de la récupération de vos stories'
            ], 500);
        }
    }

    // Supprimer une story
    public function deleteStory($request) {
        try {
            $user = $this->authMiddleware->authenticate();
            if (!$user) return;
            
            $storyId = $request['story_id'];
            $userId = $user['id'];

            $story = $this->storyModel->getById($storyId);
            if (!$story || $story['user_id'] != $userId) {
                return Response::json([
                    'success' => false,
                    'message' => 'Story non trouvée'
                ], 404);
            }

            // Supprimer le fichier
            if ($story['media_url']) {
                $filePath = __DIR__ . '/../../public' . $story['media_url'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }

            $this->storyModel->delete($storyId);

            return Response::json([
                'success' => true,
                'message' => 'Story supprimée'
            ]);

        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Erreur lors de la suppression'
            ], 500);
        }
    }

    // Marquer comme vue
    public function markAsViewed($request) {
        try {
            $user = $this->authMiddleware->authenticate();
            if (!$user) return;
            
            $storyId = $request['story_id'];
            $userId = $user['id'];

            $this->storyModel->markAsViewed($storyId, $userId);

            return Response::json([
                'success' => true,
                'message' => 'Story marquée comme vue'
            ]);

        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Erreur'
            ], 500);
        }
    }
}
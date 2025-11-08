<?php
// src/Controllers/LikeController.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../Models/Like.php';
require_once __DIR__ . '/../Models/Image.php';
require_once __DIR__ . '/../Utils/Response.php';
require_once __DIR__ . '/../Utils/JWT.php';
require_once __DIR__ . '/../Controllers/NotificationController.php';

class LikeController {
    private $db;
    private $like;
    private $image;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->like = new Like($this->db);
        $this->image = new Image($this->db);
    }

    // Vérifier le token JWT
    private function getUserIdFromToken() {
        $headers = getallheaders();
        $authHeader = isset($headers['Authorization']) ? $headers['Authorization'] : '';
        
        if (empty($authHeader)) {
            Response::error("Token manquant", 401);
        }

        $token = str_replace('Bearer ', '', $authHeader);
        $payload = JWT::decode($token, SECRET_KEY);

        if (!$payload) {
            Response::error("Token invalide ou expiré", 401);
        }

        return $payload['user_id'];
    }

    // Liker/Unliker une image (toggle)
    public function toggleLike($imageId) {
        try {
            $user_id = $this->getUserIdFromToken();
            
            $this->like->user_id = $user_id;
            $this->like->image_id = $imageId;

            // Vérifier si déjà liké
            if ($this->like->hasLiked()) {
                // Retirer le like
                if ($this->like->delete()) {
                    Response::success("Like retiré", ['liked' => false]);
                } else {
                    Response::error("Erreur lors du retrait du like", 500);
                }
            } else {
                // Ajouter le like
                if ($this->like->create()) {
                    // 🔔 NOTIFICATION : Récupérer l'auteur de l'image
                    try {
                        $this->image->id = $imageId;
                        $imageData = $this->image->getById();
                        
                        // Ne pas notifier si on like sa propre image
                        if ($imageData && $imageData['user_id'] != $user_id) {
                            // Créer la notification
                            NotificationController::createNotification(
                                $imageData['user_id'],  // Celui qui reçoit la notif
                                'like',                  // Type
                                $user_id,                // Celui qui a liké
                                "a aimé votre photo",    // Message
                                $imageId                 // ID de l'image
                            );
                        }
                    } catch (Exception $e) {
                        // Ignorer les erreurs de notification, continuer avec le like
                        error_log("Erreur notification like: " . $e->getMessage());
                    }
                    
                    Response::success("Image likée", ['liked' => true]);
                } else {
                    Response::error("Erreur lors de l'ajout du like", 500);
                }
            }
        } catch (Exception $e) {
            error_log("Erreur toggleLike: " . $e->getMessage());
            Response::error("Erreur serveur: " . $e->getMessage(), 500);
        }
    }

    // Vérifier si l'utilisateur a liké
    public function checkLike($imageId) {
        $user_id = $this->getUserIdFromToken();
        
        $this->like->user_id = $user_id;
        $this->like->image_id = $imageId;
        
        $hasLiked = $this->like->hasLiked();
        
        Response::success("Statut du like", ['liked' => $hasLiked]);
    }

    // Récupérer la liste des likes d'une image
    public function getLikes($imageId) {
        $this->like->image_id = $imageId;
        $likes = $this->like->getLikesByImage();
        
        Response::success("Likes récupérés", [
            'likes' => $likes,
            'count' => count($likes)
        ]);
    }
}
?>
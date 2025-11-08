<?php
// src/Controllers/CommentController.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../Models/Comment.php';
require_once __DIR__ . '/../Models/Image.php';
require_once __DIR__ . '/../Utils/Response.php';
require_once __DIR__ . '/../Utils/JWT.php';
require_once __DIR__ . '/../Controllers/NotificationController.php';

class CommentController {
    private $db;
    private $comment;
    private $image;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->comment = new Comment($this->db);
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

    // Créer un commentaire
    public function create($imageId) {
        try {
            $user_id = $this->getUserIdFromToken();
            $data = json_decode(file_get_contents("php://input"));

            if (empty($data->comment_text)) {
                Response::error("Le commentaire ne peut pas être vide", 400);
            }

            $this->comment->user_id = $user_id;
            $this->comment->image_id = $imageId;
            $this->comment->comment_text = $data->comment_text;

            if ($this->comment->create()) {
                // 🔔 NOTIFICATION : Récupérer l'auteur de l'image
                try {
                    $this->image->id = $imageId;
                    $imageData = $this->image->getById();
                    
                    // Ne pas notifier si on commente sa propre image
                    if ($imageData && $imageData['user_id'] != $user_id) {
                        // Créer la notification
                        NotificationController::createNotification(
                            $imageData['user_id'],  // Celui qui reçoit la notif
                            'comment',               // Type
                            $user_id,                // Celui qui a commenté
                            "a commenté votre photo", // Message
                            $imageId                 // ID de l'image
                        );
                    }
                } catch (Exception $e) {
                    // Ignorer les erreurs de notification, continuer avec le commentaire
                    error_log("Erreur notification comment: " . $e->getMessage());
                }

                Response::success("Commentaire ajouté", [
                    'id' => $this->comment->id,
                    'comment_text' => $this->comment->comment_text
                ], 201);
            } else {
                Response::error("Erreur lors de l'ajout du commentaire", 500);
            }
        } catch (Exception $e) {
            error_log("Erreur create comment: " . $e->getMessage());
            Response::error("Erreur serveur: " . $e->getMessage(), 500);
        }
    }

    // Récupérer les commentaires d'une image
    public function getByImage($imageId) {
        try {
            $this->comment->image_id = $imageId;
            $comments = $this->comment->getByImage();
            $count = $this->comment->countByImage();

            Response::success("Commentaires récupérés", [
                'comments' => $comments,
                'count' => $count
            ]);
        } catch (Exception $e) {
            error_log("Erreur getByImage: " . $e->getMessage());
            Response::error("Erreur serveur: " . $e->getMessage(), 500);
        }
    }

    // Supprimer un commentaire
    public function delete($commentId) {
        $user_id = $this->getUserIdFromToken();
        
        $this->comment->id = $commentId;
        $this->comment->user_id = $user_id;

        if ($this->comment->delete()) {
            Response::success("Commentaire supprimé");
        } else {
            Response::error("Erreur lors de la suppression", 500);
        }
    }
}
?>
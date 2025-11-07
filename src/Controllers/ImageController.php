<?php
// src/Controllers/ImageController.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../Models/Image.php';
require_once __DIR__ . '/../Utils/Response.php';
require_once __DIR__ . '/../Utils/JWT.php';

class ImageController {
    private $db;
    private $image;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->image = new Image($this->db);
    }

    // Vérifier le token JWT et récupérer l'user_id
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

    // Créer une nouvelle image
    public function create() {
        try {
            $user_id = $this->getUserIdFromToken();
            $data = json_decode(file_get_contents("php://input"));

            if (empty($data->title) || empty($data->generated_image)) {
                Response::error("Titre et image requis", 400);
            }

        $this->image->user_id = $user_id;
        $this->image->title = $data->title;
        $this->image->description = $data->description ?? '';
        $this->image->style_type = $data->style_type ?? 'comic';
        $this->image->generated_image = $data->generated_image; // Base64
        $this->image->editor_data = json_encode($data->editor_data ?? []);
        
        // Gestion de l'audio
        if (isset($data->music) && !empty($data->music)) {
            $this->image->audio_data = json_encode($data->music);
            $this->image->has_audio = true;
        } else {
            $this->image->audio_data = null;
            $this->image->has_audio = false;
        }
        
        $this->image->post_type = $data->post_type ?? 'profile';
        $this->image->is_private = isset($data->is_private) ? (bool)$data->is_private : false;
        $this->image->image_type = $data->image_type ?? 'upload';
        
        // Pour les stories, définir une expiration de 24h
        if ($this->image->post_type === 'story') {
            $this->image->expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
        } else {
            $this->image->expires_at = null;
        }

            if ($this->image->create()) {
                Response::success("Image créée avec succès", [
                    'id' => $this->image->id,
                    'title' => $this->image->title
                ], 201);
            } else {
                Response::error("Erreur lors de la création de l'image", 500);
            }
        } catch (Exception $e) {
            error_log("Erreur création image: " . $e->getMessage());
            Response::error("Erreur interne: " . $e->getMessage(), 500);
        }
    }

    // Récupérer toutes les images de l'utilisateur
    public function getMyImages() {
        $user_id = $this->getUserIdFromToken();
        $this->image->user_id = $user_id;

        $images = $this->image->getByUser();

        Response::success("Images récupérées", [
            'images' => $images,
            'count' => count($images)
        ]);
    }

    // Récupérer une image par ID
    public function getById($id) {
        $user_id = $this->getUserIdFromToken();
        
        $this->image->id = $id;
        if (!$this->image->getById()) {
            Response::error("Image non trouvée", 404);
        }

        // Vérifier que l'image appartient à l'utilisateur ou est publique
        if ($this->image->user_id != $user_id && $this->image->is_private) {
            Response::error("Accès refusé", 403);
        }

        Response::success("Image récupérée", [
            'id' => $this->image->id,
            'title' => $this->image->title,
            'description' => $this->image->description,
            'style_type' => $this->image->style_type,
            'generated_image' => $this->image->generated_image,
            'editor_data' => json_decode($this->image->editor_data),
            'audio_data' => json_decode($this->image->audio_data),
            'has_audio' => $this->image->has_audio,
            'post_type' => $this->image->post_type,
            'is_private' => $this->image->is_private,
            'image_type' => $this->image->image_type,
            'expires_at' => $this->image->expires_at,
            'likes_count' => $this->image->likes_count,
            'created_at' => $this->image->created_at
        ]);
    }

    // Supprimer une image
    public function delete($id) {
        $user_id = $this->getUserIdFromToken();
        
        $this->image->id = $id;
        $this->image->user_id = $user_id;

        if ($this->image->delete()) {
            Response::success("Image supprimée");
        } else {
            Response::error("Erreur lors de la suppression", 500);
        }
    }

// Récupérer les images publiques (feed)
    public function getPublicImages() {
        // Récupérer l'user_id si connecté
        $user_id = 0;
        
        $headers = getallheaders();
        $authHeader = isset($headers['Authorization']) ? $headers['Authorization'] : '';
        
        if (!empty($authHeader)) {
            $token = str_replace('Bearer ', '', $authHeader);
            $payload = JWT::decode($token, SECRET_KEY);
            
            if ($payload && isset($payload['user_id'])) {
                $user_id = $payload['user_id'];
            }
        }

        $images = $this->image->getPublicImages(20, 0, $user_id);

        Response::success("Feed récupéré", [
            'images' => $images,
            'count' => count($images)
        ]);
    }
}
?>
<?php
// src/Models/Image.php

class Image {
    private $conn;
    private $table_name = "images";

    public $id;
    public $user_id;
    public $title;
    public $description;
    public $style_type;
    public $original_image;
    public $generated_image;
    public $editor_data;
    public $audio_data;
    public $has_audio;
    public $post_type;
    public $is_private;
    public $image_type;
    public $expires_at;
    public $likes_count;
    public $views_count;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer une nouvelle image
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET user_id = :user_id,
                    title = :title,
                    description = :description,
                    style_type = :style_type,
                    generated_image = :generated_image,
                    editor_data = :editor_data,
                    audio_data = :audio_data,
                    has_audio = :has_audio,
                    post_type = :post_type,
                    is_private = :is_private,
                    image_type = :image_type,
                    expires_at = :expires_at";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->style_type = htmlspecialchars(strip_tags($this->style_type));
        $this->generated_image = htmlspecialchars(strip_tags($this->generated_image));
        
        // Convertir les booléens correctement
        $this->is_private = $this->is_private ? 1 : 0;
        
        // Gérer expires_at pour les stories
        if ($this->expires_at === null || $this->expires_at === '') {
            $this->expires_at = null;
        }
        
        $stmt->bindParam(":user_id", $this->user_id, PDO::PARAM_INT);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":style_type", $this->style_type);
        $stmt->bindParam(":generated_image", $this->generated_image);
        $stmt->bindParam(":editor_data", $this->editor_data);
        $stmt->bindParam(":audio_data", $this->audio_data);
        $stmt->bindParam(":has_audio", $this->has_audio, PDO::PARAM_INT);
        $stmt->bindParam(":post_type", $this->post_type);
        $stmt->bindParam(":is_private", $this->is_private, PDO::PARAM_INT);
        $stmt->bindParam(":image_type", $this->image_type);
        $stmt->bindParam(":expires_at", $this->expires_at);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Récupérer toutes les images d'un utilisateur
    public function getByUser($limit = 50, $offset = 0) {
        $query = "SELECT id, title, description, style_type, generated_image, 
                         audio_data, has_audio, post_type, is_private, image_type, expires_at,
                         likes_count, views_count, created_at
                FROM " . $this->table_name . "
                WHERE user_id = :user_id
                AND (post_type = 'profile' OR (post_type = 'story' AND expires_at > NOW()))
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

// Récupérer une image par ID
    public function getById() {
        $query = "SELECT * FROM " . $this->table_name . "
                WHERE id = :id
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->user_id = $row['user_id'];
            $this->title = $row['title'];
            $this->description = $row['description'];
            $this->style_type = $row['style_type'];
            $this->original_image = $row['original_image'];
            $this->generated_image = $row['generated_image'];
            $this->editor_data = $row['editor_data'];
            $this->audio_data = $row['audio_data'];
            $this->has_audio = $row['has_audio'];
            $this->post_type = $row['post_type'];
            $this->is_private = $row['is_private'];
            $this->image_type = $row['image_type'];
            $this->expires_at = $row['expires_at'];
            $this->likes_count = $row['likes_count'];
            $this->views_count = $row['views_count'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            
            return true;
        }

        return false;
    }

    // Mettre à jour une image
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET title = :title,
                    description = :description,
                    editor_data = :editor_data,
                    is_private = :is_private
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));

        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":editor_data", $this->editor_data);
        $stmt->bindParam(":is_private", $this->is_private);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);

        return $stmt->execute();
    }

    // Supprimer une image
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . "
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);

        return $stmt->execute();
    }

// Récupérer les images publiques (pour le feed)
    public function getPublicImages($limit = 20, $offset = 0, $current_user_id = null) {
        $query = "SELECT i.*, 
                         u.username, 
                         u.avatar,
                         (SELECT COUNT(*) FROM comments WHERE image_id = i.id) as comments_count,
                         CASE WHEN :current_user_id > 0 THEN 
                             (SELECT COUNT(*) FROM likes WHERE image_id = i.id AND user_id = :current_user_id)
                         ELSE 0 END as user_has_liked
                FROM " . $this->table_name . " i
                JOIN users u ON i.user_id = u.id
                WHERE i.is_private = 0 
                AND (i.post_type = 'profile' OR (i.post_type = 'story' AND i.expires_at > NOW()))
                ORDER BY i.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":current_user_id", $current_user_id, PDO::PARAM_INT);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
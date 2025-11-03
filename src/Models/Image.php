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
    public $is_public;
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
                    is_public = :is_public";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->style_type = htmlspecialchars(strip_tags($this->style_type));
        $this->generated_image = htmlspecialchars(strip_tags($this->generated_image));
        
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":style_type", $this->style_type);
        $stmt->bindParam(":generated_image", $this->generated_image);
        $stmt->bindParam(":editor_data", $this->editor_data);
        $stmt->bindParam(":is_public", $this->is_public);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Récupérer toutes les images d'un utilisateur
    public function getByUser($limit = 50, $offset = 0) {
        $query = "SELECT id, title, description, style_type, generated_image, 
                         is_public, likes_count, views_count, created_at
                FROM " . $this->table_name . "
                WHERE user_id = :user_id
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
            $this->is_public = $row['is_public'];
            $this->likes_count = $row['likes_count'];
            $this->views_count = $row['views_count'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            
            // 🔥 IMPORTANT : Retourner les données sous forme d'array
            return $row;
        }

        return false;
    }

    // Mettre à jour une image
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET title = :title,
                    description = :description,
                    editor_data = :editor_data,
                    is_public = :is_public
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));

        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":editor_data", $this->editor_data);
        $stmt->bindParam(":is_public", $this->is_public);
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
                         (SELECT COUNT(*) FROM likes WHERE image_id = i.id AND user_id = :current_user_id) as user_has_liked
                FROM " . $this->table_name . " i
                JOIN users u ON i.user_id = u.id
                WHERE i.is_public = 1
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
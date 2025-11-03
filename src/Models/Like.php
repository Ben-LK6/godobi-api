<?php
// src/Models/Like.php

class Like {
    private $conn;
    private $table_name = "likes";

    public $id;
    public $user_id;
    public $image_id;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Ajouter un like
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET user_id = :user_id,
                    image_id = :image_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":image_id", $this->image_id);

        if ($stmt->execute()) {
            // Incrémenter le compteur de likes dans la table images
            $this->updateImageLikesCount(1);
            return true;
        }

        return false;
    }

    // Retirer un like
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . "
                WHERE user_id = :user_id AND image_id = :image_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":image_id", $this->image_id);

        if ($stmt->execute()) {
            // Décrémenter le compteur de likes dans la table images
            $this->updateImageLikesCount(-1);
            return true;
        }

        return false;
    }

    // Vérifier si l'utilisateur a liké une image
    public function hasLiked() {
        $query = "SELECT id FROM " . $this->table_name . "
                WHERE user_id = :user_id AND image_id = :image_id
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":image_id", $this->image_id);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Mettre à jour le compteur de likes
    private function updateImageLikesCount($increment) {
        $query = "UPDATE images 
                SET likes_count = likes_count + :increment
                WHERE id = :image_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":increment", $increment);
        $stmt->bindParam(":image_id", $this->image_id);
        $stmt->execute();
    }

    // Récupérer les likes d'une image avec infos utilisateurs
    public function getLikesByImage() {
        $query = "SELECT l.*, u.username, u.avatar
                FROM " . $this->table_name . " l
                JOIN users u ON l.user_id = u.id
                WHERE l.image_id = :image_id
                ORDER BY l.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":image_id", $this->image_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
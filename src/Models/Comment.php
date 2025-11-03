<?php
// src/Models/Comment.php

class Comment {
    private $conn;
    private $table_name = "comments";

    public $id;
    public $user_id;
    public $image_id;
    public $comment_text;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer un commentaire
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET user_id = :user_id,
                    image_id = :image_id,
                    comment_text = :comment_text";

        $stmt = $this->conn->prepare($query);

        $this->comment_text = htmlspecialchars(strip_tags($this->comment_text));

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":image_id", $this->image_id);
        $stmt->bindParam(":comment_text", $this->comment_text);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Récupérer les commentaires d'une image
    public function getByImage($limit = 50, $offset = 0) {
        $query = "SELECT c.*, u.username, u.avatar
                FROM " . $this->table_name . " c
                JOIN users u ON c.user_id = u.id
                WHERE c.image_id = :image_id
                ORDER BY c.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":image_id", $this->image_id);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Compter les commentaires d'une image
    public function countByImage() {
        $query = "SELECT COUNT(*) as total
                FROM " . $this->table_name . "
                WHERE image_id = :image_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":image_id", $this->image_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Supprimer un commentaire
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . "
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);

        return $stmt->execute();
    }

    // Mettre à jour un commentaire
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET comment_text = :comment_text
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);

        $this->comment_text = htmlspecialchars(strip_tags($this->comment_text));

        $stmt->bindParam(":comment_text", $this->comment_text);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);

        return $stmt->execute();
    }
}
?>
<?php
// src/Models/Notification.php

class Notification {
    private $conn;
    private $table_name = "notifications";

    public $id;
    public $user_id;
    public $type;
    public $sender_id;
    public $related_id;
    public $message;
    public $is_read;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer une notification
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET user_id = :user_id,
                    type = :type,
                    sender_id = :sender_id,
                    related_id = :related_id,
                    message = :message";

        $stmt = $this->conn->prepare($query);

        $this->message = htmlspecialchars(strip_tags($this->message));

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":type", $this->type);
        $stmt->bindParam(":sender_id", $this->sender_id);
        $stmt->bindParam(":related_id", $this->related_id);
        $stmt->bindParam(":message", $this->message);

        if ($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Récupérer les notifications d'un utilisateur
    public function getUserNotifications($limit = 20) {
        $query = "SELECT n.*,
                    u.username as sender_username,
                    u.avatar as sender_avatar
                FROM " . $this->table_name . " n
                JOIN users u ON n.sender_id = u.id
                WHERE n.user_id = :user_id
                ORDER BY n.created_at DESC
                LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Compter les notifications non lues
    public function countUnread() {
        $query = "SELECT COUNT(*) as unread_count
                FROM " . $this->table_name . "
                WHERE user_id = :user_id AND is_read = 0";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['unread_count'];
    }

    // Marquer une notification comme lue
    public function markAsRead() {
        $query = "UPDATE " . $this->table_name . "
                SET is_read = 1
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);

        return $stmt->execute();
    }

    // Marquer toutes les notifications comme lues
    public function markAllAsRead() {
        $query = "UPDATE " . $this->table_name . "
                SET is_read = 1
                WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);

        return $stmt->execute();
    }

    // Supprimer une notification
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . "
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);

        return $stmt->execute();
    }

    // Supprimer toutes les notifications lues
    public function deleteAllRead() {
        $query = "DELETE FROM " . $this->table_name . "
                WHERE user_id = :user_id AND is_read = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);

        return $stmt->execute();
    }
}
<?php
// src/Models/Friendship.php

class Friendship {
    private $conn;
    private $table_name = "friendships";

    public $id;
    public $user_id;
    public $friend_id;
    public $status;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Envoyer une demande d'ami
    public function create() {
        // Vérifier qu'on n'envoie pas une demande à soi-même
        if ($this->user_id == $this->friend_id) {
            return false;
        }

        // Vérifier si une relation existe déjà
        if ($this->relationshipExists()) {
            return false;
        }

        $query = "INSERT INTO " . $this->table_name . "
                SET user_id = :user_id,
                    friend_id = :friend_id,
                    status = 'pending'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":friend_id", $this->friend_id);

        return $stmt->execute();
    }

    // Vérifier si une relation existe (dans les deux sens)
    public function relationshipExists() {
        $query = "SELECT id FROM " . $this->table_name . "
                WHERE (user_id = :user_id AND friend_id = :friend_id)
                   OR (user_id = :friend_id AND friend_id = :user_id)
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":friend_id", $this->friend_id);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Accepter une demande d'ami
    public function accept() {
        $query = "UPDATE " . $this->table_name . "
                SET status = 'accepted'
                WHERE user_id = :friend_id AND friend_id = :user_id AND status = 'pending'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":friend_id", $this->friend_id);

        return $stmt->execute();
    }

    // Refuser une demande d'ami
    public function reject() {
        $query = "UPDATE " . $this->table_name . "
                SET status = 'rejected'
                WHERE user_id = :friend_id AND friend_id = :user_id AND status = 'pending'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":friend_id", $this->friend_id);

        return $stmt->execute();
    }

    // Retirer un ami
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . "
                WHERE (user_id = :user_id AND friend_id = :friend_id)
                   OR (user_id = :friend_id AND friend_id = :user_id)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":friend_id", $this->friend_id);

        return $stmt->execute();
    }

    // Récupérer les amis (status = accepted)
    public function getFriends() {
        $query = "SELECT u.id, u.username, u.email, u.avatar, u.bio, f.created_at as friend_since
                FROM " . $this->table_name . " f
                JOIN users u ON (
                    (f.user_id = :user_id AND f.friend_id = u.id)
                    OR (f.friend_id = :user_id AND f.user_id = u.id)
                )
                WHERE f.status = 'accepted'
                ORDER BY f.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Récupérer les demandes reçues (pending)
    public function getPendingRequests() {
        $query = "SELECT u.id, u.username, u.email, u.avatar, u.bio, f.created_at as requested_at
                FROM " . $this->table_name . " f
                JOIN users u ON f.user_id = u.id
                WHERE f.friend_id = :user_id AND f.status = 'pending'
                ORDER BY f.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Récupérer les demandes envoyées (pending)
    public function getSentRequests() {
        $query = "SELECT u.id, u.username, u.email, u.avatar, u.bio, f.created_at as requested_at
                FROM " . $this->table_name . " f
                JOIN users u ON f.friend_id = u.id
                WHERE f.user_id = :user_id AND f.status = 'pending'
                ORDER BY f.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Vérifier le statut d'amitié avec un utilisateur
    public function getFriendshipStatus() {
        $query = "SELECT status, 
                        CASE 
                            WHEN user_id = :user_id THEN 'sent'
                            ELSE 'received'
                        END as direction
                FROM " . $this->table_name . "
                WHERE (user_id = :user_id AND friend_id = :friend_id)
                   OR (user_id = :friend_id AND friend_id = :user_id)
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":friend_id", $this->friend_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Compter les amis
    public function countFriends() {
        $query = "SELECT COUNT(*) as total
                FROM " . $this->table_name . "
                WHERE ((user_id = :user_id OR friend_id = :user_id) AND status = 'accepted')";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] / 2; // Divisé par 2 car la relation existe dans les deux sens
    }
}
?>
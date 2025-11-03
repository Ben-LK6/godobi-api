<?php
// src/Models/Message.php

class Message {
    private $conn;
    private $table_name = "messages";

    public $id;
    public $sender_id;
    public $receiver_id;
    public $message_text;
    public $image_id;
    public $is_read;
    public $sent_at;
    public $read_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Envoyer un message
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET sender_id = :sender_id,
                    receiver_id = :receiver_id,
                    message_text = :message_text";

        $stmt = $this->conn->prepare($query);

        $this->message_text = strip_tags($this->message_text);

        $stmt->bindParam(":sender_id", $this->sender_id);
        $stmt->bindParam(":receiver_id", $this->receiver_id);
        $stmt->bindParam(":message_text", $this->message_text);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Récupérer les conversations (liste des personnes avec qui on a échangé)
    public function getConversations() {
        $query = "SELECT 
                    u.id as contact_id,
                    u.username,
                    u.avatar,
                    u.email,
                    (
                        SELECT m2.message_text 
                        FROM messages m2
                        WHERE (m2.sender_id = :user_id AND m2.receiver_id = u.id)
                        OR (m2.sender_id = u.id AND m2.receiver_id = :user_id)
                        ORDER BY m2.sent_at DESC 
                        LIMIT 1
                    ) as last_message,
                    (
                        SELECT m3.sent_at 
                        FROM messages m3
                        WHERE (m3.sender_id = :user_id AND m3.receiver_id = u.id)
                        OR (m3.sender_id = u.id AND m3.receiver_id = :user_id)
                        ORDER BY m3.sent_at DESC 
                        LIMIT 1
                    ) as last_message_time,
                    (
                        SELECT COUNT(*) 
                        FROM messages m4
                        WHERE m4.sender_id = u.id 
                        AND m4.receiver_id = :user_id 
                        AND m4.is_read = 0
                    ) as unread_count
                FROM users u
                WHERE u.id IN (
                    SELECT DISTINCT 
                        CASE 
                            WHEN sender_id = :user_id THEN receiver_id
                            ELSE sender_id
                        END as contact_id
                    FROM messages
                    WHERE sender_id = :user_id OR receiver_id = :user_id
                )
                ORDER BY last_message_time DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->sender_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Récupérer les messages d'une conversation
    public function getConversationMessages($limit = 50, $offset = 0) {
        $query = "SELECT m.id, m.sender_id, m.receiver_id, m.message_text, m.is_read, m.sent_at,
                    sender.username as sender_username,
                    sender.avatar as sender_avatar,
                    receiver.username as receiver_username,
                    receiver.avatar as receiver_avatar
                FROM " . $this->table_name . " m
                JOIN users sender ON m.sender_id = sender.id
                JOIN users receiver ON m.receiver_id = receiver.id
                WHERE (m.sender_id = :user_id AND m.receiver_id = :contact_id)
                OR (m.sender_id = :contact_id AND m.receiver_id = :user_id)
                ORDER BY m.sent_at ASC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->sender_id);
        $stmt->bindParam(":contact_id", $this->receiver_id);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Marquer les messages comme lus
    public function markAsRead() {
        $query = "UPDATE " . $this->table_name . "
                SET is_read = 1
                WHERE sender_id = :sender_id 
                  AND receiver_id = :receiver_id 
                  AND is_read = 0";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":sender_id", $this->sender_id);
        $stmt->bindParam(":receiver_id", $this->receiver_id);

        return $stmt->execute();
    }

    // Compter les messages non lus
    public function countUnread() {
        $query = "SELECT COUNT(*) as total
                FROM " . $this->table_name . "
                WHERE receiver_id = :user_id AND is_read = 0";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->receiver_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Supprimer un message
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . "
                WHERE id = :id AND sender_id = :sender_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":sender_id", $this->sender_id);

        return $stmt->execute();
    }
}
?>
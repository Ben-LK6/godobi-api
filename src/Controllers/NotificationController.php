<?php
// src/Controllers/NotificationController.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Notification.php';
require_once __DIR__ . '/../Utils/Response.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';

class NotificationController {
    private $db;
    private $notification;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->notification = new Notification($this->db);
    }

    // Récupérer les notifications
    public function getNotifications() {
        $authMiddleware = new AuthMiddleware();
        $user = $authMiddleware->authenticate();
        if (!$user) return;
        
        $user_id = $user['id'];

        $this->notification->user_id = $user_id;
        $notifications = $this->notification->getUserNotifications(50);

        Response::success("Notifications récupérées", [
            'notifications' => $notifications
        ]);
    }

    // Compter les notifications non lues
    public function countUnread() {
        $authMiddleware = new \App\Middleware\AuthMiddleware();
        $user = $authMiddleware->authenticate();
        if (!$user) return;
        
        $user_id = $user['id'];

        $this->notification->user_id = $user_id;
        $unread_count = $this->notification->countUnread();

        Response::success("Compteur récupéré", [
            'unread_count' => (int)$unread_count
        ]);
    }

    // Marquer une notification comme lue
    public function markAsRead($notification_id) {
        $authMiddleware = new AuthMiddleware();
        $user = $authMiddleware->authenticate();
        if (!$user) return;
        
        $user_id = $user['id'];

        $this->notification->id = $notification_id;
        $this->notification->user_id = $user_id;

        if ($this->notification->markAsRead()) {
            Response::success("Notification marquée comme lue");
        } else {
            Response::error("Erreur lors du marquage", 500);
        }
    }

    // Marquer toutes les notifications comme lues
    public function markAllAsRead() {
        $authMiddleware = new AuthMiddleware();
        $user = $authMiddleware->authenticate();
        if (!$user) return;
        
        $user_id = $user['id'];

        $this->notification->user_id = $user_id;

        if ($this->notification->markAllAsRead()) {
            Response::success("Toutes les notifications marquées comme lues");
        } else 
        {
            Response::error("Erreur lors du marquage", 500);
        }
    }

    // Supprimer une notification
    public function deleteNotification($notification_id) {
        $authMiddleware = new AuthMiddleware();
        $user = $authMiddleware->authenticate();
        if (!$user) return;
        
        $user_id = $user['id'];

        $this->notification->id = $notification_id;
        $this->notification->user_id = $user_id;

        if ($this->notification->delete()) {
            Response::success("Notification supprimée");
        } else {
            Response::error("Erreur lors de la suppression", 500);
        }
    }

    // Supprimer toutes les notifications lues
    public function deleteAllRead() {
        $authMiddleware = new AuthMiddleware();
        $user = $authMiddleware->authenticate();
        if (!$user) return;
        
        $user_id = $user['id'];

        $this->notification->user_id = $user_id;

        if ($this->notification->deleteAllRead()) {
            Response::success("Notifications lues supprimées");
        } else {
            Response::error("Erreur lors de la suppression", 500);
        }
    }

    // Créer une notification (fonction helper)
    public static function createNotification($user_id, $type, $sender_id, $message, $related_id = null) {
        $database = new Database();
        $db = $database->getConnection();
        $notification = new Notification($db);

        $notification->user_id = $user_id;
        $notification->type = $type;
        $notification->sender_id = $sender_id;
        $notification->related_id = $related_id;
        $notification->message = $message;

        return $notification->create();
    }
}
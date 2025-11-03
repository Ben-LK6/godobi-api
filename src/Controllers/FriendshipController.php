<?php
// src/Controllers/FriendshipController.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../Models/Friendship.php';
require_once __DIR__ . '/../Utils/Response.php';
require_once __DIR__ . '/../Utils/JWT.php';
require_once __DIR__ . '/../Controllers/NotificationController.php';

class FriendshipController {
    private $db;
    private $friendship;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->friendship = new Friendship($this->db);
    }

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

    // Envoyer une demande d'ami
    public function sendRequest($friendId) {
        $user_id = $this->getUserIdFromToken();

        if ($user_id == $friendId) {
            Response::error("Vous ne pouvez pas vous ajouter vous-même", 400);
        }

        $this->friendship->user_id = $user_id;
        $this->friendship->friend_id = $friendId;

        if ($this->friendship->relationshipExists()) {
            Response::error("Une relation existe déjà avec cet utilisateur", 400);
        }

        if ($this->friendship->create()) {
            // 🔔 NOTIFICATION : Demande d'ami envoyée
            NotificationController::createNotification(
                $friendId,              // Celui qui reçoit la demande
                'friend_request',       // Type
                $user_id,               // Celui qui envoie
                "vous a envoyé une demande d'ami",  // Message
                null                    // Pas de related_id
            );
            
            Response::success("Demande d'ami envoyée", [], 201);
        } else {
            Response::error("Erreur lors de l'envoi de la demande", 500);
        }
    }

    // Accepter une demande d'ami
    public function acceptRequest($friendId) {
        $user_id = $this->getUserIdFromToken();

        $this->friendship->user_id = $user_id;
        $this->friendship->friend_id = $friendId;

        if ($this->friendship->accept()) {
            // 🔔 NOTIFICATION : Demande acceptée
            NotificationController::createNotification(
                $friendId,              // Celui qui a envoyé la demande
                'friend_accept',        // Type
                $user_id,               // Celui qui accepte
                "a accepté votre demande d'ami",  // Message
                null                    // Pas de related_id
            );
            
            Response::success("Demande d'ami acceptée");
        } else {
            Response::error("Erreur lors de l'acceptation", 500);
        }
    }

    // Refuser une demande d'ami
    public function rejectRequest($friendId) {
        $user_id = $this->getUserIdFromToken();

        $this->friendship->user_id = $user_id;
        $this->friendship->friend_id = $friendId;

        if ($this->friendship->reject()) {
            Response::success("Demande d'ami refusée");
        } else {
            Response::error("Erreur lors du refus", 500);
        }
    }

    // Retirer un ami
    public function removeFriend($friendId) {
        $user_id = $this->getUserIdFromToken();

        $this->friendship->user_id = $user_id;
        $this->friendship->friend_id = $friendId;

        if ($this->friendship->delete()) {
            Response::success("Ami retiré");
        } else {
            Response::error("Erreur lors de la suppression", 500);
        }
    }

    // Récupérer la liste des amis
    public function getFriends() {
        $user_id = $this->getUserIdFromToken();

        $this->friendship->user_id = $user_id;
        $friends = $this->friendship->getFriends();

        Response::success("Amis récupérés", [
            'friends' => $friends,
            'count' => count($friends)
        ]);
    }

    // Récupérer les demandes reçues
    public function getPendingRequests() {
        $user_id = $this->getUserIdFromToken();

        $this->friendship->user_id = $user_id;
        $requests = $this->friendship->getPendingRequests();

        Response::success("Demandes reçues", [
            'requests' => $requests,
            'count' => count($requests)
        ]);
    }

    // Récupérer les demandes envoyées
    public function getSentRequests() {
        $user_id = $this->getUserIdFromToken();

        $this->friendship->user_id = $user_id;
        $requests = $this->friendship->getSentRequests();

        Response::success("Demandes envoyées", [
            'requests' => $requests,
            'count' => count($requests)
        ]);
    }

    // Vérifier le statut avec un utilisateur
    public function checkStatus($friendId) {
        $user_id = $this->getUserIdFromToken();

        $this->friendship->user_id = $user_id;
        $this->friendship->friend_id = $friendId;

        $status = $this->friendship->getFriendshipStatus();

        if ($status) {
            Response::success("Statut récupéré", $status);
        } else {
            Response::success("Aucune relation", ['status' => 'none']);
        }
    }

    // Rechercher des utilisateurs
    public function searchUsers() {
        $user_id = $this->getUserIdFromToken();
        $data = json_decode(file_get_contents("php://input"));

        if (empty($data->search)) {
            Response::error("Terme de recherche requis", 400);
        }

        $search = htmlspecialchars(strip_tags($data->search));

        $query = "SELECT id, username, email, avatar, bio
                FROM users
                WHERE id != :user_id 
                AND (username LIKE :search OR email LIKE :search)
                LIMIT 20";

        $stmt = $this->db->prepare($query);
        $searchTerm = "%{$search}%";
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":search", $searchTerm);
        $stmt->execute();

        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        Response::success("Résultats de recherche", [
            'users' => $users,
            'count' => count($users)
        ]);
    }
}
?>
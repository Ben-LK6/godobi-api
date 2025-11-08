<?php

class Story {
    private $db;

    public function __construct() {
        require_once __DIR__ . '/../../config/database.php';
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Créer une nouvelle story
    public function create($data) {
        $sql = "INSERT INTO stories (user_id, media_url, media_type, created_at) 
                VALUES (:user_id, :media_url, :media_type, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $data['user_id'],
            ':media_url' => $data['media_url'],
            ':media_type' => $data['media_type']
        ]);
        
        return $this->db->lastInsertId();
    }

    // Récupérer les stories des amis (groupées par utilisateur)
    public function getFriendsStories($userId) {
        $sql = "SELECT s.*, u.username, u.email
                FROM stories s
                JOIN users u ON s.user_id = u.id
                JOIN friends f ON (f.user_id = :user_id AND f.friend_id = s.user_id) 
                   OR (f.friend_id = :user_id AND f.user_id = s.user_id)
                WHERE f.status = 'accepted' 
                  AND s.created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                ORDER BY s.created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $stories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Grouper par utilisateur
        $groupedStories = [];
        foreach ($stories as $story) {
            $userId = $story['user_id'];
            if (!isset($groupedStories[$userId])) {
                $groupedStories[$userId] = [
                    'userId' => $userId,
                    'username' => $story['username'],
                    'email' => $story['email'],
                    'items' => []
                ];
            }
            $groupedStories[$userId]['items'][] = [
                'id' => $story['id'],
                'media_url' => $story['media_url'],
                'media_type' => $story['media_type'],
                'created_at' => $story['created_at']
            ];
        }

        return array_values($groupedStories);
    }

    // Récupérer les stories d'un utilisateur
    public function getUserStories($userId) {
        $sql = "SELECT s.*, u.username
                FROM stories s
                JOIN users u ON s.user_id = u.id
                WHERE s.user_id = :user_id 
                  AND s.created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                ORDER BY s.created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $stories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($stories)) {
            return [];
        }

        // Grouper en format similaire
        return [[
            'userId' => $userId,
            'username' => $stories[0]['username'],
            'items' => array_map(function($story) {
                return [
                    'id' => $story['id'],
                    'media_url' => $story['media_url'],
                    'media_type' => $story['media_type'],
                    'created_at' => $story['created_at']
                ];
            }, $stories)
        ]];
    }

    // Récupérer une story par ID
    public function getById($id) {
        $sql = "SELECT * FROM stories WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Supprimer une story
    public function delete($id) {
        $sql = "DELETE FROM stories WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    // Marquer une story comme vue
    public function markAsViewed($storyId, $userId) {
        $sql = "INSERT IGNORE INTO story_views (story_id, user_id, viewed_at) 
                VALUES (:story_id, :user_id, NOW())";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':story_id' => $storyId,
            ':user_id' => $userId
        ]);
    }

    // Nettoyer les stories expirées (plus de 24h)
    public function cleanExpiredStories() {
        $sql = "DELETE FROM stories WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute();
    }
}
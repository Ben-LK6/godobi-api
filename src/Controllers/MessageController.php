<?php
// src/Controllers/MessageController.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../Models/Message.php';
require_once __DIR__ . '/../Utils/Response.php';
require_once __DIR__ . '/../Utils/JWT.php';
require_once __DIR__ . '/../Controllers/NotificationController.php';

class MessageController {
    private $db;
    private $message;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->message = new Message($this->db);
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

    // Envoyer un message
    public function send() {
        $user_id = $this->getUserIdFromToken();
        $data = json_decode(file_get_contents("php://input"));

        if (empty($data->receiver_id) || empty($data->message_text)) {
            Response::error("Destinataire et message requis", 400);
        }

        if ($user_id == $data->receiver_id) {
            Response::error("Vous ne pouvez pas vous envoyer un message", 400);
        }

        $this->message->sender_id = $user_id;
        $this->message->receiver_id = $data->receiver_id;
        $this->message->message_text = $data->message_text;

        if ($this->message->create()) {
            // 🔔 NOTIFICATION : Nouveau message
            NotificationController::createNotification(
                $data->receiver_id,     // Celui qui reçoit le message
                'message',              // Type
                $user_id,               // Celui qui envoie
                "vous a envoyé un message",  // Message
                $this->message->id      // ID du message
            );

            Response::success("Message envoyé", [
                'id' => $this->message->id,
                'sender_id' => $user_id,
                'receiver_id' => $data->receiver_id,
                'message_text' => $this->message->message_text,
                'sent_at' => date('Y-m-d H:i:s'),
                'is_read' => false
            ], 201);
        } else {
            Response::error("Erreur lors de l'envoi du message", 500);
        }
    }

    // Récupérer la liste des conversations
    public function getConversations() {
        $user_id = $this->getUserIdFromToken();

        $this->message->sender_id = $user_id;
        $conversations = $this->message->getConversations();

        Response::success("Conversations récupérées", [
            'conversations' => $conversations,
            'count' => count($conversations)
        ]);
    }

    // Récupérer les messages d'une conversation
    public function getMessages($contactId) {
        $user_id = $this->getUserIdFromToken();

        $this->message->sender_id = $user_id;
        $this->message->receiver_id = $contactId;

        $messages = $this->message->getConversationMessages();

        // Marquer comme lus
        $this->message->markAsRead();

        Response::success("Messages récupérés", [
            'messages' => $messages,
            'count' => count($messages)
        ]);
    }

    // Compter les messages non lus
    public function countUnread() {
        $user_id = $this->getUserIdFromToken();

        $this->message->receiver_id = $user_id;
        $count = $this->message->countUnread();

        Response::success("Messages non lus", ['unread_count' => $count]);
    }

    // Supprimer un message
    public function delete($messageId) {
        $user_id = $this->getUserIdFromToken();

        $this->message->id = $messageId;
        $this->message->sender_id = $user_id;

        if ($this->message->delete()) {
            Response::success("Message supprimé");
        } else {
            Response::error("Erreur lors de la suppression", 500);
        }
    }
}
?>
<?php
// src/Controllers/AudioController.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../Utils/Response.php';
require_once __DIR__ . '/../Utils/JWT.php';

class AudioController {
    private $db;
    private $uploadDir;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->uploadDir = __DIR__ . '/../../public/uploads/audio/';
        
        // Créer le dossier audio s'il n'existe pas
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    // Vérifier le token JWT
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

    // Upload d'un fichier audio
    public function upload() {
        try {
            $user_id = $this->getUserIdFromToken();

            if (!isset($_FILES['audio']) || $_FILES['audio']['error'] !== UPLOAD_ERR_OK) {
                Response::error("Aucun fichier audio reçu", 400);
            }

            $file = $_FILES['audio'];
            
            // Validation du fichier
            $allowedTypes = ['audio/mp3', 'audio/wav', 'audio/ogg', 'audio/m4a', 'audio/aac', 'audio/mpeg'];
            $maxSize = 10 * 1024 * 1024; // 10MB

            if (!in_array($file['type'], $allowedTypes)) {
                Response::error("Format audio non supporté", 400);
            }

            if ($file['size'] > $maxSize) {
                Response::error("Fichier trop volumineux (max 10MB)", 400);
            }

            // Générer un nom unique
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = $user_id . '_' . time() . '_' . uniqid() . '.' . $extension;
            $filepath = $this->uploadDir . $filename;

            // Déplacer le fichier
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                Response::error("Erreur lors de l'upload", 500);
            }

            // Obtenir les métadonnées audio
            $audioInfo = $this->getAudioInfo($filepath);

            $audioData = [
                'id' => time(),
                'name' => pathinfo($file['name'], PATHINFO_FILENAME),
                'artist' => 'Ma musique',
                'duration' => $audioInfo['duration'] ?? 0,
                'url' => '/uploads/audio/' . $filename,
                'filename' => $filename,
                'size' => $file['size'],
                'type' => $file['type'],
                'isCustom' => true,
                'uploadedAt' => date('Y-m-d H:i:s')
            ];

            Response::success("Audio uploadé avec succès", $audioData, 201);

        } catch (Exception $e) {
            error_log("Erreur upload audio: " . $e->getMessage());
            Response::error("Erreur interne: " . $e->getMessage(), 500);
        }
    }

    // Obtenir les informations d'un fichier audio
    private function getAudioInfo($filepath) {
        $info = [];
        
        // Utiliser getID3 si disponible, sinon estimation basique
        if (function_exists('getid3_analyze')) {
            $getID3 = new getID3;
            $fileInfo = $getID3->analyze($filepath);
            
            if (isset($fileInfo['playtime_seconds'])) {
                $info['duration'] = round($fileInfo['playtime_seconds']);
            }
        } else {
            // Estimation basique basée sur la taille du fichier
            $fileSize = filesize($filepath);
            $estimatedDuration = $fileSize / (128 * 1024 / 8); // Estimation pour 128kbps
            $info['duration'] = round($estimatedDuration);
        }
        
        return $info;
    }

    // Supprimer un fichier audio
    public function delete() {
        try {
            $user_id = $this->getUserIdFromToken();
            $data = json_decode(file_get_contents("php://input"));

            if (empty($data->filename)) {
                Response::error("Nom de fichier requis", 400);
            }

            $filename = $data->filename;
            $filepath = $this->uploadDir . $filename;

            // Vérifier que le fichier appartient à l'utilisateur
            if (!preg_match('/^' . $user_id . '_/', $filename)) {
                Response::error("Accès refusé", 403);
            }

            if (file_exists($filepath)) {
                if (unlink($filepath)) {
                    Response::success("Fichier audio supprimé");
                } else {
                    Response::error("Erreur lors de la suppression", 500);
                }
            } else {
                Response::error("Fichier non trouvé", 404);
            }

        } catch (Exception $e) {
            error_log("Erreur suppression audio: " . $e->getMessage());
            Response::error("Erreur interne: " . $e->getMessage(), 500);
        }
    }

    // Lister les fichiers audio de l'utilisateur
    public function getMyAudios() {
        try {
            $user_id = $this->getUserIdFromToken();
            $files = [];

            if (is_dir($this->uploadDir)) {
                $pattern = $this->uploadDir . $user_id . '_*';
                $userFiles = glob($pattern);

                foreach ($userFiles as $filepath) {
                    $filename = basename($filepath);
                    $fileInfo = pathinfo($filepath);
                    
                    $files[] = [
                        'filename' => $filename,
                        'name' => $fileInfo['filename'],
                        'size' => filesize($filepath),
                        'url' => '/uploads/audio/' . $filename,
                        'uploadedAt' => date('Y-m-d H:i:s', filemtime($filepath))
                    ];
                }
            }

            Response::success("Fichiers audio récupérés", [
                'files' => $files,
                'count' => count($files)
            ]);

        } catch (Exception $e) {
            error_log("Erreur récupération audios: " . $e->getMessage());
            Response::error("Erreur interne: " . $e->getMessage(), 500);
        }
    }
}
?>
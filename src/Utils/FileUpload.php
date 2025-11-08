<?php

namespace App\Utils;

class FileUpload {
    private $uploadDir;
    private $allowedTypes;
    private $maxSize;

    public function __construct() {
        $this->uploadDir = __DIR__ . '/../../public/uploads/';
        $this->allowedTypes = [
            'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp',
            'video/mp4', 'video/webm', 'video/ogg'
        ];
        $this->maxSize = 50 * 1024 * 1024; // 50MB
    }

    public function uploadFile($file, $subfolder = '') {
        try {
            // Vérifications de base
            if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
                return ['success' => false, 'message' => 'Erreur lors de l\'upload'];
            }

            // Vérifier la taille
            if ($file['size'] > $this->maxSize) {
                return ['success' => false, 'message' => 'Fichier trop volumineux'];
            }

            // Vérifier le type MIME
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, $this->allowedTypes)) {
                return ['success' => false, 'message' => 'Type de fichier non autorisé'];
            }

            // Créer le dossier de destination
            $targetDir = $this->uploadDir . ($subfolder ? $subfolder . '/' : '');
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            // Générer un nom unique
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '_' . time() . '.' . $extension;
            $targetPath = $targetDir . $filename;

            // Déplacer le fichier
            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $url = '/uploads/' . ($subfolder ? $subfolder . '/' : '') . $filename;
                return [
                    'success' => true,
                    'url' => $url,
                    'filename' => $filename,
                    'path' => $targetPath
                ];
            } else {
                return ['success' => false, 'message' => 'Erreur lors de la sauvegarde'];
            }

        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erreur interne'];
        }
    }

    public function deleteFile($url) {
        try {
            $filePath = $this->uploadDir . ltrim($url, '/uploads/');
            if (file_exists($filePath)) {
                return unlink($filePath);
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
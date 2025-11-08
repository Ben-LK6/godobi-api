<?php
// src/Middleware/AuthMiddleware.php

namespace App\Middleware;

use App\Utils\Response;

class AuthMiddleware {
    public function authenticate() {
        $headers = getallheaders();
        
        if (!isset($headers['Authorization'])) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Token manquant'
            ]);
            exit;
        }

        $authHeader = $headers['Authorization'];
        $token = str_replace('Bearer ', '', $authHeader);

        try {
            // Décoder le token JWT manuellement (version simple)
            $parts = explode('.', $token);
            
            if (count($parts) !== 3) {
                http_response_code(401);
                echo json_encode([
                    'success' => false,
                    'message' => 'Token invalide'
                ]);
                exit;
            }

            $payload = json_decode(base64_decode($parts[1]), true);

            if (!$payload || !isset($payload['user_id'])) {
                http_response_code(401);
                echo json_encode([
                    'success' => false,
                    'message' => 'Token invalide'
                ]);
                exit;
            }

            // Vérifier l'expiration
            if (isset($payload['exp']) && $payload['exp'] < time()) {
                http_response_code(401);
                echo json_encode([
                    'success' => false,
                    'message' => 'Token expiré'
                ]);
                exit;
            }

            return [
                'id' => $payload['user_id'],
                'email' => $payload['email'] ?? null
            ];

        } catch (Exception $e) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Token invalide'
            ]);
            exit;
        }
    }
}
<?php
// src/Controllers/AuthController.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Utils/Response.php';
require_once __DIR__ . '/../Utils/Validator.php';
require_once __DIR__ . '/../Utils/JWT.php';

class AuthController {
    private $db;
    private $user;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->user = new User($this->db);
    }

    // Inscription
    public function register() {
        $data = json_decode(file_get_contents("php://input"));

        // Validation des données
        $errors = [];

        if (empty($data->username)) {
            $errors['username'] = "Le nom d'utilisateur est requis";
        } elseif (!Validator::validateUsername($data->username)) {
            $errors['username'] = "Le nom d'utilisateur doit contenir au moins 3 caractères et uniquement des lettres, chiffres et underscore";
        }

        if (empty($data->email)) {
            $errors['email'] = "L'email est requis";
        } elseif (!Validator::validateEmail($data->email)) {
            $errors['email'] = "Email invalide";
        }

        if (empty($data->password)) {
            $errors['password'] = "Le mot de passe est requis";
        } elseif (!Validator::validatePassword($data->password)) {
            $errors['password'] = "Le mot de passe doit contenir au moins 6 caractères";
        }

        if (empty($data->birthdate)) {
            $errors['birthdate'] = "La date de naissance est requise";
        } elseif (!Validator::validateAge($data->birthdate)) {
            $errors['birthdate'] = "Tu dois avoir au moins 13 ans";
        }

        if (!empty($errors)) {
            Response::error("Erreurs de validation", 400, $errors);
        }

        // Vérifier si l'email existe déjà
        $this->user->email = $data->email;
        if ($this->user->emailExists()) {
            Response::error("Cet email est déjà utilisé", 409);
        }

        // Vérifier si le username existe déjà
        $this->user->username = $data->username;
        if ($this->user->usernameExists()) {
            Response::error("Ce nom d'utilisateur est déjà pris", 409);
        }

        // Créer l'utilisateur
        $this->user->password = $data->password;
        $this->user->birthdate = $data->birthdate;
        $this->user->language = !empty($data->language) ? $data->language : 'fr';

        if ($this->user->create()) {
            // Générer le token
            $token = JWT::generateToken($this->user->id, $this->user->email);

            Response::success("Compte créé avec succès", [
                'token' => $token,
                'user' => [
                    'id' => $this->user->id,
                    'username' => $this->user->username,
                    'email' => $this->user->email,
                    'language' => $this->user->language
                ]
            ], 201);
        } else {
            Response::error("Erreur lors de la création du compte", 500);
        }
    }

    // Connexion
    public function login() {
        $data = json_decode(file_get_contents("php://input"));

        // Validation
        if (empty($data->email) || empty($data->password)) {
            Response::error("Email et mot de passe requis", 400);
        }

        // Vérifier si l'utilisateur existe
        $this->user->email = $data->email;
        if (!$this->user->emailExists()) {
            Response::error("Email ou mot de passe incorrect", 401);
        }

        // Vérifier si le compte est actif
        if (!$this->user->is_active) {
            Response::error("Ton compte a été désactivé", 403);
        }

        // Vérifier le mot de passe
        if (!password_verify($data->password, $this->user->password)) {
            Response::error("Email ou mot de passe incorrect", 401);
        }

        // Mettre à jour la dernière connexion
        $this->user->updateLastLogin();

        // Générer le token
        $token = JWT::generateToken($this->user->id, $this->user->email);

        Response::success("Connexion réussie", [
            'token' => $token,
            'user' => [
                'id' => $this->user->id,
                'username' => $this->user->username,
                'email' => $this->user->email,
                'avatar' => $this->user->avatar,
                'bio' => $this->user->bio,
                'language' => $this->user->language
            ]
        ]);
    }
}
?>
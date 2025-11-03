<?php
// src/Models/User.php

class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $username;
    public $email;
    public $password;
    public $avatar;
    public $bio;
    public $birthdate;
    public $language;
    public $is_verified;
    public $is_active;
    public $created_at;
    public $updated_at;
    public $last_login;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer un nouvel utilisateur
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET username = :username,
                    email = :email,
                    password = :password,
                    birthdate = :birthdate,
                    language = :language";

        $stmt = $this->conn->prepare($query);

        // Nettoyer les données
        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->password = password_hash($this->password, PASSWORD_BCRYPT);
        $this->birthdate = htmlspecialchars(strip_tags($this->birthdate));
        $this->language = htmlspecialchars(strip_tags($this->language));

        // Lier les valeurs
        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":password", $this->password);
        $stmt->bindParam(":birthdate", $this->birthdate);
        $stmt->bindParam(":language", $this->language);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Vérifier si l'email existe déjà
    public function emailExists() {
        $query = "SELECT id, username, email, password, avatar, bio, birthdate, language, is_verified, is_active
                FROM " . $this->table_name . "
                WHERE email = :email
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->id = $row['id'];
            $this->username = $row['username'];
            $this->email = $row['email'];
            $this->password = $row['password'];
            $this->avatar = $row['avatar'];
            $this->bio = $row['bio'];
            $this->birthdate = $row['birthdate'];
            $this->language = $row['language'];
            $this->is_verified = $row['is_verified'];
            $this->is_active = $row['is_active'];
            return true;
        }

        return false;
    }

    // Vérifier si le username existe déjà
    public function usernameExists() {
        $query = "SELECT id FROM " . $this->table_name . "
                WHERE username = :username
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $this->username);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Récupérer un utilisateur par ID
    public function getById() {
        $query = "SELECT id, username, email, avatar, bio, birthdate, language, is_verified, is_active, created_at, last_login
                FROM " . $this->table_name . "
                WHERE id = :id
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->username = $row['username'];
            $this->email = $row['email'];
            $this->avatar = $row['avatar'];
            $this->bio = $row['bio'];
            $this->birthdate = $row['birthdate'];
            $this->language = $row['language'];
            $this->is_verified = $row['is_verified'];
            $this->is_active = $row['is_active'];
            $this->created_at = $row['created_at'];
            $this->last_login = $row['last_login'];
            return true;
        }

        return false;
    }

    // Mettre à jour la dernière connexion
    public function updateLastLogin() {
        $query = "UPDATE " . $this->table_name . "
                SET last_login = NOW()
                WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute();
    }

    // Mettre à jour le profil
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET username = :username,
                    bio = :bio,
                    avatar = :avatar,
                    language = :language
                WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->bio = htmlspecialchars(strip_tags($this->bio));
        $this->avatar = htmlspecialchars(strip_tags($this->avatar));
        $this->language = htmlspecialchars(strip_tags($this->language));

        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":bio", $this->bio);
        $stmt->bindParam(":avatar", $this->avatar);
        $stmt->bindParam(":language", $this->language);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }
}
?>
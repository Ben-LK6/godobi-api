<?php
// src/Utils/Validator.php

class Validator {
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function validateUsername($username) {
        return strlen($username) >= MIN_USERNAME_LENGTH && 
               preg_match('/^[a-zA-Z0-9_]+$/', $username);
    }

    public static function validatePassword($password) {
        return strlen($password) >= MIN_PASSWORD_LENGTH;
    }

    public static function validateAge($birthdate) {
        $birth = new DateTime($birthdate);
        $today = new DateTime();
        $age = $today->diff($birth)->y;
        return $age >= MIN_AGE;
    }

    public static function sanitize($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
}
?>
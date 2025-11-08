<?php
// config/config.php

// Configuration générale
define('SECRET_KEY', 'ton_secret_key_super_securise_123456');  // Change ça en production
define('TOKEN_EXPIRATION', 86400);  // 24 heures en secondes
define('REFRESH_TOKEN_EXPIRATION', 604800);  // 7 jours

// Chemins
define('UPLOAD_DIR', __DIR__ . '/../public/uploads/');
define('MAX_FILE_SIZE', 10485760);  // 10 MB en bytes

// CORS
define('ALLOWED_ORIGINS', ['http://localhost:3000']);

// Validation
define('MIN_PASSWORD_LENGTH', 6);
define('MIN_USERNAME_LENGTH', 3);
define('MIN_AGE', 13);

?>
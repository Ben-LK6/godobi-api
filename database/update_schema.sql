-- Mise à jour du schéma pour supporter les stories et la confidentialité

USE godobi_db;

-- Ajouter les nouveaux champs à la table images
ALTER TABLE images 
ADD COLUMN post_type ENUM('profile', 'story') DEFAULT 'profile' AFTER is_public,
ADD COLUMN is_private BOOLEAN DEFAULT FALSE AFTER post_type,
ADD COLUMN image_type VARCHAR(50) DEFAULT 'upload' AFTER is_private,
ADD COLUMN expires_at TIMESTAMP NULL AFTER image_type;

-- Mettre à jour l'index pour is_public -> is_private
DROP INDEX idx_public ON images;
ALTER TABLE images DROP COLUMN is_public;
CREATE INDEX idx_private ON images(is_private);
CREATE INDEX idx_post_type ON images(post_type);
CREATE INDEX idx_expires ON images(expires_at);

-- Commentaire pour expliquer les nouveaux champs
-- post_type: 'profile' pour les posts permanents, 'story' pour les stories 24h
-- is_private: TRUE pour privé (amis seulement), FALSE pour public
-- image_type: 'ai', 'camera', 'upload', etc.
-- expires_at: Date d'expiration pour les stories (24h après création)
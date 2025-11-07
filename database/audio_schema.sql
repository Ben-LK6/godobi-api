-- Ajout du support audio aux publications
USE godobi_db;

-- Ajouter les champs audio à la table images
ALTER TABLE images 
ADD COLUMN audio_data JSON DEFAULT NULL AFTER editor_data,
ADD COLUMN has_audio BOOLEAN DEFAULT FALSE AFTER audio_data;

-- Index pour les publications avec audio
CREATE INDEX idx_has_audio ON images(has_audio);

-- Commentaire pour expliquer les champs audio
-- audio_data: JSON contenant les métadonnées audio
-- Structure JSON exemple:
-- {
--   "id": 123456789,
--   "name": "Ma musique",
--   "artist": "Artiste",
--   "duration": 180,
--   "url": "path/to/audio.mp3",
--   "isCustom": true,
--   "size": 5242880,
--   "type": "audio/mp3"
-- }
-- has_audio: TRUE si la publication contient de l'audio
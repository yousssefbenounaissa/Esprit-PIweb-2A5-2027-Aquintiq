-- À exécuter UNE SEULE FOIS dans phpMyAdmin (base « aquintiq ») si la base existe déjà : ajoute la table du « mot de passe oublié ».
CREATE TABLE IF NOT EXISTS password_reset (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash CHAR(64) NOT NULL UNIQUE, expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;

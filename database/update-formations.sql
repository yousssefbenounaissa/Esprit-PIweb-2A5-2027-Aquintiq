-- Module Formations : à lancer UNE FOIS dans phpMyAdmin (onglet SQL, base « aquintiq »).
-- Avant ce module, les tables `course` et `enrollment` étaient vides (le module n'existait pas) : on les recrée avec la nouvelle structure
-- (une formation contient plusieurs cours). Si vous aviez saisi des inscriptions de test, elles seront supprimées.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS course_chat_message, course_review, course_link, training_search, enrollment, course, formation;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS formation (
  id INT AUTO_INCREMENT PRIMARY KEY, trainer_id INT NOT NULL, title VARCHAR(120) NOT NULL, description TEXT NULL,
  level ENUM('Débutant','Intermédiaire','Avancé') DEFAULT 'Débutant', duration_h INT,
  capacity SMALLINT UNSIGNED NOT NULL DEFAULT 30, status ENUM('Publié','Brouillon') NOT NULL DEFAULT 'Publié',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (trainer_id) REFERENCES user(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS course (
  id INT AUTO_INCREMENT PRIMARY KEY, formation_id INT NOT NULL, title VARCHAR(120) NOT NULL,
  description TEXT NULL, article TEXT NULL, video_url VARCHAR(500) NULL,
  duration_h SMALLINT UNSIGNED NOT NULL DEFAULT 1, sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  FOREIGN KEY (formation_id) REFERENCES formation(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS course_link (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, url VARCHAR(2048) NOT NULL,
  FOREIGN KEY (course_id) REFERENCES course(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS enrollment (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, user_id INT NOT NULL,
  status ENUM('Inscrit','En cours','Terminé','Annulé') NOT NULL DEFAULT 'Inscrit', progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
  completed_courses TEXT NULL, enrolled_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (course_id, user_id),
  FOREIGN KEY (course_id) REFERENCES formation(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS course_review (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, user_id INT NOT NULL,
  rating TINYINT UNSIGNED NOT NULL, comment VARCHAR(1000) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (course_id, user_id),
  FOREIGN KEY (course_id) REFERENCES formation(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS course_chat_message (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, farmer_id INT NOT NULL,
  sender_id INT NOT NULL, body TEXT NOT NULL, sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, read_at DATETIME NULL,
  FOREIGN KEY (course_id) REFERENCES formation(id) ON DELETE CASCADE,
  FOREIGN KEY (farmer_id) REFERENCES user(id) ON DELETE CASCADE, FOREIGN KEY (sender_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS training_search (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, label VARCHAR(80) NOT NULL,
  keyword VARCHAR(80) NOT NULL DEFAULT '', level VARCHAR(20) NULL, max_duration_h SMALLINT UNSIGNED NULL,
  only_open TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (user_id, label), FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;

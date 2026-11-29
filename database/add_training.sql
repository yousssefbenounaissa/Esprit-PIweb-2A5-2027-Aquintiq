SET NAMES utf8mb4;
-- Module Formations (Aziz Zayeni) — à exécuter UNE SEULE FOIS dans phpMyAdmin (base aquintiq)
-- si vous aviez déjà importé schema.sql avant l'ajout de ces colonnes. (MariaDB / XAMPP)
ALTER TABLE course
  ADD COLUMN IF NOT EXISTS description TEXT NULL AFTER title,
  ADD COLUMN IF NOT EXISTS article TEXT NULL AFTER description,
  ADD COLUMN IF NOT EXISTS video_url VARCHAR(500) NULL AFTER article,
  ADD COLUMN IF NOT EXISTS capacity SMALLINT UNSIGNED NOT NULL DEFAULT 30 AFTER duration_h,
  ADD COLUMN IF NOT EXISTS status ENUM('Publié','Brouillon') NOT NULL DEFAULT 'Publié' AFTER capacity;

UPDATE enrollment SET status = 'Inscrit' WHERE status NOT IN ('Inscrit','En cours','Terminé','Annulé');
ALTER TABLE enrollment
  MODIFY COLUMN status ENUM('Inscrit','En cours','Terminé','Annulé') NOT NULL DEFAULT 'Inscrit',
  ADD COLUMN IF NOT EXISTS progress TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER status;

CREATE TABLE IF NOT EXISTS training_search (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, label VARCHAR(80) NOT NULL,
  keyword VARCHAR(80) NOT NULL DEFAULT '', level VARCHAR(20) NULL, max_duration_h SMALLINT UNSIGNED NULL,
  only_open TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (user_id, label), FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_link (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, url VARCHAR(2048) NOT NULL,
  FOREIGN KEY (course_id) REFERENCES course(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_review (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, user_id INT NOT NULL,
  rating TINYINT UNSIGNED NOT NULL, comment VARCHAR(1000) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_course_review_user (course_id, user_id),
  CONSTRAINT chk_course_review_rating CHECK (rating BETWEEN 1 AND 5),
  FOREIGN KEY (course_id) REFERENCES course(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_chat_message (
  id BIGINT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, farmer_id INT NOT NULL,
  sender_id INT NOT NULL, body TEXT NOT NULL, sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME NULL,
  INDEX idx_course_chat_thread (course_id, farmer_id, id),
  INDEX idx_course_chat_unread (farmer_id, read_at),
  FOREIGN KEY (course_id) REFERENCES course(id) ON DELETE CASCADE,
  FOREIGN KEY (farmer_id) REFERENCES user(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;

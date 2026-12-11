# Module Formations (Aziz)

**Tables** : `formation`, `course` (cours d'une formation), `course_link`, `enrollment` (inscription + progression), `course_review`, `course_chat_message`, `training_search`.
Installation : importer `database/update-formations.sql` (recrée les 7 tables, anciennes tables vides) puis, pour la démo, `database/seed-formations.sql`.

**Front** : `training.php` (catalogue + recherche + mes formations + recherches enregistrées), `training-formation.php?id=` (détail, cours, progression, avis, questions), actions POST : `training-enroll`, `training-cancel`, `training-lesson-done`, `training-review`, `training-question`, `training-answer`, `training-search-form/delete`.
**Back (Administrateur)** : `training-liste.php`, `formation-form.php`, `lesson-form.php` (vidéo MP4/WebM ≤ 100 Mo ou URL, article, 10 liens), `enrollment-form.php`, `training-chat.php`, `delete-training.php`.

**Règles** : titre unique 3–120, durée 1–200 h, places 1–500 (jamais sous les inscrits actifs), formateur Technicien/Administrateur ; une inscription par formation, pas le formateur, pas si complet/Brouillon ; progression = round(100 × cours terminés / cours), 100 % ⇒ Terminé (non annulable) ; un avis 1–5 par inscrit ; questions privées réservées aux Agriculteurs inscrits ; 12 recherches enregistrées max, nom unique ; formation avec inscrits non supprimable.
**Sécurité** : POST + CSRF, contrôle du vrai type des vidéos (finfo), noms aléatoires, validation JS + PHP.
La météo/température d'Aziz sera intégrée plus tard dans le module Irrigation.
Tests : `e2e_formations_c.py` (172 contrôles sur SQLite).

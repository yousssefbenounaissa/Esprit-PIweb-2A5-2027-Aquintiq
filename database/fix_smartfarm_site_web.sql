-- Correction du site web du partenaire Smart Farm.
-- Ce script peut être exécuté dans phpMyAdmin sur la base AQUINTIQ.
-- Il crée la colonne url uniquement si elle n'existe pas encore, puis met à jour Smart Farm.

SET @has_url_column := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'partenaire'
    AND COLUMN_NAME = 'url'
);

SET @add_url_sql := IF(
  @has_url_column = 0,
  'ALTER TABLE partenaire ADD COLUMN url VARCHAR(200) NULL',
  'SELECT \'La colonne url existe déjà\' AS information'
);

PREPARE add_url_stmt FROM @add_url_sql;
EXECUTE add_url_stmt;
DEALLOCATE PREPARE add_url_stmt;

UPDATE partenaire
SET url = 'https://smartfarm.com.tn/'
WHERE LOWER(TRIM(name)) = 'smart farm';

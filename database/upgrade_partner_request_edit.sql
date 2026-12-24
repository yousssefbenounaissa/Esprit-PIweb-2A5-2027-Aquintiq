-- Mise a niveau des demandes de partenariat (script re-executable).
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner_request' AND COLUMN_NAME='edit_token_hash')=0,
  'ALTER TABLE partner_request ADD COLUMN edit_token_hash CHAR(64) NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner_request' AND COLUMN_NAME='partner_id')=0,
  'ALTER TABLE partner_request ADD COLUMN partner_id INT NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

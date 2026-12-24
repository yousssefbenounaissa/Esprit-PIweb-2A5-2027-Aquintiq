-- Compatibilite avec l'ancien nom du script : la colonne est ajoutee a partner.
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner' AND COLUMN_NAME='url')=0, 'ALTER TABLE partner ADD COLUMN url VARCHAR(200) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

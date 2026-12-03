-- À exécuter une seule fois si la colonne url n'existe pas déjà.
-- Base utilisée par ce module : table partenaire.
ALTER TABLE partenaire
  ADD COLUMN url VARCHAR(200) NULL;

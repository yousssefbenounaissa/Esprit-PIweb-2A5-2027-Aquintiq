-- À importer une seule fois dans la base AQUINTIQ si ces colonnes n’existent pas encore.
ALTER TABLE partenaire ADD COLUMN description TEXT NULL, ADD COLUMN advantages TEXT NULL;

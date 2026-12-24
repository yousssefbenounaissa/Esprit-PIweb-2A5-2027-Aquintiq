-- Correction du site web du partenaire Smart Farm dans la table partner.
UPDATE partner SET url='https://smartfarm.com.tn/' WHERE LOWER(TRIM(name))='smart farm';

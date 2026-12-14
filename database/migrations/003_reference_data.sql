-- Validated against the active XAMPP pricing grid and its matching zone.
-- Existing VALIMEX rows are preserved on a retry.
START TRANSACTION;

INSERT INTO zones (
    id, name, reference, villes, villes_ids, livreurs, statu,
    frais_livraison_m, frais_livraison_a, frais_retour_m, frais_retour_a,
    delai_min, delai_max, code_envoie, code_retour
) VALUES (
    11, 'Casablanca', 'CAS', 9, '499,500,501,502,503,504,505,506,507', 0, 'Active',
    18, 35, 0, 0, 12, 24, 'CA-0', 'CA-0'
) ON DUPLICATE KEY UPDATE id = id;

INSERT INTO villes (
    id, name, zones_name, zones_id, reference, statu, frais_livraison_m, frais_livraison_a,
    frais_retour_m, frais_retour_a, frais_refus_m, frais_refus_a, delai_min, delai_max,
    code_envoie, code_retour
) VALUES
    (499, 'Dar Bouazza', 'Casablanca', 11, 'CAS', 'Active', 29, 35, 0, 0, 10, 10, 12, 24, 'CA-0', 'CA-0'),
    (500, 'Had Soualem', 'Casablanca', 11, 'CAS', 'Active', 35, 35, 0, 0, 10, 10, 12, 24, 'CA-0', 'CA-0'),
    (501, 'Sidi Rahal', 'Casablanca', 11, 'CAS', 'Active', 35, 35, 0, 0, 10, 10, 12, 24, 'CA-0', 'CA-0'),
    (502, 'Tamaris', 'Casablanca', 11, 'CAS', 'Active', 29, 35, 0, 0, 10, 10, 12, 24, 'CA-0', 'CA-0'),
    (503, 'Errahma', 'Casablanca', 11, 'CAS', 'Active', 29, 35, 0, 0, 10, 10, 12, 24, 'CA-0', 'CA-0'),
    (504, 'Casablanca', 'Casablanca', 11, 'CAS', 'Active', 18, 35, 0, 0, 10, 10, 12, 24, 'CA-0', 'CA-0'),
    (505, 'Bouskoura', 'Casablanca', 11, 'CAS', 'Active', 29, 35, 0, 0, 10, 10, 12, 24, 'CA-0', 'CA-0'),
    (506, 'Nouasser', 'Casablanca', 11, 'CAS', 'Active', 29, 35, 0, 0, 10, 10, 12, 24, 'CA-0', 'CA-0'),
    (507, 'Sbit', 'Casablanca', 11, 'CAS', 'Active', 29, 35, 0, 0, 10, 10, 12, 24, 'CA-0', 'CA-0')
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO general (id, company_name, num_fac)
VALUES (1, 'VALIMEX', 0) ON DUPLICATE KEY UPDATE id = id;

COMMIT;

-- Antrojo etapo Lietuvos buriavimo vietovių duomenys.
--
-- Koordinatės yra WGS 84 formatu ir patikrintos 2026-12-07:
--   Kauno marios:      GeoNames ID 598314
--   Galvės ežeras:     GeoNames ID 599515
--   Elektrėnų marios:  GeoNames ID 599601
--   Platelių ežeras ir Rėkyvos ežeras: GeoNames Lietuvos vandens telkinių
--   paieškos rezultatai (žr. README nuorodas).
--
-- Nė vienai vietovei nenustatomas Windguru identifikatorius: jis dar
-- nepatvirtintas. Įrašai taip pat neturi išgalvotų orų duomenų.

USE portalas_buriuotojams;
SET NAMES utf8mb4;

-- Reikalinga tik pirmojo etapo duomenų bazei, kur šis laukas buvo NOT NULL.
-- UNIQUE indeksas lieka galioti, o MySQL/MariaDB leidžia kelias NULL reikšmes.
ALTER TABLE regions MODIFY windguru_spot_id VARCHAR(100) NULL;

-- Pakartotinai vykdant failą esami to paties pavadinimo įrašai nedubliuojami.
INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Kauno marios', NULL, 54.883330, 24.083330
WHERE NOT EXISTS (
    SELECT 1 FROM regions WHERE name = 'Kauno marios'
);

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Galvės ežeras', NULL, 54.661580, 24.931740
WHERE NOT EXISTS (
    SELECT 1 FROM regions WHERE name = 'Galvės ežeras'
);

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Elektrėnų marios', NULL, 54.766670, 24.666670
WHERE NOT EXISTS (
    SELECT 1 FROM regions WHERE name = 'Elektrėnų marios'
);

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Platelių ežeras', NULL, 56.043761, 21.857869
WHERE NOT EXISTS (
    SELECT 1 FROM regions WHERE name = 'Platelių ežeras'
);

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Rėkyvos ežeras', NULL, 55.866694, 23.303761
WHERE NOT EXISTS (
    SELECT 1 FROM regions WHERE name = 'Rėkyvos ežeras'
);

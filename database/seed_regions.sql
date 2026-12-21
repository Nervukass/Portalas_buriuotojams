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

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Drūkšių ežeras', NULL, 55.615284, 26.529944
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Drūkšių ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Sartų ežeras', NULL, 55.798421, 25.834057
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Sartų ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Asvejos ežeras', NULL, 55.024683, 25.549259
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Asvejos ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Tauragno ežeras', NULL, 55.437761, 25.912088
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Tauragno ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Lūksto ežeras', NULL, 55.702200, 22.324572
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Lūksto ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Vištyčio ežeras', NULL, 54.420560, 22.726390
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Vištyčio ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Rubikių ežeras', NULL, 55.500000, 25.283333
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Rubikių ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Alaušo ežeras', NULL, 55.609189, 25.703745
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Alaušo ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Dusios ežeras', NULL, 54.297324, 23.693116
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Dusios ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Metelio ežeras', NULL, 54.299266, 23.769274
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Metelio ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Baltųjų Lakajų ežeras', NULL, 55.211750, 25.627308
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Baltųjų Lakajų ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Luodžio ežeras', NULL, 55.576207, 26.227388
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Luodžio ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Kretuono ežeras', NULL, 55.252869, 26.081758
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Kretuono ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude)
SELECT 'Baluošo ežeras', NULL, 55.401443, 26.027664
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Baluošo ežeras');

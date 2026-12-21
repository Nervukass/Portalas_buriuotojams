-- Papildomi Lietuvos ežerų regionai.
-- Koordinatės: reprezentaciniai vandens telkinių taškai OpenStreetMap
-- duomenyse arba patikrinti Lietuvos Vikipedijos koordinatėse.
-- Žaliųjų Lakajų įrašas tyčia nepridėtas: atskiro patikimo identifikavimo
-- šaltinio projekto duomenyse nėra.

USE portalas_buriuotojams;
SET NAMES utf8mb4;

ALTER TABLE regions MODIFY windguru_spot_id VARCHAR(100) NULL;

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Drūkšių ežeras', NULL, 55.615284, 26.529944, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Drūkšių ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Sartų ežeras', NULL, 55.798421, 25.834057, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Sartų ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Asvejos ežeras', NULL, 55.024683, 25.549259, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Asvejos ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Tauragno ežeras', NULL, 55.437761, 25.912088, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Tauragno ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Lūksto ežeras', NULL, 55.702200, 22.324572, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Lūksto ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Vištyčio ežeras', NULL, 54.420560, 22.726390, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Vištyčio ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Rubikių ežeras', NULL, 55.500000, 25.283333, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Rubikių ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Alaušo ežeras', NULL, 55.609189, 25.703745, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Alaušo ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Dusios ežeras', NULL, 54.297324, 23.693116, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Dusios ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Metelio ežeras', NULL, 54.299266, 23.769274, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Metelio ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Baltųjų Lakajų ežeras', NULL, 55.211750, 25.627308, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Baltųjų Lakajų ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Luodžio ežeras', NULL, 55.576207, 26.227388, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Luodžio ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Kretuono ežeras', NULL, 55.252869, 26.081758, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Kretuono ežeras');

INSERT INTO regions (name, windguru_spot_id, latitude, longitude, is_active)
SELECT 'Baluošo ežeras', NULL, 55.401443, 26.027664, TRUE
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE name = 'Baluošo ežeras');

-- Ežero ploto laukas regionams. Esamiems regionams priskiriama 0 km².
USE portalas_buriuotojams;

ALTER TABLE regions
    ADD COLUMN lake_area DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER longitude;

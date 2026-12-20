-- Open-Meteo prognoziu saugojimo migracija. Vykdykite esamoje duomenu bazeje.
USE portalas_buriuotojams;

-- INFORMATION_SCHEMA tikrinimas leidžia saugiai vykdyti ir MySQL/MariaDB,
-- kurios nepalaiko ADD COLUMN IF NOT EXISTS.
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = DATABASE() AND table_name = 'regions' AND column_name = 'is_active') = 0,
    'ALTER TABLE regions ADD COLUMN is_active BOOLEAN NOT NULL DEFAULT TRUE AFTER longitude',
    'SELECT 1'
);
PREPARE migration_statement FROM @sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = DATABASE() AND table_name = 'weather_data' AND column_name = 'wind_gusts') = 0,
    'ALTER TABLE weather_data ADD COLUMN wind_gusts DECIMAL(5,2) NULL AFTER temperature',
    'SELECT 1'
);
PREPARE migration_statement FROM @sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

-- Pries kuriant UNIQUE indeksą pašalinami galimi seni pasikartojantys irasai:
-- paliekamas didziausio id irasas kiekvienai regiono ir laiko porai.
DELETE older
FROM weather_data AS older
INNER JOIN weather_data AS newer
    ON newer.region_id = older.region_id
   AND newer.forecast_time = older.forecast_time
   AND newer.id > older.id;

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.statistics
     WHERE table_schema = DATABASE() AND table_name = 'weather_data'
       AND index_name = 'uq_weather_data_region_forecast') = 0,
    'ALTER TABLE weather_data ADD UNIQUE KEY uq_weather_data_region_forecast (region_id, forecast_time)',
    'SELECT 1'
);
PREPARE migration_statement FROM @sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

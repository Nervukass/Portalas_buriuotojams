-- „Portalas buriuotojams“ duomenų bazės struktūra.
-- Failas neturi testinių regionų ar orų įrašų: jie bus įkelti tik atsiradus
-- patikimam duomenų šaltiniui ir tikriems vietovių identifikatoriams.

CREATE DATABASE IF NOT EXISTS portalas_buriuotojams
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE portalas_buriuotojams;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'organizer', 'admin') NOT NULL DEFAULT 'user',
    email_verified_at DATETIME NULL,
    verification_token VARCHAR(255) NULL,
    verification_expires_at DATETIME NULL,
    verification_last_sent_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_verification_token (verification_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS regions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    -- Identifikatorius bus įrašytas tik patvirtinus tikrą šaltinio reikšmę.
    windguru_spot_id VARCHAR(100) NULL,
    latitude DECIMAL(9,6) NOT NULL,
    longitude DECIMAL(9,6) NOT NULL,
    lake_area DECIMAL(10,2) NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (id),
    UNIQUE KEY uq_regions_windguru_spot_id (windguru_spot_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS regattas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizer_id BIGINT UNSIGNED NOT NULL,
    region_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    min_wind_speed DECIMAL(5,2) NOT NULL,
    max_wind_speed DECIMAL(5,2) NOT NULL,
    preferred_wind_direction VARCHAR(3) NULL,
    PRIMARY KEY (id),
    KEY idx_regattas_organizer (organizer_id),
    KEY idx_regattas_region_period (region_id, starts_at, ends_at),
    CONSTRAINT fk_regattas_organizer
        FOREIGN KEY (organizer_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_regattas_region
        FOREIGN KEY (region_id) REFERENCES regions (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS weather_data (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    region_id BIGINT UNSIGNED NOT NULL,
    forecast_time DATETIME NOT NULL,
    collected_at DATETIME NOT NULL,
    wind_speed DECIMAL(5,2) NOT NULL,
    wind_direction_deg SMALLINT UNSIGNED NULL,
    temperature DECIMAL(4,1) NULL,
    wind_gusts DECIMAL(5,2) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_weather_data_region_forecast (region_id, forecast_time),
    CONSTRAINT fk_weather_data_region
        FOREIGN KEY (region_id) REFERENCES regions (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_preferences (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    region_id BIGINT UNSIGNED NOT NULL,
    min_wind_speed DECIMAL(5,2) NOT NULL,
    max_wind_speed DECIMAL(5,2) NULL,
    wind_direction VARCHAR(10) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (id),
    KEY idx_user_preferences_user (user_id),
    KEY idx_user_preferences_region (region_id),
    CONSTRAINT fk_user_preferences_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_user_preferences_region
        FOREIGN KEY (region_id) REFERENCES regions (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_profile_settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    preferred_region_id BIGINT UNSIGNED NOT NULL,
    forecast_hours SMALLINT UNSIGNED NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_profile_settings_user (user_id),
    KEY idx_user_profile_settings_region (preferred_region_id),
    CONSTRAINT fk_user_profile_settings_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_user_profile_settings_region
        FOREIGN KEY (preferred_region_id) REFERENCES regions (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_user_profile_settings_forecast_hours
        CHECK (forecast_hours > 0 AND forecast_hours <= 168)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    preference_id BIGINT UNSIGNED NULL,
    weather_data_id BIGINT UNSIGNED NULL,
    title VARCHAR(255) NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    read_at DATETIME NULL,
    sent_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    source_key VARCHAR(64) NULL,
    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id),
    KEY idx_notifications_preference (preference_id),
    KEY idx_notifications_weather_data (weather_data_id),
    UNIQUE KEY uq_notifications_source_key (source_key),
    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_notifications_preference
        FOREIGN KEY (preference_id) REFERENCES user_preferences (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT fk_notifications_weather_data
        FOREIGN KEY (weather_data_id) REFERENCES weather_data (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
